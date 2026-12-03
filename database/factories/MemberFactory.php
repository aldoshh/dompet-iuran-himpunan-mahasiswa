<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_code' => 'MBR-'.fake()->unique()->numerify('####'),
            // Wallet address sengaja null: belum ada integrasi MetaMask/blockchain.
            'wallet_address' => null,
            'name' => fake()->name(),
            'nim' => fake()->unique()->numerify('2########'),
            'program_studi' => fake()->randomElement([
                'Informatika',
                'Sistem Informasi',
                'Teknik Komputer',
                'Manajemen Informatika',
            ]),
            'angkatan' => fake()->numberBetween(2019, 2025),
            'phone' => fake()->optional()->phoneNumber(),
            'status' => 'active',
        ];
    }

    /**
     * Indicate that the member is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
