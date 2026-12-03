<?php

namespace Tests\Feature\Console;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberWalletCommandsTest extends TestCase
{
    use RefreshDatabase;

    private const WALLET = '0x19e7e376e7c213b7e7e7e46cc70a5dd086daff2a';

    public function test_check_command_reports_login_readiness(): void
    {
        Member::factory()->create([
            'nim' => '20000001',
            'wallet_address' => self::WALLET,
            'status' => 'active',
        ]);

        Member::factory()->create([
            'nim' => '20000002',
            'wallet_address' => null,
            'status' => 'active',
        ]);

        Member::factory()->inactive()->create([
            'nim' => '20000003',
            'wallet_address' => '0x1111111111111111111111111111111111111111',
        ]);

        $this->artisan('app:check-member-wallets')
            ->expectsOutputToContain('Siap login')
            ->expectsOutputToContain('Belum ada wallet')
            ->expectsOutputToContain('Tidak aktif')
            ->expectsOutputToContain('20000001')
            ->expectsOutputToContain('20000002')
            ->expectsOutputToContain('20000003')
            ->expectsOutputToContain('31337')
            ->assertExitCode(0);
    }

    public function test_assign_command_saves_valid_wallet(): void
    {
        $member = Member::factory()->create([
            'nim' => '20000010',
            'wallet_address' => null,
        ]);

        $mixedCaseWallet = '0x19E7E376E7C213B7E7E7E46CC70A5DD086DAFF2A';

        $this->artisan('app:assign-member-wallet')
            ->expectsQuestion('NIM anggota', '20000010')
            ->expectsQuestion('Wallet address', $mixedCaseWallet)
            ->expectsConfirmation('Simpan wallet untuk anggota ini?', 'yes')
            ->expectsOutputToContain('Wallet berhasil disimpan')
            ->assertExitCode(0);

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'wallet_address' => strtolower($mixedCaseWallet),
        ]);
    }

    public function test_assign_command_rejects_invalid_wallet_format(): void
    {
        $member = Member::factory()->create([
            'nim' => '20000011',
            'wallet_address' => null,
        ]);

        $this->artisan('app:assign-member-wallet')
            ->expectsQuestion('NIM anggota', '20000011')
            ->expectsQuestion('Wallet address', '0x123')
            ->expectsOutputToContain('Format wallet tidak valid')
            ->assertExitCode(1);

        $this->assertNull($member->fresh()->wallet_address);
    }

    public function test_assign_command_rejects_wallet_used_by_another_member(): void
    {
        Member::factory()->create([
            'nim' => '20000012',
            'wallet_address' => self::WALLET,
        ]);

        $member = Member::factory()->create([
            'nim' => '20000013',
            'wallet_address' => null,
        ]);

        $this->artisan('app:assign-member-wallet')
            ->expectsQuestion('NIM anggota', '20000013')
            ->expectsQuestion('Wallet address', '0x'.strtoupper(substr(self::WALLET, 2)))
            ->expectsOutputToContain('Wallet sudah digunakan oleh anggota lain')
            ->assertExitCode(1);

        $this->assertNull($member->fresh()->wallet_address);
    }

    public function test_assign_command_does_not_overwrite_existing_wallet_without_replace_option(): void
    {
        $oldWallet = '0x1111111111111111111111111111111111111111';
        $newWallet = '0x2222222222222222222222222222222222222222';

        $member = Member::factory()->create([
            'nim' => '20000014',
            'wallet_address' => $oldWallet,
        ]);

        $this->artisan('app:assign-member-wallet')
            ->expectsQuestion('NIM anggota', '20000014')
            ->expectsQuestion('Wallet address', $newWallet)
            ->expectsOutputToContain('Anggota sudah memiliki wallet')
            ->expectsOutputToContain('--replace')
            ->assertExitCode(1);

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'wallet_address' => $oldWallet,
        ]);
    }

    public function test_assign_command_can_replace_wallet_with_explicit_option_and_confirmation(): void
    {
        $oldWallet = '0x1111111111111111111111111111111111111111';
        $newWallet = '0x2222222222222222222222222222222222222222';

        $member = Member::factory()->create([
            'nim' => '20000015',
            'wallet_address' => $oldWallet,
        ]);

        $this->artisan('app:assign-member-wallet', ['--replace' => true])
            ->expectsQuestion('NIM anggota', '20000015')
            ->expectsQuestion('Wallet address', $newWallet)
            ->expectsConfirmation('Anggota sudah memiliki wallet. Ganti wallet yang lama?', 'yes')
            ->expectsConfirmation('Simpan wallet untuk anggota ini?', 'yes')
            ->expectsOutputToContain('Wallet berhasil disimpan')
            ->assertExitCode(0);

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'wallet_address' => $newWallet,
        ]);
    }

    public function test_assign_command_cancels_replacement_when_not_confirmed(): void
    {
        $oldWallet = '0x1111111111111111111111111111111111111111';
        $newWallet = '0x2222222222222222222222222222222222222222';

        $member = Member::factory()->create([
            'nim' => '20000016',
            'wallet_address' => $oldWallet,
        ]);

        $this->artisan('app:assign-member-wallet', ['--replace' => true])
            ->expectsQuestion('NIM anggota', '20000016')
            ->expectsQuestion('Wallet address', $newWallet)
            ->expectsConfirmation('Anggota sudah memiliki wallet. Ganti wallet yang lama?', 'no')
            ->expectsOutputToContain('Penggantian wallet dibatalkan')
            ->assertExitCode(0);

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'wallet_address' => $oldWallet,
        ]);
    }

    public function test_assign_command_handles_unknown_member(): void
    {
        $this->artisan('app:assign-member-wallet')
            ->expectsQuestion('NIM anggota', '99999999')
            ->expectsOutputToContain('tidak ditemukan')
            ->assertExitCode(1);
    }

    public function test_assign_command_reports_when_wallet_is_already_registered(): void
    {
        $member = Member::factory()->create([
            'nim' => '20000017',
            'wallet_address' => self::WALLET,
        ]);

        $this->artisan('app:assign-member-wallet')
            ->expectsQuestion('NIM anggota', '20000017')
            ->expectsQuestion('Wallet address', '0x'.strtoupper(substr(self::WALLET, 2)))
            ->expectsOutputToContain('Tidak ada perubahan')
            ->assertExitCode(0);

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'wallet_address' => self::WALLET,
        ]);
    }
}
