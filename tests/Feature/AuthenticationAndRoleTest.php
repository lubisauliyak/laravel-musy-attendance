<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_access_admin_panel(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/admin');
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_scanner_redirects_to_scan_and_cannot_access_admin_panel(): void
    {
        $scanner = User::factory()->scanner()->create([
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => $scanner->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/scan');
        $this->actingAs($scanner)->get('/scan')->assertOk();
        $this->actingAs($scanner)->get('/admin')->assertForbidden();
    }

    public function test_inactive_user_cannot_login_or_access_protected_routes(): void
    {
        $inactive = User::factory()->scanner()->inactive()->create([
            'password' => 'secret123',
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($inactive)->get('/scan')->assertRedirect('/login');
        $this->actingAs($inactive)->getJson('/api/ping')->assertForbidden();
    }

    public function test_ping_requires_authentication_and_returns_ok(): void
    {
        $this->getJson('/api/ping')->assertUnauthorized();

        $scanner = User::factory()->scanner()->create();

        $this->actingAs($scanner)
            ->getJson('/api/ping')
            ->assertOk()
            ->assertExactJson(['ok' => true]);
    }
}
