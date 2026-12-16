<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchDateLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_past_match_date_does_not_lock_analyst_inputs(): void
    {
        $analyst = $this->createAnalyst();
        $matchType = MatchType::create(['type' => 'friendly']);

        $this->actingAs($analyst)
            ->post(route('matches.store'), [
                'title' => 'Past Date FC',
                'match_type_id' => $matchType->id,
                'match_date' => now()->subDay()->format('Y-m-d H:i:s'),
                'opponent' => 'Opponent FC',
                'venue' => 'Stadium',
                'formation' => '4-3-3',
            ])
            ->assertRedirect(route('matches.index'));

        $match = MatchSession::where('title', 'Past Date FC')->firstOrFail();
        $this->assertSame('Selesai', $match->status);
        $this->assertFalse($match->live_analytics_locked);
        $this->assertFalse($match->vector_locked);

        $club = Club::create(['name' => 'Past Date Club']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Past Match Player',
            'status' => 'Aktif',
        ]);
        $match->players()->attach($player->id, ['position' => 'ST']);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $player->id,
            'stat_key' => '3',
            'action' => 'increment',
        ])->assertOk();

        $this->postJson(route('matches.storeVector', $match), [
            'player_id' => $player->id,
            'action_type' => 'SHOT',
            'subtype' => 'GOAL',
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 30,
            'end_y' => 40,
            'timestamp_mode' => 'manual',
            'match_minute' => 5,
        ])->assertOk();
    }

    public function test_live_and_vector_locks_are_independent_and_can_be_reopened(): void
    {
        $analyst = $this->createAnalyst();
        $club = Club::create(['name' => 'Locked Club']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Locked Match Player',
            'status' => 'Aktif',
        ]);
        $match = $this->createMatch($analyst, $player, 'Live');

        $this->actingAs($analyst)
            ->post(route('matches.lock', $match))
            ->assertRedirect(route('matches.live', $match));

        $match->refresh();
        $this->assertTrue($match->live_analytics_locked);
        $this->assertFalse($match->vector_locked);
        $this->get(route('matches.live', $match))->assertSee('UNLOCK');
        $this->get(route('matches.vector', $match))
            ->assertSee('KUNCI VEKTOR')
            ->assertSee('data-confirm-title="Kunci input vektor?"', false)
            ->assertSee('id="app-confirm-dialog"', false)
            ->assertDontSee('onsubmit="return confirm(', false);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $player->id,
            'stat_key' => '3',
            'action' => 'increment',
        ])
            ->assertStatus(423)
            ->assertJsonPath('error', 'Live Analytics sedang dikunci dan tidak dapat diubah.');

        $this->postJson(route('matches.storeVector', $match), [
            'player_id' => $player->id,
            'action_type' => 'SHOT',
            'subtype' => 'GOAL',
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 30,
            'end_y' => 40,
            'timestamp_mode' => 'manual',
            'match_minute' => 5,
        ])->assertOk();

        $this->post(route('matches.vector.lock', $match))
            ->assertRedirect(route('matches.vector', $match));
        $match->refresh();
        $this->assertTrue($match->live_analytics_locked);
        $this->assertTrue($match->vector_locked);
        $this->get(route('matches.vector', $match))->assertSee('BUKA KUNCI VEKTOR');

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $player->id,
            'stat_key' => '3',
            'action' => 'increment',
        ])->assertStatus(423);
        $this->postJson(route('matches.storeVector', $match), [
            'player_id' => $player->id,
            'action_type' => 'SHOT',
            'subtype' => 'GOAL',
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 30,
            'end_y' => 40,
            'timestamp_mode' => 'manual',
            'match_minute' => 5,
        ])->assertStatus(423);

        $this->post(route('matches.unlock', $match))
            ->assertRedirect(route('matches.live', $match));
        $match->refresh();
        $this->assertFalse($match->live_analytics_locked);
        $this->assertTrue($match->vector_locked);
        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $player->id,
            'stat_key' => '3',
            'action' => 'increment',
        ])->assertOk();
        $this->postJson(route('matches.storeVector', $match), [
            'player_id' => $player->id,
            'action_type' => 'SHOT',
            'subtype' => 'GOAL',
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 30,
            'end_y' => 40,
            'timestamp_mode' => 'manual',
            'match_minute' => 5,
        ])->assertStatus(423);

        $this->post(route('matches.vector.unlock', $match))
            ->assertRedirect(route('matches.vector', $match));
        $this->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('Input vektor berhasil dibuka kembali.')
            ->assertSee('window.showAppNotification', false)
            ->assertSee('Tutup notifikasi', false);

        $this->postJson(route('matches.storeVector', $match), [
            'player_id' => $player->id,
            'action_type' => 'SHOT',
            'subtype' => 'GOAL',
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 30,
            'end_y' => 40,
            'timestamp_mode' => 'manual',
            'match_minute' => 5,
        ])->assertOk();

        $this->assertDatabaseCount('statistics', 1);
        $this->assertDatabaseCount('vector_directions', 2);
    }

    public function test_manual_status_override_remains_even_when_date_is_in_the_past(): void
    {
        $analyst = $this->createAnalyst();
        $matchType = MatchType::create(['type' => 'friendly']);
        $match = MatchSession::create([
            'title' => 'Scheduled FC',
            'match_type_id' => $matchType->id,
            'match_date' => now()->addDay(),
            'opponent' => 'Opponent FC',
            'status' => 'Live',
            'created_by' => $analyst->id,
        ]);

        $this->actingAs($analyst)
            ->put(route('matches.update', $match), [
                'title' => 'Scheduled FC',
                'match_type_id' => $matchType->id,
                'match_date' => now()->subDay()->format('Y-m-d H:i:s'),
                'opponent' => 'Opponent FC',
                'venue' => 'Stadium',
                'formation' => '4-3-3',
                'status_override' => 'Live',
            ])
            ->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'status' => 'Live',
            'status_override' => 'Live',
        ]);
    }

    private function createAnalyst(): User
    {
        return User::create([
            'name' => 'Analyst',
            'email' => 'analyst-' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
    }

    private function createMatch(User $analyst, Player $player, string $status): MatchSession
    {
        $matchType = MatchType::create(['type' => 'friendly']);
        $match = MatchSession::create([
            'title' => 'Locked FC',
            'match_type_id' => $matchType->id,
            'match_date' => now()->subDay(),
            'opponent' => 'Opponent FC',
            'status' => $status,
            'status_override' => $status,
            'created_by' => $analyst->id,
        ]);
        $match->players()->attach($player->id, ['position' => 'ST']);

        return $match;
    }
}
