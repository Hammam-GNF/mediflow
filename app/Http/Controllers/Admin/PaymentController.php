<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\PaymentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PaymentController extends Controller
{
    public function create(Invoice $invoice)
    {
        abort_unless($invoice->isPayable(), 403);

        /** @var User $user */
        $user = Auth::user();

        $currentShift = $user
            ->cashierShifts()
            ->where('status', 'open')
            ->latest()
            ->first();

        return view(
            'admin.payments.create',
            compact('invoice', 'currentShift')
        );
    }

    public function store(
        StorePaymentRequest $request,
        Invoice $invoice,
        PaymentService $paymentService,
    ) {
        $paymentProof = null;

        if ($request->hasFile('payment_proof')) {
            $paymentProof = $request
                ->file('payment_proof')
                ->store('payment-proofs', 'public');
        }

        try {
            $paymentService->create(
                $invoice,
                Auth::user(),
                $request->validated(),
                $paymentProof,
            );
        } catch (InvalidArgumentException|RuntimeException $exception) {
            if ($paymentProof) {
                Storage::disk('public')->delete($paymentProof);
            }

            return back()
                ->withErrors(['payment' => $exception->getMessage()])
                ->withInput();
        } catch (Throwable $exception) {
            if ($paymentProof) {
                Storage::disk('public')->delete($paymentProof);
            }

            throw $exception;
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($invoice)
            ->event('payment_created')
            ->log('Payment created');

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with(
                'success',
                $request->payment_method === 'cash'
                    ? 'Payment completed successfully.'
                    : 'Payment submitted and waiting for confirmation.'
            );
    }

    public function approve(
        Payment $payment,
        PaymentService $paymentService,
    ) {
        try {
            $paymentService->approve(
                $payment,
                Auth::user(),
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'payment' => $exception->getMessage(),
            ]);
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($payment)
            ->event('payment_approved')
            ->log('Payment approved');

        return redirect()
            ->route('admin.invoices.show', $payment->invoice_id)
            ->with('success', 'Payment approved successfully.');
    }

    public function reject(
        Payment $payment,
        PaymentService $paymentService,
    ) {
        try {
            $paymentService->reject(
                $payment,
                Auth::user(),
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'payment' => $exception->getMessage(),
            ]);
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($payment)
            ->event('payment_rejected')
            ->log('Payment rejected');

        return redirect()
            ->route('admin.invoices.show', $payment->invoice_id)
            ->with('success', 'Payment rejected.');
    }

    public function refund(
        Payment $payment,
        PaymentService $paymentService,
    ) {
        try {
            $paymentService->refund(
                $payment,
                Auth::user(),
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'payment' => $exception->getMessage(),
            ]);
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($payment)
            ->event('payment_refunded')
            ->log('Payment refunded');

        return redirect()
            ->route('admin.invoices.show', $payment->invoice_id)
            ->with('success', 'Payment refunded successfully.');
    }
}
