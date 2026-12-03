<?php

namespace Database\Seeders;

use App\Models\ContractDeployment;
use Illuminate\Database\Seeder;

class ContractDeploymentSeeder extends Seeder
{
    /**
     * Seed a placeholder contract deployment record.
     *
     * Belum ada smart contract yang benar-benar di-deploy, sehingga semua nilai
     * alamat/hash memakai placeholder dan is_active = false.
     */
    public function run(): void
    {
        ContractDeployment::firstOrCreate(
            ['network_name' => 'localhost-dev'],
            [
                'contract_address' => 'belum-deploy',
                'chain_id' => 31337,
                'deployer_address' => 'belum-deploy',
                'deployment_tx_hash' => null,
                'deployed_at' => null,
                'is_active' => false,
            ],
        );
    }
}
