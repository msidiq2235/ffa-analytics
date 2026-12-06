<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\Player;
use App\Models\User;
use App\Models\VectorDirection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VectorEventManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_analyst_can_edit_delete_and_undo_delete_for_vector_events(): void
    {
        [$analyst, $match, $player] = $this->createVectorFixture();
        $vector = $this->createVector($analyst, $match, $player);

        $this->actingAs($analyst)
            ->patchJson(route('matches.updateVector', [$match, $vector->id]), [
                'player_id' => $player->id,
                'action_type' => 'CROSS',
                'subtype' => 'UNSUCCESS',
                'start_x' => 15,
                'start_y' => 25,
                'end_x' => 55,
                'end_y' => 65,
            ])
            ->assertOk()
            ->assertJsonPath('data.action_type', 'CROSS')
            ->assertJsonPath('data.subtype', 'UNSUCCESS')
            ->assertJsonPath('data.match_minute', 12);

        $this->assertDatabaseHas('vector_directions', [
            'id' => $vector->id,
            'start_x' => 15,
            'start_y' => 25,
            'end_x' => 55,
            'end_y' => 65,
            'match_minute' => 12,
        ]);

        $this->actingAs($analyst)
            ->deleteJson(route('matches.deleteVector', [$match, $vector->id]))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSoftDeleted('vector_directions', ['id' => $vector->id]);
        $this->assertSame(0, VectorDirection::query()->where('match_id', $match->id)->count());

        $this->actingAs($analyst)
            ->postJson(route('matches.restoreVector', [$match, $vector->id]))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('vector_directions', [
            'id' => $vector->id,
            'deleted_at' => null,
            'action_type' => 'CROSS',
        ]);

        $match->update(['vector_locked' => true]);
        $this->actingAs($analyst)
            ->patchJson(route('matches.updateVector', [$match, $vector->id]), [
                'player_id' => $player->id,
                'action_type' => 'SHOT',
                'subtype' => 'GOAL',
                'start_x' => 10,
                'start_y' => 20,
                'end_x' => 30,
                'end_y' => 40,
            ])
            ->assertStatus(423);
        $this->actingAs($analyst)
            ->deleteJson(route('matches.deleteVector', [$match, $vector->id]))
            ->assertStatus(423);
        $this->actingAs($analyst)
            ->postJson(route('matches.restoreVector', [$match, $vector->id]))
            ->assertStatus(423);
    }

    public function test_vector_mutations_are_scoped_to_the_requested_match(): void
    {
        [$analyst, $match, $player] = $this->createVectorFixture();
        $otherMatch = $this->createMatch($analyst, 'Other Match');
        $vector = $this->createVector($analyst, $match, $player);

        $this->actingAs($analyst)
            ->patchJson(route('matches.updateVector', [$otherMatch, $vector->id]), [
                'player_id' => $player->id,
                'action_type' => 'SHOT',
                'subtype' => 'GOAL',
                'start_x' => 10,
                'start_y' => 20,
                'end_x' => 30,
                'end_y' => 40,
                'timestamp_mode' => 'manual',
                'match_minute' => 5,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('vector_directions', [
            'id' => $vector->id,
            'match_id' => $match->id,
            'action_type' => 'SHOT',
        ]);
    }

    private function createVectorFixture(): array
    {
        $analyst = User::create([
            'name' => 'Vector Analyst',
            'email' => 'vector-management@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Vector Management FC']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Vector Player',
            'status' => 'Aktif',
            'position' => 'CM',
        ]);
        $match = $this->createMatch($analyst, 'Vector Management Match');
        $match->players()->attach($player->id, ['position' => 'CM']);

        return [$analyst, $match, $player];
    }

    private function createMatch(User $analyst, string $title): MatchSession
    {
        return MatchSession::create([
            'title' => $title,
            'match_date' => now(),
            'status' => 'Live',
            'status_override' => 'Live',
            'created_by' => $analyst->id,
        ]);
    }

    private function createVector(User $analyst, MatchSession $match, Player $player): VectorDirection
    {
        return VectorDirection::create([
            'match_id' => $match->id,
            'player_id' => $player->id,
            'analyst_id' => $analyst->id,
            'action_type' => 'SHOT',
            'subtype' => 'ON_TARGET',
            'start_x' => 10,
            'start_y' => 20,
            'end_x' => 30,
            'end_y' => 40,
            'match_minute' => 12,
        ]);
    }
}
