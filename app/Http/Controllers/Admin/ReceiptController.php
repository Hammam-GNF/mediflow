<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptController extends Controller
{
    public function show(Payment $payment)
    {
        $this->authorize('viewReceipt', $payment);

        abort_unless(
            $payment->status === 'paid' || $payment->isRefunded(),
            404
        );

        $payment->load([
            'invoice.registration.patient',
            'invoice.registration.doctor.user',
            'invoice.items',
            'cashier',
            'confirmer',
            'cashierShift',
            'refunder',
        ]);

        $invoice = $payment->invoice;

        return view(
            'admin.receipts.show',
            compact('payment', 'invoice')
        );
    }

    public function pdf(Payment $payment)
    {
        $pdf = $this->makeReceiptPdf($payment);

        return $pdf->stream(
            $payment->payment_number . '.pdf'
        );
    }

    public function downloadPdf(Payment $payment)
    {
        $pdf = $this->makeReceiptPdf($payment);

        return $pdf->download(
            $payment->payment_number . '.pdf'
        );
    }

    private function makeReceiptPdf(Payment $payment)
    {
        $this->authorize('viewReceipt', $payment);

        abort_unless(
            $payment->status === 'paid' || $payment->isRefunded(),
            404
        );

        $payment->load([
            'invoice.registration.patient',
            'invoice.registration.doctor.user',
            'invoice.items',
            'cashier',
            'confirmer',
            'cashierShift',
            'refunder',
        ]);

        $invoice = $payment->invoice;

        return Pdf::loadView(
            'admin.receipts.pdf',
            compact('payment', 'invoice')
        );
    }
}
