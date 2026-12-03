<?php

namespace Database\Seeders;

use App\Models\PaymentPeriod;
use Illuminate\Database\Seeder;

class PaymentPeriodSeeder extends Seeder
{
    /**
     * Seed the application's payment periods.
     */
    public function run(): void
    {
        PaymentPeriod::firstOrCreate(
            ['name' => 'Iuran Desember 2026'],
            [
                'description' => 'Iuran wajib anggota periode Desember 2026.',
                'amount_rupiah' => 50000,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'status' => 'active',
            ],
        );

        PaymentPeriod::firstOrCreate(
            ['name' => 'Iuran November 2026'],
            [
                'description' => 'Iuran wajib anggota periode November 2026.',
                'amount_rupiah' => 50000,
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'status' => 'closed',
            ],
        );
    }
}
