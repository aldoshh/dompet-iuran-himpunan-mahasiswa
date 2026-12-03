<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ListAdminsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:list-admins';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menampilkan daftar akun Ketua dan Admin tanpa data sensitif';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $admins = User::query()
            ->whereIn('role', ['ketua', 'admin'])
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'role', 'is_active']);

        if ($admins->isEmpty()) {
            $this->warn('Belum ada akun Ketua atau Admin.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Nama', 'Email', 'Role', 'Aktif'],
            $admins->map(fn (User $user): array => [
                $user->id,
                $user->name,
                $user->email,
                $user->role,
                $user->is_active ? 'Ya' : 'Tidak',
            ])->all()
        );

        return self::SUCCESS;
    }
}
