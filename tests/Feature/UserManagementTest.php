<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_player_user_also_creates_the_linked_player_profile(): void
    {
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Super Admin');
        $club = Club::create(['name' => 'Akademi FFA']);

        $this->actingAs($admin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Klub Utama')
            ->assertSee('Posisi Utama')
            ->assertSee('Nomor Punggung')
            ->assertSee('Akademi FFA');

        $this->post(route('users.store'), [
            'name' => 'Pemain Baru',
            'email' => 'pemain@example.com',
            'password' => 'password123',
            'role' => 'Pemain',
            'club_id' => $club->id,
            'position' => 'ST',
            'jersey_number' => 9,
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'pemain@example.com')->firstOrFail();
        $this->assertDatabaseHas('players', [
            'user_id' => $user->id,
            'club_id' => $club->id,
            'name' => $user->name,
            'email' => $user->email,
            'position' => 'ST',
            'jersey_number' => 9,
            'status' => 'Aktif',
        ]);
        $this->assertSame($user->id, $user->player->user_id);
        $this->get(route('players.index'))->assertOk()->assertSee('Pemain Baru');
    }

    public function test_player_user_requires_a_club_and_valid_position_without_creating_partial_records(): void
    {
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Super Admin');
        $club = Club::create(['name' => 'Akademi FFA']);

        $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Pemain Tidak Lengkap',
                'email' => 'pemain@example.com',
                'password' => 'password123',
                'role' => 'Pemain',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['club_id', 'position']);

        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Pemain Tidak Lengkap',
                'email' => 'pemain@example.com',
                'password' => 'password123',
                'role' => 'Pemain',
                'club_id' => $club->id,
                'position' => 'XYZ',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['position']);

        $this->assertDatabaseMissing('users', ['email' => 'pemain@example.com']);
        $this->assertSame(0, Player::count());
    }

    public function test_non_player_user_creation_does_not_create_a_player_profile(): void
    {
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Super Admin');

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Analis Baru',
                'email' => 'analis@example.com',
                'password' => 'password123',
                'role' => 'Analis',
                'club_id' => 999,
                'position' => 'XYZ',
                'jersey_number' => -1,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'analis@example.com', 'role' => 'Analis']);
        $this->assertSame(0, Player::count());
    }

    public function test_user_management_paginates_twenty_users_and_keeps_filters_on_next_page(): void
    {
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Super Admin');
        for ($index = 1; $index <= 25; $index++) {
            $this->createUser("Pemain {$index}", "pemain{$index}@example.com", 'Pemain');
        }

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'Pemain']))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 20
                && $users->total() === 25
                && $users->perPage() === 20)
            ->assertSee('page=2');

        $this->get(route('users.index', ['role' => 'Pemain', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 5
                && $users->currentPage() === 2
                && $users->total() === 25);
    }

    public function test_admin_dashboard_does_not_show_the_statistics_summary_card(): void
    {
        $admin = $this->createUser('Admin FFA', 'admin@example.com', 'Admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ringkasan Statistik');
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
