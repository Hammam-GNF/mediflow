<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'opened_at',
    'closed_at',
    'opening_balance',
    'closing_balance',
    'status',
    'notes',
    'difference_amount',
])]
class CashierShift extends Model
{
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_balance' => 'decimal:2',
            'closing_balance' => 'decimal:2',
            'difference_amount' => 'decimal:2',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Successful payments, including payments
     * that were subsequently refunded.
     */
    public function getTransactionCountAttribute(): int
    {
        return $this->payments()
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            })
            ->count();
    }

    /**
     * Net revenue across all payment methods.
     */
    public function getRevenueAttribute(): float
    {
        $result = $this->payments()
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            })
            ->selectRaw(
                'COALESCE(SUM(amount - COALESCE(refunded_amount, 0)), 0) AS total'
            )
            ->value('total');

        return (float) $result;
    }

    /**
     * Net physical cash collected by this shift.
     */
    public function getCashRevenueAttribute(): float
    {
        $result = $this->payments()
            ->where('payment_method', 'cash')
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            })
            ->selectRaw(
                'COALESCE(SUM(amount - COALESCE(refunded_amount, 0)), 0) AS total'
            )
            ->value('total');

        return (float) $result;
    }

    public function getNonCashRevenueAttribute(): float
    {
        $result = $this->payments()
            ->whereIn('payment_method', ['transfer', 'qris'])
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            })
            ->selectRaw(
                'COALESCE(SUM(amount - COALESCE(refunded_amount, 0)), 0) AS total'
            )
            ->value('total');

        return (float) $result;
    }

    public function getExpectedClosingBalanceAttribute(): float
    {
        return (float) $this->opening_balance
            + $this->cash_revenue;
    }

    public function getCashPaymentCountAttribute(): int
    {
        return $this->successfulPayments()
            ->where('payment_method', 'cash')
            ->count();
    }

    public function getTransferPaymentCountAttribute(): int
    {
        return $this->successfulPayments()
            ->where('payment_method', 'transfer')
            ->count();
    }

    public function getQrisPaymentCountAttribute(): int
    {
        return $this->successfulPayments()
            ->where('payment_method', 'qris')
            ->count();
    }

    private function successfulPayments()
    {
        return $this->payments()
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            });
    }
}
