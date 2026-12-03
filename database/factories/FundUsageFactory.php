<?php

namespace Database\Factories;

use App\Models\FundUsage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundUsage>
 */
class FundUsageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory()->expense(),
            'description' => fake()->sentence(),
            'amount_rupiah' => fake()->randomElement([10000, 20000, 50000]),
            'recorded_by' => User::factory(),
        ];
    }
}
