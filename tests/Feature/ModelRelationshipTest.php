<?php

namespace Tests\Feature;

use App\Models\FundUsage;
use App\Models\Member;
use App\Models\PaymentPeriod;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_has_many_transactions(): void
    {
        $member = Member::factory()->create();
        $transaction = Transaction::factory()->create(['member_id' => $member->id]);

        $this->assertInstanceOf(Member::class, $transaction->member);
        $this->assertTrue($member->transactions->contains($transaction));
    }

    public function test_payment_period_has_many_transactions(): void
    {
        $period = PaymentPeriod::factory()->create();
        $transaction = Transaction::factory()->create(['payment_period_id' => $period->id]);

        $this->assertInstanceOf(PaymentPeriod::class, $transaction->paymentPeriod);
        $this->assertTrue($period->transactions->contains($transaction));
    }

    public function test_user_has_many_recorded_transactions(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->create(['recorded_by' => $user->id]);

        $this->assertInstanceOf(User::class, $transaction->recordedBy);
        $this->assertTrue($user->recordedTransactions->contains($transaction));
    }

    public function test_transaction_has_one_fund_usage(): void
    {
        $fundUsage = FundUsage::factory()->create();
        $transaction = $fundUsage->transaction;

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertInstanceOf(FundUsage::class, $transaction->fundUsage);
        $this->assertTrue($transaction->fundUsage->is($fundUsage));
    }

    public function test_user_has_many_recorded_fund_usages(): void
    {
        $user = User::factory()->create();
        $fundUsage = FundUsage::factory()->create(['recorded_by' => $user->id]);

        $this->assertInstanceOf(User::class, $fundUsage->recordedBy);
        $this->assertTrue($user->recordedFundUsages->contains($fundUsage));
    }

    public function test_deleting_member_keeps_transaction_history(): void
    {
        $member = Member::factory()->create();
        $transaction = Transaction::factory()->create(['member_id' => $member->id]);

        $member->delete();

        $this->assertNull($transaction->fresh()->member_id);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }

    public function test_deleting_user_keeps_transaction_history(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->create(['recorded_by' => $user->id]);

        $user->delete();

        $this->assertNull($transaction->fresh()->recorded_by);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }

    public function test_nullable_wallet_address_allows_multiple_members(): void
    {
        Member::factory()->count(2)->create(['wallet_address' => null]);

        $this->assertSame(2, Member::whereNull('wallet_address')->count());
    }

    public function test_models_cast_numeric_amounts_to_integer(): void
    {
        $transaction = Transaction::factory()->create(['amount_rupiah' => 50000]);
        $period = PaymentPeriod::factory()->create(['amount_rupiah' => 50000]);

        $this->assertIsInt($transaction->amount_rupiah);
        $this->assertIsInt($period->amount_rupiah);
    }
}
