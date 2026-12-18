<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginRememberTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_show_saphyr_branding(): void
    {
        foreach ([route('login'), route('password.request')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('>SAPHYR</h1>', false)
                ->assertSee('Smart Athlete Assessment Physical Report');
        }
    }

    public function test_login_remembers_the_user_when_requested(): void
    {
        $user = User::factory()->create([
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertNotEmpty($user->fresh()->getRememberToken());
        $this->assertTrue(
            collect($response->headers->getCookies())
                ->contains(fn($cookie) => $cookie->getName() === Auth::guard()->getRecallerName())
        );
    }

    public function test_login_does_not_remember_the_user_when_not_requested(): void
    {
        $user = User::factory()->create([
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertFalse(
            collect($response->headers->getCookies())
                ->contains(fn($cookie) => $cookie->getName() === Auth::guard()->getRecallerName())
        );
    }
}
