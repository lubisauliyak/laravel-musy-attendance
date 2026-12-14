<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_displays_landing_page(): void
    {
        $this->get('/')->assertOk()->assertSee('Musy');
    }

    public function test_admin_can_login_and_access_admin_panel(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => 'secret123',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'secret123',
            ])
            ->call('authenticate')
            ->assertRedirect('/admin');

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_scanner_redirects_to_scan_and_cannot_access_admin_panel(): void
    {
        $scanner = User::factory()->scanner()->create([
            'password' => 'secret123',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $scanner->email,
                'password' => 'secret123',
            ])
            ->call('authenticate')
            ->assertRedirect('/scan');

        $this->actingAs($scanner)->get('/scan')->assertOk();
        $this->actingAs($scanner)->get('/admin')->assertForbidden();
    }

    public function test_inactive_user_cannot_login_or_access_protected_routes(): void
    {
        $inactive = User::factory()->scanner()->inactive()->create([
            'password' => 'secret123',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $inactive->email,
                'password' => 'secret123',
            ])
            ->call('authenticate')
            ->assertHasErrors(['data.email']);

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
