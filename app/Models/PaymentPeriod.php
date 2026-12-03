<?php

namespace App\Models;

use Database\Factories\PaymentPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'amount_rupiah',
    'start_date',
    'end_date',
    'status',
])]
class PaymentPeriod extends Model
{
    /** @use HasFactory<PaymentPeriodFactory> */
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
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * The transactions belonging to the payment period.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Determine whether the period may accept new payments.
     */
    public function canAcceptPayments(): bool
    {
        return $this->status === 'active';
    }
}
