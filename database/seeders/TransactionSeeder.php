<?php

namespace Database\Seeders;

use App\Models\FundUsage;
use App\Models\Member;
use App\Models\PaymentPeriod;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Seed the application's transactions.
     *
     * Catatan: tidak ada tx_hash / block_number, karena integrasi blockchain
     * belum tersedia. Data ini murni catatan di MySQL dengan status pending.
     */
    public function run(): void
    {
        $ketua = User::where('role', 'ketua')->first();
        $activePeriod = PaymentPeriod::where('status', 'active')->first();

        if ($activePeriod === null) {
            return;
        }

        Member::where('status', 'active')->each(function (Member $member) use ($ketua, $activePeriod): void {
            Transaction::firstOrCreate(
                [
                    'member_id' => $member->id,
                    'payment_period_id' => $activePeriod->id,
                    'transaction_type' => 'contribution',
                ],
                [
                    'tx_hash' => null,
                    'wallet_address' => $member->wallet_address,
                    'amount_rupiah' => $activePeriod->amount_rupiah,
                    'description' => 'Iuran '.$activePeriod->name.' - '.$member->name,
                    'status' => 'pending',
                    'recorded_by' => $ketua?->id,
                    'block_number' => null,
                ],
            );
        });

        $expense = Transaction::firstOrCreate(
            [
                'transaction_type' => 'expense',
                'description' => 'Pembelian perlengkapan sekretariat.',
            ],
            [
                'tx_hash' => null,
                'member_id' => null,
                'payment_period_id' => null,
                'wallet_address' => null,
                'amount_rupiah' => 20000,
                'status' => 'pending',
                'recorded_by' => $ketua?->id,
                'block_number' => null,
            ],
        );

        FundUsage::firstOrCreate(
            ['transaction_id' => $expense->id],
            [
                'description' => 'Pembelian perlengkapan sekretariat.',
                'amount_rupiah' => 20000,
                'recorded_by' => $ketua?->id,
            ],
        );
    }
}
