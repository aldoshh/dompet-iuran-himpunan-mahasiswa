<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_ketua_account(): void
    {
        $password = 'RahasiaKuat123!';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Ketua Himpunan')
            ->expectsQuestion('Email', 'ketua@test.local')
            ->expectsChoice('Role', 'ketua', ['ketua', 'admin'])
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Konfirmasi password', $password)
            ->expectsConfirmation('Buat akun ketua dengan email ketua@test.local?', 'yes')
            ->expectsOutputToContain('Akun ketua berhasil dibuat')
            ->doesntExpectOutputToContain($password)
            ->assertExitCode(0);

        $user = User::query()->where('email', 'ketua@test.local')->first();

        $this->assertNotNull($user);
        $this->assertSame('Ketua Himpunan', $user->name);
        $this->assertSame('ketua', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_command_creates_admin_account(): void
    {
        $password = 'RahasiaKuat123!';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Himpunan')
            ->expectsQuestion('Email', 'admin@test.local')
            ->expectsChoice('Role', 'admin', ['ketua', 'admin'])
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Konfirmasi password', $password)
            ->expectsConfirmation('Buat akun admin dengan email admin@test.local?', 'yes')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@test.local',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_email_is_rejected_without_changing_existing_account(): void
    {
        $existing = User::factory()->create([
            'email' => 'duplikat@test.local',
            'name' => 'Akun Lama',
        ]);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Akun Baru')
            ->expectsQuestion('Email', 'duplikat@test.local')
            ->expectsChoice('Role', 'admin', ['ketua', 'admin'])
            ->expectsOutputToContain('Email sudah digunakan oleh akun lain.')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->where('email', 'duplikat@test.local')->count());
        $this->assertDatabaseHas('users', [
            'id' => $existing->id,
            'name' => 'Akun Lama',
        ]);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'bukan-email')
            ->expectsChoice('Role', 'admin', ['ketua', 'admin'])
            ->expectsOutputToContain('Format email tidak valid.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'admin@test.local')
            ->expectsChoice('Role', 'admin', ['ketua', 'admin'])
            ->expectsQuestion('Password', 'RahasiaKuat123!')
            ->expectsQuestion('Konfirmasi password', 'RahasiaKuat456!')
            ->expectsOutputToContain('Konfirmasi password tidak cocok.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'admin@test.local')
            ->expectsChoice('Role', 'admin', ['ketua', 'admin'])
            ->expectsQuestion('Password', 'pendek')
            ->expectsQuestion('Konfirmasi password', 'pendek')
            ->expectsOutputToContain('Password minimal 8 karakter.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_can_cancel_before_account_is_created(): void
    {
        $password = 'RahasiaKuat123!';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Baru')
            ->expectsQuestion('Email', 'admin@test.local')
            ->expectsChoice('Role', 'admin', ['ketua', 'admin'])
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Konfirmasi password', $password)
            ->expectsConfirmation('Buat akun admin dengan email admin@test.local?', 'no')
            ->expectsOutputToContain('Pembuatan akun dibatalkan')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
    }
}
