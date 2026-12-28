<?php

namespace App\Services\Billing;

use App\Models\CashierShift;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly InvoiceCalculationService $calculationService,
    ) {}

    public function create(
        Invoice $invoice,
        User $cashier,
        array $data,
        ?string $paymentProof = null,
    ): Payment {
        return DB::transaction(function () use (
            $invoice,
            $cashier,
            $data,
            $paymentProof,
        ) {
            $lockedInvoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (! $lockedInvoice->isPayable()) {
                throw new RuntimeException(
                    'Invoice is not available for payment.'
                );
            }

            $amount = $this->calculationService->toMinorUnits(
                $data['amount']
            );

            $total = $this->calculationService->toMinorUnits(
                $lockedInvoice->total_amount
            );

            if ($amount <= 0 || $amount !== $total) {
                throw new InvalidArgumentException(
                    'Payment amount must match invoice total.'
                );
            }

            $shift = $cashier->cashierShifts()
                ->where('status', 'open')
                ->lockForUpdate()
                ->latest()
                ->first();

            if (! $shift) {
                throw new RuntimeException(
                    'Please open a cashier shift before recording payment.'
                );
            }

            $isCash = $data['payment_method'] === 'cash';
            $now = now();

            $payment = $lockedInvoice->payments()->create([
                'payment_number' => 'PAY-'.Str::ulid(),

                'payment_method' => $data['payment_method'],
                'amount' => $data['amount'],

                'status' => $isCash ? 'paid' : 'pending',

                'paid_at' => $isCash ? $now : null,

                'paid_by' => $cashier->id,

                'confirmed_by' => $isCash
                    ? $cashier->id
                    : null,

                'confirmed_at' => $isCash ? $now : null,

                'payment_reference' => $data['payment_reference'] ?? null,
                'payment_proof' => $paymentProof,
                'notes' => $data['notes'] ?? null,

                'cashier_shift_id' => $shift->id,
            ]);

            if ($isCash) {
                $lockedInvoice->update([
                    'status' => 'paid',
                ]);
            }

            return $payment;
        });
    }

    public function approve(Payment $payment, User $confirmer): Payment
    {
        return DB::transaction(function () use ($payment, $confirmer) {
            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($payment->invoice_id);

            $lockedPayment = $invoice->payments()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'pending') {
                throw new RuntimeException(
                    'Only pending payments can be approved.'
                );
            }

            if ($invoice->status !== 'unpaid') {
                throw new RuntimeException(
                    'Invoice is not available for payment confirmation.'
                );
            }

            $shift = CashierShift::query()
                ->whereKey($lockedPayment->cashier_shift_id)
                ->lockForUpdate()
                ->first();

            if (! $shift || $shift->status !== 'open') {
                throw new RuntimeException(
                    'The cashier shift associated with this payment is no longer open.'
                );
            }

            $now = now();

            $lockedPayment->update([
                'status' => 'paid',
                'paid_at' => $now,
                'confirmed_by' => $confirmer->id,
                'confirmed_at' => $now,
            ]);

            $invoice->update([
                'status' => 'paid',
            ]);

            return $lockedPayment->refresh();
        });
    }

    public function reject(Payment $payment, User $confirmer): Payment
    {
        return DB::transaction(function () use ($payment, $confirmer) {
            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($payment->invoice_id);

            $lockedPayment = $invoice->payments()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'pending') {
                throw new RuntimeException(
                    'Only pending payments can be rejected.'
                );
            }

            $lockedPayment->update([
                'status' => 'failed',
                'confirmed_by' => $confirmer->id,
                'confirmed_at' => now(),
            ]);

            $invoice->update([
                'status' => 'unpaid',
            ]);

            return $lockedPayment->refresh();
        });
    }

    public function refund(Payment $payment, User $refunder): Payment
    {
        return DB::transaction(function () use ($payment, $refunder) {
            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($payment->invoice_id);

            $lockedPayment = $invoice->payments()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'paid') {
                throw new RuntimeException(
                    'Only paid payments can be refunded.'
                );
            }

            $lockedPayment->update([
                'status' => 'cancelled',
                'refunded_at' => now(),
                'refunded_by' => $refunder->id,
                'refunded_amount' => $lockedPayment->amount,
                'refund_reason' => 'Full payment refund',
            ]);

            $invoice->update([
                'status' => 'unpaid',
            ]);

            return $lockedPayment->refresh();
        });
    }
}
