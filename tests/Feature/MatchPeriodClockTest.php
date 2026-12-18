<?php

namespace Tests\Feature;

use App\Models\MatchSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchPeriodClockTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_starts_at_kickoff_and_first_half_automatically_stops_at_fifty_five_minutes(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();

        $this->travelTo($kickoff->copy()->subSecond());
        $this->actingAs($analyst)
            ->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('period', 'upcoming')
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('match_elapsed_seconds', -1);

        $this->travelTo($kickoff);
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('period', 'first_half')
            ->assertJsonPath('is_live', true)
            ->assertJsonPath('match_elapsed_seconds', 0);

        $this->travelTo($kickoff->copy()->addMinutes(54)->addSeconds(59));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('is_live', true)
            ->assertJsonPath('match_elapsed_seconds', 55 * 60 - 1);

        $this->travelTo($kickoff->copy()->addMinutes(55));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('period', 'halftime')
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('can_start_second_half', true)
            ->assertJsonPath('match_elapsed_seconds', 55 * 60);
    }

    public function test_first_half_can_end_early_and_second_half_starts_at_minute_forty_five(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $this->actingAs($analyst);
        $this->travelTo($kickoff->copy()->addMinutes(42));

        $this->postJson(route('matches.clock.toggle', $match), ['action' => 'end_first_half'])
            ->assertOk()
            ->assertJsonPath('period', 'halftime')
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('match_elapsed_seconds', 42 * 60);

        $this->travelTo($kickoff->copy()->addMinutes(75));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('period', 'halftime')
            ->assertJsonPath('match_elapsed_seconds', 42 * 60);

        $this->postJson(route('matches.clock.toggle', $match), ['action' => 'start_second_half'])
            ->assertOk()
            ->assertJsonPath('period', 'second_half')
            ->assertJsonPath('is_live', true)
            ->assertJsonPath('match_elapsed_seconds', 45 * 60);

        $this->travelTo(now()->addMinutes(54)->addSeconds(59));
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('is_live', true)
            ->assertJsonPath('match_elapsed_seconds', 100 * 60 - 1);

        $this->travelTo(now()->addSecond());
        $this->getJson(route('matches.clock', $match))
            ->assertOk()
            ->assertJsonPath('period', 'finished')
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('match_elapsed_seconds', 100 * 60)
            ->assertJsonPath('needs_final_score', true);
    }

    public function test_final_score_is_required_after_automatic_match_end_and_is_persisted(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $this->actingAs($analyst);
        $match->update([
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $kickoff->copy()->addMinutes(45),
        ]);
        $this->travelTo($kickoff->copy()->addMinutes(100));

        $this->postJson(route('matches.clock.toggle', $match), [
            'action' => 'save_final_score',
            'home_score' => 2,
            'away_score' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('period', 'finished')
            ->assertJsonPath('needs_final_score', false)
            ->assertJsonPath('home_score', 2)
            ->assertJsonPath('away_score', 1);

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'home_score' => 2,
            'away_score' => 1,
            'status' => 'Selesai',
        ]);
    }

    public function test_finished_match_pages_open_the_final_score_prompt(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $match->update([
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $kickoff->copy()->addMinutes(45),
        ]);
        $this->travelTo($kickoff->copy()->addMinutes(100));
        $this->actingAs($analyst);

        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="match-finished-modal" class="fixed inset-0 z-[80] flex', false);

        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('id="match-finished-modal" class="fixed inset-0 z-[80] flex', false);
    }

    public function test_second_half_can_be_ended_early_and_opens_final_score_prompt(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $secondHalfStartedAt = $kickoff->copy()->addMinutes(45);
        $finishedAt = $kickoff->copy()->addMinutes(80);
        $match->update([
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $secondHalfStartedAt,
        ]);
        $this->travelTo($finishedAt);

        $this->actingAs($analyst)
            ->postJson(route('matches.clock.toggle', $match), ['action' => 'finish_match'])
            ->assertOk()
            ->assertJsonPath('period', 'finished')
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('match_elapsed_seconds', 80 * 60)
            ->assertJsonPath('needs_final_score', true);

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'finished_at' => $finishedAt->toDateTimeString(),
            'status' => 'Selesai',
        ]);

        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="match-finished-modal" class="fixed inset-0 z-[80] flex', false);
    }

    public function test_final_score_cannot_be_saved_before_match_finishes_or_outside_valid_range(): void
    {
        [$analyst, $match] = $this->createMatch();
        $this->actingAs($analyst);

        $this->postJson(route('matches.clock.toggle', $match), [
            'action' => 'save_final_score',
            'home_score' => 1,
            'away_score' => 0,
        ])->assertUnprocessable();

        $this->postJson(route('matches.clock.toggle', $match), [
            'action' => 'end_first_half',
            'home_score' => -1,
        ])->assertUnprocessable();
    }

    public function test_live_analytics_and_vector_pages_share_period_controls_and_final_score_prompt(): void
    {
        [$analyst, $match] = $this->createMatch();
        $this->actingAs($analyst);

        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee(route('matches.clock', $match), false)
            ->assertSee(route('matches.clock.toggle', $match), false)
            ->assertSee('id="live-clock-toggle"', false)
            ->assertSee('id="end-first-half-modal"', false)
            ->assertSee('id="match-finished-modal"', false)
            ->assertSee('Selesaikan babak 1?', false)
            ->assertSee('Selesaikan pertandingan', false)
            ->assertSee('id="finish-match-confirm-modal"', false)
            ->assertSee('Pertandingan telah selesai', false)
            ->assertSee('id="final-home-score"', false)
            ->assertSee('id="final-away-score"', false)
            ->assertDontSee('JEDA LIVE')
            ->assertDontSee('live-pause-modal', false);

        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee(route('matches.clock', $match), false)
            ->assertSee(route('matches.clock.toggle', $match), false)
            ->assertSee('id="live-mode-toggle"', false)
            ->assertSee('Mulai babak 2', false)
            ->assertSee('id="end-first-half-modal"', false)
            ->assertSee('id="match-finished-modal"', false)
            ->assertSee('id="finish-match-confirm-modal"', false)
            ->assertSee('Babak 1 otomatis berakhir pada menit 55', false)
            ->assertSee('Babak 2 otomatis berakhir pada menit 100', false)
            ->assertDontSee('JEDA LIVE')
            ->assertDontSee('live-pause-modal', false);
    }

    public function test_period_action_controls_only_show_when_an_action_is_available(): void
    {
        [$analyst, $match, $kickoff] = $this->createMatch();
        $this->actingAs($analyst);

        $this->travelTo($kickoff->copy()->subSecond());
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="hidden"', false);

        $this->travelTo($kickoff);
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="inline-flex"', false);

        $this->travelTo($kickoff->copy()->addMinutes(55));
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="inline-flex"', false);

        $this->postJson(route('matches.clock.toggle', $match), ['action' => 'start_second_half'])
            ->assertOk();
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="inline-flex"', false)
            ->assertSee('SELESAI', false)
            ->assertSee('id="finish-match-confirm-modal"', false);

        $this->postJson(route('matches.clock.toggle', $match), ['action' => 'finish_match'])
            ->assertOk()
            ->assertJsonPath('period', 'finished');
        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-clock-toggle-container" class="hidden"', false)
            ->assertSee('id="match-finished-modal" class="fixed inset-0 z-[80] flex', false);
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
            'opponent' => 'Rival FC',
            'match_date' => $kickoff,
            'status' => 'Upcoming',
            'created_by' => $analyst->id,
        ]);

        return [$analyst, $match, $kickoff];
    }
}
