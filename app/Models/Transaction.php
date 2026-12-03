<?php

namespace App\Models;

use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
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
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_rupiah' => 'integer',
            'block_number' => 'integer',
        ];
    }

    /**
     * The member that owns the transaction.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * The payment period that owns the transaction.
     *
     * @return BelongsTo<PaymentPeriod, $this>
     */
    public function paymentPeriod(): BelongsTo
    {
        return $this->belongsTo(PaymentPeriod::class);
    }

    /**
     * The user who recorded the transaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * The fund usage associated with the transaction.
     *
     * @return HasOne<FundUsage, $this>
     */
    public function fundUsage(): HasOne
    {
        return $this->hasOne(FundUsage::class);
    }
}
