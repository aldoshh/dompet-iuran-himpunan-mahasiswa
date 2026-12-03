<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's users.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'ketua@example.com'],
            [
                'name' => 'Ketua Himpunan',
                'password' => 'password',
                'role' => 'ketua',
                'is_active' => true,
            ],
        );

        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Himpunan',
                'password' => 'password',
                'role' => 'admin',
                'is_active' => true,
            ],
        );
    }
}
