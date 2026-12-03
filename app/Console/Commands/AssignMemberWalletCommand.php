<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Support\EthereumAddress;
use Illuminate\Console\Command;

class AssignMemberWalletCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:assign-member-wallet
                            {--replace : Ganti wallet anggota yang sudah terdaftar (perlu konfirmasi eksplisit)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghubungkan wallet MetaMask dengan anggota untuk kebutuhan pengujian';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $nim = trim((string) $this->ask('NIM anggota'));

        $member = Member::query()->where('nim', $nim)->first();

        if ($member === null) {
            $this->error("Anggota dengan NIM {$nim} tidak ditemukan.");

            return self::FAILURE;
        }

        $walletInput = trim((string) $this->ask('Wallet address'));

        if (! EthereumAddress::isValid($walletInput)) {
            $this->error('Format wallet tidak valid. Gunakan alamat Ethereum 0x diikuti 40 karakter heksadesimal.');

            return self::FAILURE;
        }

        $wallet = EthereumAddress::normalize($walletInput);

        $usedBy = Member::query()
            ->whereRaw('LOWER(wallet_address) = ?', [$wallet])
            ->whereKeyNot($member->getKey())
            ->first();

        if ($usedBy !== null) {
            $this->error("Wallet sudah digunakan oleh anggota lain ({$usedBy->nim}).");

            return self::FAILURE;
        }

        $existingWallet = $member->wallet_address !== null
            ? strtolower((string) $member->wallet_address)
            : null;

        if ($existingWallet === $wallet) {
            $this->info("Wallet {$wallet} sudah terdaftar untuk {$member->name} ({$member->nim}). Tidak ada perubahan.");

            return self::SUCCESS;
        }

        if ($existingWallet !== null) {
            if (! $this->option('replace')) {
                $this->error('Anggota sudah memiliki wallet. Wallet tidak ditimpa secara otomatis.');
                $this->line('Gunakan opsi --replace jika pengelola secara eksplisit menyetujui penggantian wallet.');

                return self::FAILURE;
            }

            $this->warn("Wallet lama: {$existingWallet}");

            if (! $this->confirm('Anggota sudah memiliki wallet. Ganti wallet yang lama?')) {
                $this->warn('Penggantian wallet dibatalkan. Tidak ada data yang disimpan.');

                return self::SUCCESS;
            }
        }

        $this->line("Anggota: {$member->name} ({$member->nim})");
        $this->line("Wallet: {$wallet}");

        if (! $this->confirm('Simpan wallet untuk anggota ini?')) {
            $this->warn('Penyimpanan wallet dibatalkan. Tidak ada data yang disimpan.');

            return self::SUCCESS;
        }

        $member->update([
            'wallet_address' => $wallet,
            'wallet_connected_at' => now(),
        ]);

        $this->info("Wallet berhasil disimpan untuk {$member->name} ({$member->nim}).");
        $this->line('Pastikan MetaMask menggunakan chain ID '.config('web3.chain_id').' saat menguji login.');

        return self::SUCCESS;
    }
}
