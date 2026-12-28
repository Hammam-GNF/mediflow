<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payment_number',
    'invoice_id',
    'payment_method',
    'amount',
    'paid_at',
    'notes',
    'status',
    'payment_reference',
    'payment_proof',
    'paid_by',
    'confirmed_by',
    'confirmed_at',
    'refunded_at',
    'refunded_by',
    'refunded_amount',
    'refund_reason',
    'cashier_shift_id',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'refunded_at' => 'datetime',
            'refunded_amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function refunder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function cashierShift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'paid');
    }

    public function isRefunded(): bool
    {
        return $this->refunded_at !== null;
    }

    public function isActive(): bool
    {
        return ! $this->isRefunded()
            && in_array($this->status, ['pending', 'paid'], true);
    }
}
