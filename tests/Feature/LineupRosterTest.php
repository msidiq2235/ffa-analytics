<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LineupRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_lineup_uses_match_formations_as_a_preselected_dropdown(): void
    {
        $admin = $this->createAdmin();
        $match = $this->createMatch($admin, 'Home FC', 'Away FC');
        $match->update(['formation' => '3-5-2']);

        $this->actingAs($admin)
            ->get(route('matches.lineup', $match))
            ->assertOk()
            ->assertSee('<select id="formation" name="formation" required', false)
            ->assertSee('<option value="3-5-2" selected>3-5-2</option>', false)
            ->assertSee('<option value="4-3-3"', false)
            ->assertSee('<option value="4-4-2"', false)
            ->assertSee('<option value="4-2-3-1"', false)
            ->assertSee('<option value="3-4-3"', false)
            ->assertSee(route('matches.index'), false)
            ->assertSee('data-loading-label="Menyimpan..."', false)
            ->assertSee('min-w-[640px]', false)
            ->assertDontSee('<input type="text" id="formation"', false);
    }

    public function test_lineup_only_lists_active_players_from_the_match_team(): void
    {
        $admin = $this->createAdmin();
        $homeClub = Club::create(['name' => 'Home FC']);
        $awayClub = Club::create(['name' => 'Away FC']);
        $homePlayer = Player::create([
            'club_id' => $homeClub->id,
            'name' => 'Home Player',
            'status' => 'Aktif',
        ]);
        Player::create([
            'club_id' => $awayClub->id,
            'name' => 'Away Player',
            'status' => 'Aktif',
        ]);
        Player::create([
            'club_id' => $awayClub->id,
            'second_club' => $homeClub->name,
            'name' => 'Second Club Player',
            'status' => 'Aktif',
        ]);
        Player::create([
            'club_id' => $homeClub->id,
            'name' => 'Inactive Home Player',
            'status' => 'Nonaktif',
        ]);
        $match = $this->createMatch($admin, 'Home FC', 'Away FC');

        $this->actingAs($admin)
            ->get(route('matches.lineup', $match))
            ->assertOk()
            ->assertSee('Home Player')
            ->assertSee('Second Club Player')
            ->assertDontSee('Away Player')
            ->assertDontSee('Inactive Home Player');
    }

    public function test_lineup_does_not_fall_back_to_all_players_when_match_team_is_missing(): void
    {
        $admin = $this->createAdmin();
        $club = Club::create(['name' => 'Registered FC']);
        Player::create([
            'club_id' => $club->id,
            'name' => 'Registered Player',
            'status' => 'Aktif',
        ]);
        $match = $this->createMatch($admin, 'Unregistered Team', 'Opponent');

        $this->actingAs($admin)
            ->get(route('matches.lineup', $match))
            ->assertOk()
            ->assertDontSee('Registered Player')
            ->assertSee('Belum ada data pemain aktif yang terdaftar di sistem.');
    }

    public function test_lineup_update_accepts_active_players_from_a_clubs_second_club(): void
    {
        $admin = $this->createAdmin();
        $homeClub = Club::create(['name' => 'Home FC']);
        $playerClub = Club::create(['name' => 'Player Club']);
        $secondClubPlayer = Player::create([
            'club_id' => $playerClub->id,
            'second_club' => $homeClub->name,
            'name' => 'Second Club Player',
            'status' => 'Aktif',
        ]);
        $match = $this->createMatch($admin, 'Home FC', 'Away FC');

        $this->actingAs($admin)
            ->put(route('matches.lineup.update', $match), [
                'formation' => '4-3-3',
                'players' => [
                    $secondClubPlayer->id => [
                        'selected' => '1',
                        'position' => 'ST',
                    ],
                ],
            ])
            ->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('match_players', [
            'match_id' => $match->id,
            'player_id' => $secondClubPlayer->id,
            'position' => 'ST',
        ]);
        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'formation' => '4-3-3',
        ]);
    }

    public function test_lineup_update_rejects_players_from_another_team(): void
    {
        $admin = $this->createAdmin();
        $homeClub = Club::create(['name' => 'Home FC']);
        $awayClub = Club::create(['name' => 'Away FC']);
        $awayPlayer = Player::create([
            'club_id' => $awayClub->id,
            'name' => 'Away Player',
            'status' => 'Aktif',
        ]);
        $match = $this->createMatch($admin, 'Home FC', 'Away FC');

        $this->actingAs($admin)
            ->from(route('matches.lineup', $match))
            ->put(route('matches.lineup.update', $match), [
                'formation' => '4-3-3',
                'players' => [
                    $awayPlayer->id => [
                        'selected' => '1',
                        'position' => 'ST',
                    ],
                ],
            ])
            ->assertSessionHasErrors('player_ids.0');

        $this->assertDatabaseMissing('match_players', [
            'match_id' => $match->id,
            'player_id' => $awayPlayer->id,
        ]);
    }

    public function test_lineup_update_rejects_formations_not_in_the_selection_list(): void
    {
        $admin = $this->createAdmin();
        $match = $this->createMatch($admin, 'Home FC', 'Away FC');

        $this->actingAs($admin)
            ->from(route('matches.lineup', $match))
            ->put(route('matches.lineup.update', $match), [
                'formation' => '4-1-4-1',
            ])
            ->assertSessionHasErrors('formation');
    }

    private function createMatch(User $creator, string $team, string $opponent): MatchSession
    {
        return MatchSession::create([
            'title' => $team,
            'opponent' => $opponent,
            'match_date' => now()->addDay(),
            'status' => 'Upcoming',
            'created_by' => $creator->id,
        ]);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);
    }
}
