<?php

namespace App\Console\Commands;

use App\Models\Member;
use Illuminate\Console\Command;

class CheckMemberWalletsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-member-wallets';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memeriksa kesiapan wallet anggota untuk login MetaMask';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $members = Member::query()
            ->orderBy('id')
            ->get(['id', 'name', 'nim', 'wallet_address', 'status']);

        if ($members->isEmpty()) {
            $this->warn('Belum ada data anggota.');

            return self::SUCCESS;
        }

        $rows = $members->map(function (Member $member): array {
            $readiness = match (true) {
                $member->status !== 'active' => 'Tidak aktif',
                $member->wallet_address === null || trim((string) $member->wallet_address) === '' => 'Belum ada wallet',
                default => 'Siap login',
            };

            return [
                $member->id,
                $member->name,
                $member->nim,
                $member->wallet_address ?: '-',
                $member->status,
                $readiness,
            ];
        });

        $this->table(
            ['ID', 'Nama', 'NIM', 'Wallet', 'Status', 'Kesiapan Login'],
            $rows->all()
        );

        $this->newLine();
        $this->line('Chain ID yang diharapkan: '.config('web3.chain_id').' ('.config('web3.chain_name').')');
        $this->line('Masa berlaku challenge: '.config('web3.challenge_ttl').' detik');

        return self::SUCCESS;
    }
}
