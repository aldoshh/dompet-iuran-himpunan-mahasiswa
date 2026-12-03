<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\PaymentPeriod;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Tidak ada data blockchain palsu: tx_hash & block_number dibiarkan null.
            'tx_hash' => null,
            'member_id' => Member::factory(),
            'payment_period_id' => PaymentPeriod::factory(),
            'wallet_address' => null,
            'transaction_type' => 'contribution',
            'amount_rupiah' => fake()->randomElement([25000, 50000, 75000, 100000]),
            'description' => 'Pembayaran iuran anggota.',
            'status' => 'pending',
            'recorded_by' => User::factory(),
            'block_number' => null,
        ];
    }

    /**
     * Indicate that the transaction is an expense.
     */
    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'member_id' => null,
            'payment_period_id' => null,
            'transaction_type' => 'expense',
            'description' => 'Pengeluaran dana himpunan.',
        ]);
    }

    /**
     * Indicate that the transaction has been confirmed.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
        ]);
    }
}
