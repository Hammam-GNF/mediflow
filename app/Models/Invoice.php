<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'invoice_number',
    'registration_id',
    'total_amount',
    'status',
    'invoice_date',
    'notes',
    'subtotal_amount',
    'discount_amount',
    'tax_amount',
])]
class Invoice extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'invoice_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'subtotal_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * All payment attempts belonging to this invoice.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Latest payment attempt.
     *
     * Temporary compatibility for existing controllers and views.
     * New billing logic should use payments() or activePayment().
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /**
     * The payment currently blocking another payment attempt.
     */
    public function activePayment(): HasOne
    {
        return $this->hasOne(Payment::class)
            ->whereIn('status', ['pending', 'paid'])
            ->latestOfMany();
    }

    public function isEditable(): bool
    {
        if ($this->status !== 'unpaid') {
            return false;
        }

        return ! $this->payments()
            ->where(function ($query) {
                $query->whereIn('status', ['pending', 'paid'])
                    ->orWhereNotNull('refunded_at');
            })
            ->exists();
    }

    public function isPayable(): bool
    {
        if ($this->status !== 'unpaid') {
            return false;
        }

        return ! $this->payments()
            ->whereIn('status', ['pending', 'paid'])
            ->exists();
    }
}
