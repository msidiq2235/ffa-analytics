<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_coach_player_lists_show_twenty_players_per_page(): void
    {
        $club = Club::create(['name' => 'Akademi FFA']);
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Super Admin');
        $coach = $this->createUser('Pelatih FFA', 'coach@example.com', 'Pelatih');

        for ($index = 1; $index <= 21; $index++) {
            Player::create([
                'club_id' => $club->id,
                'name' => "Pemain {$index}",
                'position' => 'ST',
                'status' => 'Aktif',
            ]);
        }

        foreach ([$admin, $coach] as $user) {
            $this->actingAs($user)
                ->get(route('players.index', ['position' => 'ST']))
                ->assertOk()
                ->assertViewHas('players', fn ($players) => $players->count() === 20
                    && $players->total() === 21
                    && $players->perPage() === 20)
                ->assertDontSee('Showing')
                ->assertDontSee('Menampilkan')
                ->assertSee('aria-label="Pagination Navigation"', false)
                ->assertSee('page=2')
                ->assertSee('Detail data Pemain 1');

            $this->get(route('players.index', ['position' => 'ST', 'page' => 2]))
                ->assertOk()
                ->assertViewHas('players', fn ($players) => $players->count() === 1
                    && $players->currentPage() === 2
                    && $players->total() === 21);
        }
    }

    public function test_player_detail_page_shows_the_profile_fields_and_links_from_the_database(): void
    {
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Super Admin');
        $club = Club::create(['name' => 'Akademi FFA']);
        $secondClub = Club::create(['name' => 'Klub Kedua']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Pemain Detail',
            'popular_name' => 'Bintang',
            'position' => 'ST',
            'jersey_number' => 10,
            'second_club' => $secondClub->name,
            'nik' => '1234567890',
            'parent_name' => 'Budi Santoso',
            'birth_place' => 'Yogyakarta',
            'birth_date' => '2010-05-12',
            'age_group' => 16,
            'gender' => 'Laki-laki',
            'country' => 'Indonesia',
            'dominant_foot' => 'Kanan',
            'height_cm' => 170,
            'weight_kg' => 60,
            'phone' => '08123456789',
            'email' => 'pemain@example.com',
            'address' => 'Jalan Merdeka',
            'province' => 'DI Yogyakarta',
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('players.index'))
            ->assertOk()
            ->assertSee(route('players.show', $player))
            ->assertSee('Detail data Pemain Detail')
            ->assertSee('#10')
            ->assertSee('bg-slate-50 px-2.5 text-[11px] font-bold text-slate-600', false)
            ->assertDontSee('bg-[#1e293b]');

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertViewIs('players.show')
            ->assertSee('Pemain Detail')
            ->assertSee('Bintang')
            ->assertSee('Akademi FFA')
            ->assertSee('Klub Kedua')
            ->assertSee('1234567890')
            ->assertSee('Budi Santoso')
            ->assertSee('Yogyakarta')
            ->assertSee('12 Mei 2010')
            ->assertSee('Laki-laki')
            ->assertSee('Kanan')
            ->assertSee('170 cm')
            ->assertSee('60 kg')
            ->assertSee('08123456789')
            ->assertSee('pemain@example.com')
            ->assertSee('Jalan Merdeka')
            ->assertSee('DI Yogyakarta')
            ->assertDontSee('Status Pemain')
            ->assertDontSee('Aktif')
            ->assertSee(route('players.edit', $player));
    }

    private function createUser(string $name, string $email, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
            'status' => 'Aktif',
        ]);
    }
}
