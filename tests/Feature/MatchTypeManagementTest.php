<?php

namespace Tests\Feature;

use App\Models\MatchType;
use App\Models\MatchSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_and_create_match_types(): void
    {
        $admin = $this->createUser('Super Admin', 'superadmin@example.com');

        $this->actingAs($admin)
            ->get(route('match-types.index'))
            ->assertOk()
            ->assertSee(route('match-types.index'))
            ->assertSee('Jenis Pertandingan');

        $this->withSession(['active_role' => 'Pelatih'])
            ->get(route('match-types.index'))
            ->assertOk()
            ->assertSee(route('match-types.index'));

        $this->post(route('match-types.store'), [
            'type' => 'tournament',
            'tournament_name' => 'Piala Nusantara U-17',
        ])->assertRedirect(route('match-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('match_types', [
            'type' => 'tournament',
            'tournament_name' => 'Piala Nusantara U-17',
        ]);

        $this->post(route('match-types.store'), [
            'type' => 'friendly',
        ])->assertRedirect(route('match-types.index'));

        $this->assertDatabaseHas('match_types', [
            'type' => 'friendly',
            'tournament_name' => null,
        ]);

        $tournament = MatchType::where('type', 'tournament')->firstOrFail();
        $this->get(route('match-types.index'))
            ->assertOk()
            ->assertSee(route('match-types.destroy', $tournament))
            ->assertSee('Jenis pertandingan berhasil ditambahkan.')
            ->assertSee('window.showAppNotification', false)
            ->assertSee('Tutup notifikasi', false);
    }

    public function test_tournament_name_is_required_for_tournament_type(): void
    {
        $admin = $this->createUser('Super Admin', 'superadmin@example.com');

        $this->actingAs($admin)
            ->from(route('match-types.index'))
            ->post(route('match-types.store'), ['type' => 'tournament'])
            ->assertRedirect(route('match-types.index'))
            ->assertSessionHasErrors('tournament_name');

        $this->assertSame(0, MatchType::count());
    }

    public function test_admin_can_delete_match_type_without_deleting_associated_matches(): void
    {
        $admin = $this->createUser('Admin', 'admin@example.com');
        $matchType = MatchType::create([
            'type' => 'tournament',
            'tournament_name' => 'Piala Nusantara',
        ]);
        $match = MatchSession::create([
            'title' => 'Akademi FC',
            'match_type_id' => $matchType->id,
            'match_date' => now()->addDay(),
            'status' => 'Upcoming',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('match-types.destroy', $matchType))
            ->assertRedirect(route('match-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('match_types', ['id' => $matchType->id]);
        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'match_type_id' => null,
        ]);
    }

    public function test_match_type_is_selected_saved_editable_and_shown_in_schedule(): void
    {
        $superAdmin = $this->createUser('Super Admin', 'superadmin@example.com');
        $friendly = MatchType::create(['type' => 'friendly']);
        $tournament = MatchType::create([
            'type' => 'tournament',
            'tournament_name' => 'Piala Nusantara',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('matches.create'))
            ->assertOk()
            ->assertSee('Jenis Pertandingan')
            ->assertSee('Friendly')
            ->assertSee('bg-[#4062D6]', false)
            ->assertSee(route('matches.index'), false)
            ->assertSee('data-loading-label="Menyimpan..."', false);

        $this->post(route('matches.store'), [
            'title' => 'Akademi FC',
            'match_type_id' => $friendly->id,
            'match_date' => now()->addDay()->format('Y-m-d H:i:s'),
            'venue' => 'Stadion Utama',
            'opponent' => 'Lawan FC',
            'formation' => '4-3-3',
        ])->assertRedirect(route('matches.index'));

        $match = MatchSession::firstOrFail();
        $this->assertSame($friendly->id, $match->match_type_id);

        $this->get(route('matches.edit', $match))
            ->assertOk()
            ->assertSee('Friendly')
            ->assertSee('bg-[#4062D6] hover:bg-[#3251b5]', false)
            ->assertSee('data-loading-label="Memperbarui..."', false)
            ->assertDontSee('Kembali');

        $this->get(route('matches.index'))
            ->assertOk()
            ->assertSee('Friendly')
            ->assertSee('Akademi FC');

        $this->put(route('matches.update', $match), [
            'title' => 'Akademi FC',
            'match_type_id' => $tournament->id,
            'match_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'venue' => 'Stadion Utama',
            'opponent' => 'Lawan FC',
            'formation' => '4-3-3',
        ])->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'match_type_id' => $tournament->id,
        ]);

        $this->get(route('matches.index'))
            ->assertOk()
            ->assertSee('Turnamen: Piala Nusantara');
    }

    public function test_existing_match_can_be_updated_to_assign_a_match_type(): void
    {
        $superAdmin = $this->createUser('Super Admin', 'superadmin@example.com');
        $friendly = MatchType::create(['type' => 'friendly']);
        $match = MatchSession::create([
            'title' => 'Akademi Lama FC',
            'match_date' => now()->addDay(),
            'status' => 'Upcoming',
            'created_by' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('matches.edit', $match))
            ->assertOk()
            ->assertSee('Jenis Pertandingan')
            ->assertSee('Friendly');

        $this->put(route('matches.update', $match), [
            'title' => 'Akademi Lama FC',
            'match_type_id' => $friendly->id,
            'match_date' => now()->addDay()->format('Y-m-d H:i:s'),
            'opponent' => 'Lawan FC',
            'venue' => 'Stadion Utama',
            'formation' => '4-3-3',
        ])->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'match_type_id' => $friendly->id,
        ]);
    }

    public function test_final_score_can_be_viewed_and_edited_from_the_match_form(): void
    {
        $admin = $this->createUser('Super Admin', 'scores-admin@example.com');
        $matchType = MatchType::create(['type' => 'friendly']);
        $match = MatchSession::create([
            'title' => 'Akademi FC',
            'opponent' => 'Lawan FC',
            'match_type_id' => $matchType->id,
            'match_date' => now()->subDay(),
            'status' => 'Selesai',
            'created_by' => $admin->id,
            'home_score' => 0,
            'away_score' => 1,
        ]);
        $this->actingAs($admin);

        $this->get(route('matches.edit', $match))
            ->assertOk()
            ->assertSee('Hasil Skor Akhir')
            ->assertSee('id="home_score" name="home_score"', false)
            ->assertSee('id="away_score" name="away_score"', false)
            ->assertSee('value="0"', false)
            ->assertSee('value="1"', false);

        $this->put(route('matches.update', $match), [
            'title' => 'Akademi FC',
            'match_type_id' => $matchType->id,
            'match_date' => now()->subDay()->format('Y-m-d H:i:s'),
            'opponent' => 'Lawan FC',
            'venue' => 'Stadion Utama',
            'formation' => '4-3-3',
            'home_score' => 3,
            'away_score' => 2,
        ])->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'home_score' => 3,
            'away_score' => 2,
        ]);

        $this->put(route('matches.update', $match), [
            'title' => 'Akademi FC',
            'match_type_id' => $matchType->id,
            'match_date' => now()->subDay()->format('Y-m-d H:i:s'),
            'opponent' => 'Lawan FC',
            'venue' => 'Stadion Utama',
            'formation' => '4-3-3',
            'home_score' => '',
            'away_score' => '',
        ])->assertRedirect(route('matches.index'));

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'home_score' => null,
            'away_score' => null,
        ]);
    }

    public function test_only_admin_and_super_admin_can_access_match_type_management(): void
    {
        $player = $this->createUser('Pemain', 'player@example.com');
        $this->actingAs($player)->get(route('match-types.index'))->assertForbidden();

        $superAdmin = $this->createUser('Super Admin', 'superadmin@example.com');
        $this->actingAs($superAdmin)
            ->get(route('match-types.index'))
            ->assertOk()
            ->assertSee(route('match-types.index'));

        $coach = $this->createUser('Pelatih', 'coach@example.com');
        $this->actingAs($coach)
            ->get(route('match-types.index'))
            ->assertForbidden();

        $admin = $this->createUser('Admin', 'admin@example.com');
        $this->actingAs($admin)
            ->withSession(['active_role' => 'Pelatih'])
            ->get(route('match-types.index'))
            ->assertOk()
            ->assertSee(route('match-types.index'));
    }

    private function createUser(string $role, string $email): User
    {
        return User::create([
            'name' => $role,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'Aktif',
        ]);
    }
}
