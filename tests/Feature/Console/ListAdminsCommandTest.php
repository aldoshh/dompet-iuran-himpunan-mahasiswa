<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListAdminsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_lists_admins_without_password_data(): void
    {
        $ketua = User::factory()->ketua()->create([
            'name' => 'Ketua Himpunan',
            'email' => 'ketua@test.local',
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Himpunan',
            'email' => 'admin@test.local',
            'is_active' => false,
        ]);

        $this->artisan('app:list-admins')
            ->expectsOutputToContain('ketua@test.local')
            ->expectsOutputToContain('admin@test.local')
            ->expectsOutputToContain('Ketua Himpunan')
            ->expectsOutputToContain('Admin Himpunan')
            ->expectsOutputToContain('Tidak')
            ->doesntExpectOutputToContain($ketua->getAuthPassword())
            ->doesntExpectOutputToContain($admin->getAuthPassword())
            ->assertExitCode(0);
    }

    public function test_command_shows_message_when_no_admin_exists(): void
    {
        $this->artisan('app:list-admins')
            ->expectsOutputToContain('Belum ada akun Ketua atau Admin.')
            ->assertExitCode(0);
    }
}
