<?php

namespace Database\Factories;

use App\Models\PaymentPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentPeriod>
 */
class PaymentPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-6 months', 'now');

        return [
            'name' => 'Iuran '.$startDate->format('F Y'),
            'description' => fake()->optional()->sentence(),
            'amount_rupiah' => fake()->randomElement([25000, 50000, 75000, 100000]),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => (clone $startDate)->modify('+1 month')->format('Y-m-d'),
            'status' => 'active',
        ];
    }

    /**
     * Indicate that the payment period is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'closed',
        ]);
    }
}
