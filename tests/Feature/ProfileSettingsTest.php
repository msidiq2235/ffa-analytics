<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_can_open_their_own_account_settings(): void
    {
        foreach (['Super Admin', 'Admin', 'Pelatih', 'Analis', 'Pemain'] as $role) {
            $user = User::create([
                'name' => $role . ' User',
                'email' => strtolower(str_replace(' ', '-', $role)) . '@example.com',
                'password' => Hash::make('old-password'),
                'role' => $role,
                'status' => 'Aktif',
            ]);

            $this->actingAs($user)
                ->get(route('profile.index'))
                ->assertOk()
                ->assertSee('Kelola Akun Saya')
                ->assertSee($user->name)
                ->assertSee($user->email)
                ->assertSee('Pengaturan Password')
                ->assertSee('Password Saat Ini')
                ->assertSee('Perbarui Password')
                ->assertDontSee('Tambah User');

            if ($role === 'Pemain') {
                $this->get(route('profile.index'))
                    ->assertOk()
                    ->assertSee('Keluar Sistem')
                    ->assertSee('aria-label="Buka navigasi"', false)
                    ->assertDontSee('aria-label="Navigasi pemain"', false);
            }
        }
    }

    public function test_user_can_update_only_their_own_password_after_confirming_current_password(): void
    {
        $user = User::create([
            'name' => 'Account Owner',
            'email' => 'account-owner@example.com',
            'password' => Hash::make('old-password'),
            'role' => 'Pelatih',
            'status' => 'Aktif',
        ]);

        $this->actingAs($user)
            ->post(route('password.update'), [
                'current_password' => 'old-password',
                'new_password' => 'new-password',
                'new_password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHas('success', 'Password berhasil diperbarui!');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertFalse(Hash::check('old-password', $user->password));

        $this->post(route('password.update'), [
            'current_password' => 'incorrect-password',
            'new_password' => 'another-password',
            'new_password_confirmation' => 'another-password',
        ])
            ->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
    }
}
