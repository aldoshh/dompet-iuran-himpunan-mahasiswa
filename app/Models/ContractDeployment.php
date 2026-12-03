<?php

namespace App\Models;

use Database\Factories\ContractDeploymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'contract_address',
    'network_name',
    'chain_id',
    'deployer_address',
    'deployment_tx_hash',
    'deployed_at',
    'is_active',
])]
class ContractDeployment extends Model
{
    /** @use HasFactory<ContractDeploymentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chain_id' => 'integer',
            'deployed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
