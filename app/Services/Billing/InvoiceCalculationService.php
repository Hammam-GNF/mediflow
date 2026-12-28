<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use InvalidArgumentException;

class InvoiceCalculationService
{
    /**
     * Recalculate invoice totals.
     *
     * The caller must already hold a transaction and invoice lock.
     */
    public function recalculateLocked(Invoice $invoice): Invoice
    {
        $subtotal = 0;

        foreach ($invoice->items()->get(['subtotal']) as $item) {
            $subtotal += $this->toMinorUnits($item->subtotal);
        }

        $discount = $this->toMinorUnits($invoice->discount_amount);
        $tax = $this->toMinorUnits($invoice->tax_amount);

        if ($discount > $subtotal) {
            throw new InvalidArgumentException(
                'Invoice discount cannot exceed subtotal.'
            );
        }

        $total = $subtotal - $discount + $tax;

        $invoice->update([
            'subtotal_amount' => $this->fromMinorUnits($subtotal),
            'total_amount' => $this->fromMinorUnits($total),
        ]);

        return $invoice->refresh();
    }

    public function toMinorUnits(string|int $amount): int
    {
        $value = trim((string) $amount);

        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException(
                'Invalid monetary amount.'
            );
        }

        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');

        [$whole, $fraction] = array_pad(
            explode('.', $value, 2),
            2,
            '0'
        );

        $minorUnits = ((int) $whole * 100)
            + (int) str_pad($fraction, 2, '0');

        return $negative ? -$minorUnits : $minorUnits;
    }

    public function fromMinorUnits(int $amount): string
    {
        $negative = $amount < 0;
        $amount = abs($amount);

        return ($negative ? '-' : '')
            . intdiv($amount, 100)
            . '.'
            . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
