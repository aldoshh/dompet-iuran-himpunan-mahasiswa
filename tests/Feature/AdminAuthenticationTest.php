<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AdminLoginController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login Ketua / Admin');
    }

    public function test_ketua_can_login_with_valid_credentials(): void
    {
        $ketua = User::factory()->ketua()->create(['email' => 'ketua@test.local']);

        $this->post('/login', [
            'email' => 'ketua@test.local',
            'password' => 'password',
        ])->assertRedirect(route('dashboard.ketua'));

        $this->assertAuthenticatedAs($ketua, 'admin');
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = User::factory()->create(['email' => 'admin@test.local']);

        $this->post('/login', [
            'email' => 'admin@test.local',
            'password' => 'password',
        ])->assertRedirect(route('dashboard.ketua'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->ketua()->create(['email' => 'ketua@test.local']);

        $this->post('/login', [
            'email' => 'ketua@test.local',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_login_fails_with_unregistered_email(): void
    {
        $this->post('/login', [
            'email' => 'tidak-ada@test.local',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_inactive_account_cannot_login(): void
    {
        User::factory()->ketua()->inactive()->create(['email' => 'nonaktif@test.local']);

        $response = $this->post('/login', [
            'email' => 'nonaktif@test.local',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('tidak aktif', (string) session('errors')->first('email'));
        $this->assertGuest('admin');
    }

    public function test_only_ketua_and_admin_roles_are_allowed(): void
    {
        $this->assertTrue(AdminLoginController::allowsRole('ketua'));
        $this->assertTrue(AdminLoginController::allowsRole('admin'));
        $this->assertFalse(AdminLoginController::allowsRole('anggota'));
        $this->assertFalse(AdminLoginController::allowsRole(null));
    }

    public function test_rate_limiting_blocks_repeated_failed_attempts(): void
    {
        User::factory()->ketua()->create(['email' => 'rate@test.local']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'rate@test.local',
                'password' => 'password-salah',
            ]);
        }

        $this->post('/login', [
            'email' => 'rate@test.local',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Terlalu banyak',
            (string) session('errors')->first('email'),
        );
        $this->assertGuest('admin');
    }

    public function test_admin_can_logout(): void
    {
        $ketua = User::factory()->ketua()->create();

        $this->actingAs($ketua, 'admin')
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest('admin');
    }
}
