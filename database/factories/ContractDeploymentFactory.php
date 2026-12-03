<?php

namespace Database\Factories;

use App\Models\ContractDeployment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractDeployment>
 */
class ContractDeploymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Nilai alamat/hash memakai placeholder yang jelas (bukan data blockchain asli).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_address' => 'placeholder-contract-'.fake()->unique()->numerify('########'),
            'network_name' => 'localhost-dev',
            'chain_id' => 31337,
            'deployer_address' => 'placeholder-deployer-'.fake()->numerify('########'),
            'deployment_tx_hash' => null,
            'deployed_at' => null,
            'is_active' => false,
        ];
    }

    /**
     * Indicate that the deployment is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }
}
