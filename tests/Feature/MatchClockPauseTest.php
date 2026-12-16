<?php

namespace Tests\Feature;

use App\Models\MatchClockPause;
use App\Models\MatchSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchClockPauseTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_clock_can_be_paused_any_time_after_kickoff(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();

        $this->travelTo($kickoff->copy()->subSecond());
        $this->actingAs($analyst)
            ->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('can_pause', false);

        $this->actingAs($analyst)
            ->postJson(route('matches.clock.toggle', $match), ['paused' => true])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'LIVE hanya dapat dijeda saat pertandingan sedang berlangsung.');

        $this->travelTo($kickoff->copy()->addMinutes(10));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('can_pause', true)
            ->assertJsonPath('is_live', true);

        $this->postJson(route('matches.clock.toggle', $match), ['paused' => true])
            ->assertOk()
            ->assertJsonPath('is_paused', true)
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('match_elapsed_seconds', 10 * 60)
            ->assertJsonPath('remaining_pause_seconds', 15 * 60);

        $this->postJson(route('matches.clock.toggle', $match), ['paused' => true])
            ->assertOk()
            ->assertJsonPath('is_paused', true);
    }

    public function test_each_pause_freezes_both_clocks_and_auto_resumes_after_fifteen_minutes(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $this->actingAs($analyst);

        $this->travelTo($kickoff->copy()->addMinutes(10));
        $this->postJson(route('matches.clock.toggle', $match), ['paused' => true])->assertOk();

        $this->travelTo($kickoff->copy()->addMinutes(15));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('is_paused', true)
            ->assertJsonPath('match_elapsed_seconds', 10 * 60)
            ->assertJsonPath('remaining_pause_seconds', 10 * 60);

        $this->travelTo($kickoff->copy()->addMinutes(25));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('is_paused', false)
            ->assertJsonPath('is_live', true)
            ->assertJsonPath('match_elapsed_seconds', 10 * 60);

        $this->travelTo($kickoff->copy()->addMinutes(30));
        $this->postJson(route('matches.clock.toggle', $match), ['paused' => true])
            ->assertOk()
            ->assertJsonPath('is_paused', true)
            ->assertJsonPath('remaining_pause_seconds', 15 * 60);

        $this->travelTo($kickoff->copy()->addMinutes(45));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('is_paused', false)
            ->assertJsonPath('match_elapsed_seconds', 15 * 60);

        $this->assertDatabaseCount('match_clock_pauses', 2);
    }

    public function test_clock_state_returns_whole_seconds_for_fractional_time_differences(): void
    {
        [, $match, $kickoff] = $this->createMatch();
        $pauseStartedAt = $kickoff->copy()->addMinutes(10);
        MatchClockPause::create([
            'match_id' => $match->id,
            'started_at' => $pauseStartedAt,
        ]);

        $state = $match->fresh()->liveClockState(
            $pauseStartedAt->copy()->addSeconds(2)->addMicroseconds(500000)
        );

        $this->assertSame(10 * 60, $state['match_elapsed_seconds']);
        $this->assertSame(15 * 60 - 2, $state['remaining_pause_seconds']);
        $this->assertIsInt($state['match_elapsed_seconds']);
        $this->assertIsInt($state['remaining_pause_seconds']);
    }

    public function test_live_analytics_and_vector_pages_use_the_shared_match_clock(): void
    {
        [$analyst, $match] = $this->createMatch();
        $this->actingAs($analyst);

        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee(route('matches.clock', $match), false)
            ->assertSee('getMatchElapsedAt(timestamp)', false)
            ->assertSee('id="live-pause-countdown"', false)
            ->assertSee('menit:detik');

        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee(route('matches.clock', $match), false)
            ->assertSee(route('matches.clock.toggle', $match), false)
            ->assertSee('id="live-mode-toggle"', false)
            ->assertSee('id="live-mode-action-label">Jeda</span>', false)
            ->assertSee('LIVE dapat dijeda kapan saja setelah kick-off', false)
            ->assertSee('Maksimal 15 menit')
            ->assertSee('LIVE akan menyala kembali otomatis')
            ->assertSee('Klik kartu event untuk menampilkan tombol Edit dan Hapus di samping pilihan subtype.')
            ->assertSee('id="vector-pause-countdown"', false)
            ->assertSee('id="vector-pause-countdown-value"', false)
            ->assertSee('menit:detik')
            ->assertSee('id="live-pause-modal"', false)
            ->assertSee('role="dialog" aria-modal="true" aria-labelledby="live-pause-title"', false)
            ->assertSee('Ya, Jeda Live')
            ->assertSee('function openLivePauseModal()', false)
            ->assertDontSee("confirm('Peringatan:", false);
    }

    public function test_pause_controls_only_show_while_the_match_is_live_or_paused(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $this->actingAs($analyst);

        $this->travelTo($kickoff->copy()->subSecond());
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="hidden"', false);
        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('id="live-mode-toggle-container" class="hidden"', false);

        $this->travelTo($kickoff->copy()->addMinutes(10));
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="inline-flex"', false);
        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('id="live-mode-toggle-container" class="inline-flex"', false);

        $this->postJson(route('matches.clock.toggle', $match), ['paused' => true])->assertOk();
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="inline-flex"', false);
        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('id="live-mode-toggle-container" class="inline-flex"', false);

        $this->travelTo($kickoff->copy()->addMinutes(11));
        $this->postJson(route('matches.clock.toggle', $match), ['paused' => false])->assertOk();
        $this->travelTo($kickoff->copy()->addMinutes(102));
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="hidden"', false);
        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('id="live-mode-toggle-container" class="hidden"', false);
    }

    private function createMatch(): array
    {
        $analyst = User::create([
            'name' => 'Clock Analyst',
            'email' => 'clock-analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $kickoff = Carbon::parse('2026-12-11 15:00:00', 'Asia/Jakarta');
        $match = MatchSession::create([
            'title' => 'Clock FC',
            'match_date' => $kickoff,
            'status' => 'Upcoming',
            'created_by' => $analyst->id,
        ]);

        return [$analyst, $match, $kickoff];
    }
}
