<?php

namespace Tests\Feature;

use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchStatusAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_tracks_kickoff_and_the_two_match_periods(): void
    {
        $kickoff = Carbon::parse('2026-12-03 15:00:00', 'Asia/Jakarta');
        $match = $this->createMatch($kickoff);

        $this->travelTo($kickoff->copy()->subSecond());
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Upcoming']);

        $this->travelTo($kickoff);
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Live']);

        $this->travelTo($kickoff->copy()->addMinutes(54)->addSeconds(59));
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Live']);

        $this->travelTo($kickoff->copy()->addMinutes(55));
        $match->fresh()->liveClockState();
        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55)->toDateTimeString(),
            'status' => 'Live',
        ]);

        $match->fresh()->startSecondHalf();
        $this->travelTo($kickoff->copy()->addMinutes(109)->addSeconds(59));
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Live']);

        $this->travelTo($kickoff->copy()->addMinutes(110));
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Selesai']);
    }

    public function test_match_remains_live_during_halftime_until_the_second_half_finishes(): void
    {
        $kickoff = Carbon::parse('2026-12-03 15:00:00', 'Asia/Jakarta');
        $match = $this->createMatch($kickoff);

        $this->travelTo($kickoff->copy()->addHours(2));
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Live']);

        $match->fresh()->startSecondHalf();
        $this->travelTo(now()->addMinutes(55));
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Selesai']);
    }

    public function test_manual_status_override_remains_until_cleared(): void
    {
        $kickoff = Carbon::parse('2026-12-03 15:00:00', 'Asia/Jakarta');
        $match = $this->createMatch($kickoff);

        $this->travelTo($kickoff->copy()->addHours(2));
        $match->update([
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $kickoff->copy()->addMinutes(45),
        ]);
        $match->update(['status_override' => 'Live']);
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Live']);

        $match->update(['status_override' => null]);
        MatchSession::syncStatuses();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'Selesai']);
    }

    public function test_status_is_synchronized_when_an_authenticated_page_is_opened(): void
    {
        $kickoff = now()->subMinutes(100);
        $match = $this->createMatch($kickoff);
        $match->update([
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $kickoff->copy()->addMinutes(45),
        ]);
        $user = User::findOrFail($match->created_by);

        $this->actingAs($user)
            ->get(route('matches.index'))
            ->assertOk();

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'status' => 'Selesai',
        ]);
    }

    public function test_match_schedule_filters_upcoming_live_and_finished_matches(): void
    {
        $admin = User::create([
            'name' => 'Schedule Filter Admin',
            'email' => 'schedule-filter@example.com',
            'password' => 'password',
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);
        $fixtures = [
            'Upcoming' => ['Upcoming Side FC', now()->addDay()],
            'Live' => ['Live Side FC', now()->subMinutes(30)],
            'Selesai' => ['Finished Side FC', now()->subMinutes(100)],
        ];

        foreach ($fixtures as [$title, $matchDate]) {
            $match = MatchSession::create([
                'title' => $title,
                'match_date' => $matchDate,
                'status' => 'Upcoming',
                'created_by' => $admin->id,
            ]);
            if ($title === 'Finished Side FC') {
                $match->update([
                    'first_half_ended_at' => $matchDate->copy()->addMinutes(55),
                    'second_half_started_at' => $matchDate->copy()->addMinutes(45),
                    'home_score' => 2,
                    'away_score' => 1,
                ]);
            }
        }

        foreach ($fixtures as $status => [$expectedTitle]) {
            $response = $this->actingAs($admin)
                ->get(route('matches.index', ['status' => $status]))
                ->assertOk()
                ->assertSee($expectedTitle);
            if ($status === 'Selesai') {
                $response->assertSee('Skor akhir: 2 - 1');
            }

            foreach ($fixtures as $otherStatus => [$otherTitle]) {
                if ($otherStatus !== $status) {
                    $response->assertDontSee($otherTitle);
                }
            }
        }

        $this->get(route('matches.index', ['view' => 'card', 'status' => 'Live']))
            ->assertOk()
            ->assertSee('Live Side FC')
            ->assertDontSee('Upcoming Side FC')
            ->assertDontSee('Finished Side FC');

        $this->get(route('matches.index', ['view' => 'card', 'status' => 'Selesai']))
            ->assertOk()
            ->assertSee('Finished Side FC')
            ->assertSee('Skor akhir: 2 - 1');
    }

    public function test_scheduled_command_synchronizes_match_statuses(): void
    {
        $kickoff = now()->subMinutes(110);
        $match = $this->createMatch($kickoff);
        $match->update([
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $kickoff->copy()->addMinutes(45),
        ]);

        $this->artisan('matches:sync-statuses')
            ->expectsOutput('Updated 1 match statuses.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'status' => 'Selesai',
        ]);
    }

    public function test_clearing_manual_override_restores_automatic_status(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);
        $matchType = MatchType::create(['type' => 'friendly']);
        $kickoff = now()->subHours(2);
        $match = MatchSession::create([
            'title' => 'Schedule FC',
            'match_type_id' => $matchType->id,
            'match_date' => $kickoff,
            'status' => 'Live',
            'status_override' => 'Live',
            'created_by' => $user->id,
            'first_half_ended_at' => $kickoff->copy()->addMinutes(55),
            'second_half_started_at' => $kickoff->copy()->addMinutes(45),
        ]);

        $this->actingAs($user)
            ->put(route('matches.update', $match), [
                'title' => $match->title,
                'match_type_id' => $matchType->id,
                'match_date' => $kickoff->format('Y-m-d H:i:s'),
                'opponent' => 'Opponent FC',
                'venue' => 'Stadium',
                'formation' => '4-3-3',
                'status_override' => '',
            ])
            ->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'status_override' => null,
            'status' => 'Selesai',
        ]);
    }

    private function createMatch(Carbon $kickoff): MatchSession
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        return MatchSession::create([
            'title' => 'Schedule FC',
            'match_date' => $kickoff,
            'status' => 'Upcoming',
            'created_by' => $user->id,
        ]);
    }
}
