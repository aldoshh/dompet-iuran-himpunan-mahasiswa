<?php

namespace Tests\Feature;

use App\Livewire\DashboardAnggota;
use App\Livewire\DashboardKetua;
use App\Livewire\IncomeExpenseChart;
use App\Livewire\RecentTransactions;
use App\Models\Member;
use App\Models\PaymentPeriod;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_ketua_computes_statistics_from_database(): void
    {
        $member = Member::factory()->create(['status' => 'active']);

        Transaction::factory()->create([
            'member_id' => $member->id,
            'transaction_type' => 'contribution',
            'amount_rupiah' => 50000,
            'status' => 'confirmed',
        ]);

        Transaction::factory()->expense()->create([
            'amount_rupiah' => 20000,
            'status' => 'confirmed',
        ]);

        Livewire::test(DashboardKetua::class)
            ->assertOk()
            ->assertViewHas('statistics', function (array $statistics): bool {
                return $statistics['total_members'] === 1
                    && $statistics['active_members'] === 1
                    && $statistics['total_income'] === 50000
                    && $statistics['total_expense'] === 20000
                    && $statistics['balance'] === 30000;
            });
    }

    public function test_income_expense_chart_builds_monthly_series(): void
    {
        Livewire::test(IncomeExpenseChart::class)
            ->assertOk()
            ->assertViewHas('chart', function (array $chart): bool {
                return count($chart['labels']) === 6
                    && count($chart['income']) === 6
                    && count($chart['expense']) === 6;
            });
    }

    public function test_recent_transactions_component_renders(): void
    {
        $member = Member::factory()->create();
        Transaction::factory()->create(['member_id' => $member->id]);

        Livewire::test(RecentTransactions::class)
            ->assertOk()
            ->assertViewHas('transactions');
    }

    public function test_dashboard_anggota_shows_authenticated_member_and_wallet_status(): void
    {
        $member = Member::factory()->create([
            'name' => 'Budi Santoso',
            'wallet_address' => null,
            'status' => 'active',
        ]);

        $this->actingAs($member, 'member');

        Livewire::test(DashboardAnggota::class)
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Wallet belum terhubung');
    }

    public function test_dashboard_anggota_shows_connected_wallet(): void
    {
        $member = Member::factory()->create([
            'wallet_address' => 'test-wallet-address',
            'status' => 'active',
        ]);

        $this->actingAs($member, 'member');

        Livewire::test(DashboardAnggota::class)
            ->assertOk()
            ->assertSee('Wallet terhubung');
    }

    public function test_dashboard_anggota_summarises_payment_for_active_period(): void
    {
        $period = PaymentPeriod::factory()->create([
            'status' => 'active',
            'amount_rupiah' => 50000,
        ]);

        $member = Member::factory()->create(['status' => 'active']);

        Transaction::factory()->create([
            'member_id' => $member->id,
            'payment_period_id' => $period->id,
            'transaction_type' => 'contribution',
            'amount_rupiah' => 50000,
            'status' => 'confirmed',
        ]);

        $this->actingAs($member, 'member');

        Livewire::test(DashboardAnggota::class)
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total_paid'] === 50000
                    && $summary['payment_status'] === 'lunas'
                    && $summary['amount_due'] === 50000;
            });
    }

    public function test_dashboard_anggota_marks_active_period_as_unpaid_when_no_transaction(): void
    {
        PaymentPeriod::factory()->create(['status' => 'active', 'amount_rupiah' => 50000]);
        $member = Member::factory()->create(['status' => 'active']);

        $this->actingAs($member, 'member');

        Livewire::test(DashboardAnggota::class)
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['payment_status'] === 'belum_bayar'
                    && $summary['total_paid'] === 0
                    && $summary['amount_due'] === 50000;
            });
    }
}
