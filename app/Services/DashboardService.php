<?php

namespace App\Services;

use App\Models\FundUsage;
use App\Models\Member;
use App\Models\PaymentPeriod;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Aggregate statistics for the ketua dashboard.
     *
     * @return array{total_members: int, active_members: int, inactive_members: int, connected_wallets: int, active_periods: int, latest_period: ?PaymentPeriod, total_income: int, total_expense: int, balance: int}
     */
    public function ketuaStatistics(): array
    {
        $totalIncome = (int) Transaction::query()
            ->where('transaction_type', 'contribution')
            ->where('status', '!=', 'failed')
            ->sum('amount_rupiah');

        $totalExpense = (int) Transaction::query()
            ->where('transaction_type', 'expense')
            ->where('status', '!=', 'failed')
            ->sum('amount_rupiah');

        $totalMembers = Member::query()->count();
        $activeMembers = Member::query()->where('status', 'active')->count();

        return [
            'total_members' => $totalMembers,
            'active_members' => $activeMembers,
            'inactive_members' => $totalMembers - $activeMembers,
            'connected_wallets' => Member::query()
                ->whereNotNull('wallet_address')
                ->where('wallet_address', '!=', '')
                ->count(),
            'active_periods' => PaymentPeriod::query()->where('status', 'active')->count(),
            'latest_period' => PaymentPeriod::query()
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->first(),
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'balance' => $totalIncome - $totalExpense,
        ];
    }

    /**
     * Monthly income/expense series for the last N months.
     *
     * @return array{labels: array<int, string>, income: array<int, int>, expense: array<int, int>}
     */
    public function monthlyCashflow(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $income = $this->sumByMonth('contribution', $start);
        $expense = $this->sumByMonth('expense', $start);

        $labels = [];
        $incomeSeries = [];
        $expenseSeries = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');

            $labels[] = $month->locale('id')->translatedFormat('M Y');
            $incomeSeries[] = (int) ($income[$key] ?? 0);
            $expenseSeries[] = (int) ($expense[$key] ?? 0);
        }

        return [
            'labels' => $labels,
            'income' => $incomeSeries,
            'expense' => $expenseSeries,
        ];
    }

    /**
     * Latest contribution transactions.
     *
     * @return Collection<int, Transaction>
     */
    public function recentContributions(int $limit = 5): Collection
    {
        return Transaction::query()
            ->with(['member', 'paymentPeriod'])
            ->where('transaction_type', 'contribution')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Latest fund usage records.
     *
     * @return Collection<int, FundUsage>
     */
    public function recentFundUsages(int $limit = 5): Collection
    {
        return FundUsage::query()
            ->with(['transaction', 'recordedBy'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Latest transactions of any type.
     *
     * @return Collection<int, Transaction>
     */
    public function recentTransactions(int $limit = 6): Collection
    {
        return Transaction::query()
            ->with(['member', 'paymentPeriod'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * All active payment periods.
     *
     * @return Collection<int, PaymentPeriod>
     */
    public function activePeriods(): Collection
    {
        return PaymentPeriod::query()
            ->where('status', 'active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The most recent active payment period, if any.
     */
    public function activePeriod(): ?PaymentPeriod
    {
        return $this->activePeriods()->first();
    }

    /**
     * Aggregated information for a single member.
     *
     * @return array{member: Member, total_paid: int, paid_periods: int, active_period: ?PaymentPeriod, active_transaction: ?Transaction, active_periods: Collection<int, array{period: PaymentPeriod, transaction: ?Transaction, status: string, amount_due: int}>, payment_status: string, amount_due: int}
     */
    public function memberSummary(Member $member): array
    {
        $totalPaid = (int) Transaction::query()
            ->where('member_id', $member->id)
            ->where('transaction_type', 'contribution')
            ->where('status', '!=', 'failed')
            ->sum('amount_rupiah');

        $paidPeriods = Transaction::query()
            ->where('member_id', $member->id)
            ->where('transaction_type', 'contribution')
            ->where('status', 'confirmed')
            ->distinct()
            ->count('payment_period_id');

        $activePeriods = $this->activePeriods();
        $contributions = $this->contributionsByPeriod($member, $activePeriods->pluck('id')->all());

        $activePeriodDetails = $activePeriods->map(function (PaymentPeriod $period) use ($contributions): array {
            $transaction = $contributions->get($period->id)?->first();

            return [
                'period' => $period,
                'transaction' => $transaction,
                'status' => $this->paymentStatusFor($transaction),
                'amount_due' => (int) $period->amount_rupiah,
            ];
        })->values();

        $activePeriod = $activePeriods->first();
        $activeTransaction = $activePeriod !== null
            ? ($contributions->get($activePeriod->id)?->first())
            : null;

        $paymentStatus = match (true) {
            $activePeriodDetails->isEmpty() => 'tidak_ada_periode',
            $activePeriodDetails->every(fn (array $row): bool => $row['status'] === 'lunas') => 'lunas',
            $activePeriodDetails->contains(fn (array $row): bool => $row['status'] === 'menunggu_konfirmasi') => 'menunggu_konfirmasi',
            $activePeriodDetails->contains(fn (array $row): bool => $row['status'] === 'gagal') => 'gagal',
            default => 'belum_bayar',
        };

        return [
            'member' => $member,
            'total_paid' => $totalPaid,
            'paid_periods' => $paidPeriods,
            'active_period' => $activePeriod,
            'active_transaction' => $activeTransaction,
            'active_periods' => $activePeriodDetails,
            'payment_status' => $paymentStatus,
            'amount_due' => (int) $activePeriods->sum('amount_rupiah'),
        ];
    }

    /**
     * Payment status for every payment period, from one member's perspective.
     *
     * @return Collection<int, array{period: PaymentPeriod, transaction: ?Transaction, status: string}>
     */
    public function memberPeriodOverview(Member $member): Collection
    {
        $periods = PaymentPeriod::query()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $contributions = $this->contributionsByPeriod($member, $periods->pluck('id')->all());

        return $periods->map(function (PaymentPeriod $period) use ($contributions): array {
            $transaction = $contributions->get($period->id)?->first();

            return [
                'period' => $period,
                'transaction' => $transaction,
                'status' => $this->paymentStatusFor($transaction),
            ];
        })->values();
    }

    /**
     * Contribution history for a single member.
     *
     * @return Collection<int, Transaction>
     */
    public function memberTransactions(Member $member, int $limit = 10): Collection
    {
        return Transaction::query()
            ->with('paymentPeriod')
            ->where('member_id', $member->id)
            ->where('transaction_type', 'contribution')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Group a member's contribution transactions by payment period.
     *
     * @param  array<int, int>  $periodIds
     * @return Collection<int, Collection<int, Transaction>>
     */
    private function contributionsByPeriod(Member $member, array $periodIds): Collection
    {
        if ($periodIds === []) {
            return collect();
        }

        return Transaction::query()
            ->where('member_id', $member->id)
            ->where('transaction_type', 'contribution')
            ->whereIn('payment_period_id', $periodIds)
            ->latest()
            ->get()
            ->groupBy('payment_period_id');
    }

    /**
     * Determine the payment status label for a transaction.
     */
    private function paymentStatusFor(?Transaction $transaction): string
    {
        return match (true) {
            $transaction === null => 'belum_bayar',
            $transaction->status === 'confirmed' => 'lunas',
            $transaction->status === 'pending' => 'menunggu_konfirmasi',
            default => 'gagal',
        };
    }

    /**
     * Sum amounts of a transaction type grouped by year-month.
     *
     * @return Collection<string, int|string>
     */
    private function sumByMonth(string $type, Carbon $start): Collection
    {
        return Transaction::query()
            ->where('transaction_type', $type)
            ->where('status', '!=', 'failed')
            ->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(amount_rupiah) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');
    }
}
