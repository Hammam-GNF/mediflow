<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class InvoiceService
{
    public function __construct(
        private readonly InvoiceCalculationService $calculationService,
    ) {}

    public function addItem(Invoice $invoice, array $data): InvoiceItem
    {
        return DB::transaction(function () use ($invoice, $data) {
            $lockedInvoice = $this->lockEditableInvoice($invoice->id);

            $item = $lockedInvoice->items()->create([
                'item_name' => $data['item_name'],
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
                'subtotal' => $this->calculateItemSubtotal(
                    $data['quantity'],
                    $data['unit_price'],
                ),
            ]);

            $this->calculationService->recalculateLocked($lockedInvoice);

            return $item->refresh();
        });
    }

    public function updateItem(
        Invoice $invoice,
        int $itemId,
        array $data,
    ): InvoiceItem {
        return DB::transaction(function () use ($invoice, $itemId, $data) {
            $lockedInvoice = $this->lockEditableInvoice($invoice->id);

            $item = $lockedInvoice->items()
                ->lockForUpdate()
                ->findOrFail($itemId);

            $item->update([
                'item_name' => $data['item_name'],
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
                'subtotal' => $this->calculateItemSubtotal(
                    $data['quantity'],
                    $data['unit_price'],
                ),
            ]);

            $this->calculationService->recalculateLocked($lockedInvoice);

            return $item->refresh();
        });
    }

    public function removeItem(Invoice $invoice, int $itemId): void
    {
        DB::transaction(function () use ($invoice, $itemId) {
            $lockedInvoice = $this->lockEditableInvoice($invoice->id);

            $item = $lockedInvoice->items()
                ->lockForUpdate()
                ->findOrFail($itemId);

            $item->delete();

            $this->calculationService->recalculateLocked($lockedInvoice);
        });
    }

    public function updateDiscount(
        Invoice $invoice,
        string|int $amount,
    ): Invoice {
        return DB::transaction(function () use ($invoice, $amount) {
            $lockedInvoice = $this->lockEditableInvoice($invoice->id);

            $discount = $this->calculationService->toMinorUnits($amount);
            $subtotal = $this->calculationService->toMinorUnits(
                $lockedInvoice->subtotal_amount
            );

            if ($discount < 0 || $discount > $subtotal) {
                throw new InvalidArgumentException(
                    'Discount cannot be negative or exceed invoice subtotal.'
                );
            }

            $lockedInvoice->update([
                'discount_amount' =>
                    $this->calculationService->fromMinorUnits($discount),
            ]);

            return $this->calculationService->recalculateLocked(
                $lockedInvoice
            );
        });
    }

    public function updateTax(
        Invoice $invoice,
        string|int $amount,
    ): Invoice {
        return DB::transaction(function () use ($invoice, $amount) {
            $lockedInvoice = $this->lockEditableInvoice($invoice->id);

            $tax = $this->calculationService->toMinorUnits($amount);

            if ($tax < 0) {
                throw new InvalidArgumentException(
                    'Tax cannot be negative.'
                );
            }

            $lockedInvoice->update([
                'tax_amount' =>
                    $this->calculationService->fromMinorUnits($tax),
            ]);

            return $this->calculationService->recalculateLocked(
                $lockedInvoice
            );
        });
    }

    public function cancel(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $lockedInvoice = $this->lockEditableInvoice($invoice->id);

            $lockedInvoice->update([
                'status' => 'cancelled',
            ]);

            return $lockedInvoice->refresh();
        });
    }

    private function lockEditableInvoice(int $invoiceId): Invoice
    {
        $invoice = Invoice::query()
            ->lockForUpdate()
            ->findOrFail($invoiceId);

        if (! $invoice->isEditable()) {
            throw new RuntimeException(
                'Invoice cannot be modified because it is not editable.'
            );
        }

        return $invoice;
    }

    private function calculateItemSubtotal(
        string|int $quantity,
        string|int $unitPrice,
    ): string {
        $quantity = trim((string) $quantity);

        if (! preg_match('/^\d+(?:\.\d{1,3})?$/', $quantity)) {
            throw new InvalidArgumentException(
                'Invalid item quantity.'
            );
        }

        [$whole, $fraction] = array_pad(
            explode('.', $quantity, 2),
            2,
            '0'
        );

        $quantityMilli = ((int) $whole * 1000)
            + (int) str_pad($fraction, 3, '0');

        if ($quantityMilli <= 0) {
            throw new InvalidArgumentException(
                'Item quantity must be greater than zero.'
            );
        }

        $priceMinor = $this->calculationService->toMinorUnits(
            $unitPrice
        );

        if ($priceMinor < 0) {
            throw new InvalidArgumentException(
                'Item unit price cannot be negative.'
            );
        }

        if (
            $priceMinor !== 0
            && $quantityMilli > intdiv(PHP_INT_MAX, $priceMinor)
        ) {
            throw new InvalidArgumentException(
                'Item subtotal exceeds the supported calculation range.'
            );
        }

        $product = $quantityMilli * $priceMinor;

        $subtotalMinor = intdiv($product, 1000);

        if (($product % 1000) >= 500) {
            $subtotalMinor++;
        }

        return $this->calculationService->fromMinorUnits(
            $subtotalMinor
        );
    }
}
