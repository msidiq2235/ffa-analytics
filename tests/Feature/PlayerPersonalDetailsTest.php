<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerPersonalDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_parent_and_separated_birth_details_can_be_saved_and_updated(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)
            ->get(route('players.create'))
            ->assertOk()
            ->assertSee('Nama Orang Tua')
            ->assertSee('Tempat Lahir')
            ->assertSee('Tanggal Lahir')
            ->assertSee('type="date"', false);

        $this->post(route('players.store'), [
            'name' => 'Pemain Contoh',
            'position' => 'ST',
            'club_id' => $club->id,
            'parent_name' => 'Budi Santoso',
            'birth_place' => 'Yogyakarta',
            'birth_date' => '2010-05-12',
        ])->assertRedirect(route('players.index'));

        $player = Player::where('name', 'Pemain Contoh')->firstOrFail();
        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'parent_name' => 'Budi Santoso',
            'birth_place' => 'Yogyakarta',
            'birth_date' => '2010-05-12',
        ]);

        $this->get(route('players.edit', $player))
            ->assertOk()
            ->assertSee('value="2010-05-12"', false);

        $this->put(route('players.update', $player), [
            'name' => 'Pemain Contoh',
            'position' => 'ST',
            'club_id' => $club->id,
            'parent_name' => 'Siti Santoso',
            'birth_place' => 'Sleman',
            'birth_date' => '2010-06-15',
            'status' => 'Aktif',
        ])->assertRedirect(route('players.index'));

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'parent_name' => 'Siti Santoso',
            'birth_place' => 'Sleman',
            'birth_date' => '2010-06-15',
        ]);
    }

    public function test_birth_date_requires_a_valid_date_input(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)
            ->from(route('players.create'))
            ->post(route('players.store'), [
                'name' => 'Pemain Contoh',
                'position' => 'ST',
                'club_id' => $club->id,
                'birth_date' => '12-05-2010',
            ])
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors('birth_date');

        $this->assertDatabaseMissing('players', ['name' => 'Pemain Contoh']);
    }
}
