<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateInvoiceDiscountRequest;
use App\Http\Requests\UpdateInvoiceTaxRequest;
use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);

        if ($request->ajax()) {
            return DataTables::eloquent(
                Invoice::query()->with([
                    'registration.patient',
                    'payment',
                ])
            )
                ->addIndexColumn()

                ->addColumn('patient_name', function ($invoice) {
                    return $invoice->registration?->patient?->name ?? '-';
                })
                ->filterColumn('patient_name', function ($query, $keyword) {
                    $query->whereHas('registration.patient', function ($patientQuery) use ($keyword) {
                        $patientQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->editColumn('total_amount', function ($invoice) {
                    return 'Rp '.number_format(
                        $invoice->total_amount,
                        0,
                        ',',
                        '.'
                    );
                })
                ->filterColumn('total_amount', function ($query, $keyword) {
                    $amount = preg_replace('/\D/', '', $keyword);

                    if ($amount !== '') {
                        $query->whereRaw(
                            'CAST(total_amount AS CHAR) LIKE ?',
                            ["%{$amount}%"]
                        );
                    }
                })

                ->editColumn('status', function ($invoice) {
                    return view(
                        'admin.invoices.partials.status-badge',
                        compact('invoice')
                    )->render();
                })

                ->addColumn('payment_status', function ($invoice) {
                    return view(
                        'admin.invoices.partials.payment-status-badge',
                        compact('invoice')
                    )->render();
                })
                ->filterColumn('payment_status', function ($query, $keyword) {
                    $query->whereHas('payment', function ($paymentQuery) use ($keyword) {
                        $paymentQuery->where(
                            'status',
                            'like',
                            "%{$keyword}%"
                        );
                    });
                })

                ->addColumn('action', function ($invoice) {
                    return view(
                        'admin.invoices.partials.actions',
                        compact('invoice')
                    )->render();
                })

                ->rawColumns([
                    'status',
                    'payment_status',
                    'action',
                ])
                ->make(true);
        }

        return view('admin.invoices.index');
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'registration.patient',
            'registration.doctor.user',
            'items',
        ]);

        $invoice->setRelation(
            'payments',
            $invoice->payments()
                ->with([
                    'cashier',
                    'confirmer',
                    'refunder',
                    'cashierShift',
                ])
                ->latest()
                ->get()
        );

        return view(
            'admin.invoices.show',
            compact('invoice')
        );
    }

    public function cancel(
        Invoice $invoice,
        InvoiceService $invoiceService,
    ) {
        $this->authorize('update', $invoice);

        abort_unless($invoice->isEditable(), 403);

        $invoiceService->cancel($invoice);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($invoice)
            ->event('cancelled')
            ->log('Invoice cancelled');

        return back()->with(
            'success',
            'Invoice cancelled successfully.'
        );
    }

    public function updateDiscount(
        UpdateInvoiceDiscountRequest $request,
        Invoice $invoice,
        InvoiceService $invoiceService,
    ) {
        $this->authorize('update', $invoice);

        abort_unless($invoice->isEditable(), 403);

        $invoiceService->updateDiscount(
            $invoice,
            $request->validated('discount_amount'),
        );

        activity()
            ->causedBy(Auth::user())
            ->performedOn($invoice)
            ->event('discount_updated')
            ->log('Invoice discount updated');

        return back()->with(
            'success',
            'Discount updated successfully.'
        );
    }

    public function updateTax(
        UpdateInvoiceTaxRequest $request,
        Invoice $invoice,
        InvoiceService $invoiceService,
    ) {
        $this->authorize('update', $invoice);

        abort_unless($invoice->isEditable(), 403);

        $invoiceService->updateTax(
            $invoice,
            $request->validated('tax_amount'),
        );

        activity()
            ->causedBy(Auth::user())
            ->performedOn($invoice)
            ->event('tax_updated')
            ->log('Invoice tax updated');

        return back()->with(
            'success',
            'Tax updated successfully.'
        );
    }
}
