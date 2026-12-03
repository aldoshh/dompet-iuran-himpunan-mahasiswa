<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_expected_tables_exist(): void
    {
        $tables = [
            'users',
            'members',
            'payment_periods',
            'transactions',
            'fund_usages',
            'contract_deployments',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel [{$table}] tidak ditemukan.");
        }
    }

    public function test_users_table_has_role_and_is_active_columns(): void
    {
        $this->assertTrue(
            Schema::hasColumns('users', ['role', 'is_active']),
            'Kolom role / is_active tidak ada pada tabel users.'
        );
    }

    public function test_members_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('members', [
            'id',
            'member_code',
            'wallet_address',
            'name',
            'nim',
            'program_studi',
            'angkatan',
            'phone',
            'status',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_payment_periods_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('payment_periods', [
            'id',
            'name',
            'description',
            'amount_rupiah',
            'start_date',
            'end_date',
            'status',
        ]));
    }

    public function test_transactions_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('transactions', [
            'id',
            'tx_hash',
            'member_id',
            'payment_period_id',
            'wallet_address',
            'transaction_type',
            'amount_rupiah',
            'description',
            'status',
            'recorded_by',
            'block_number',
        ]));
    }

    public function test_fund_usages_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('fund_usages', [
            'id',
            'transaction_id',
            'description',
            'amount_rupiah',
            'recorded_by',
        ]));
    }

    public function test_contract_deployments_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('contract_deployments', [
            'id',
            'contract_address',
            'network_name',
            'chain_id',
            'deployer_address',
            'deployment_tx_hash',
            'deployed_at',
            'is_active',
        ]));
    }
}
