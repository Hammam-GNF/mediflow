<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FinancialReportExport;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class FinancialReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReport($request);

        return view(
            'admin.reports.financial.index',
            $data
        );
    }

    public function pdf(Request $request)
    {
        $data = $this->buildReport($request);

        $pdf = Pdf::loadView(
            'admin.reports.financial.pdf',
            $data
        );

        return $pdf->stream('financial-report.pdf');
    }

    public function downloadPdf(Request $request)
    {
        $data = $this->buildReport($request);

        $pdf = Pdf::loadView(
            'admin.reports.financial.pdf',
            $data
        );

        return $pdf->download('financial-report.pdf');
    }

    public function preview(Request $request)
    {
        $data = $this->buildReport($request);

        $export = new FinancialReportExport($data['events']);

        return view('admin.reports.exports.excel-preview', [
            'title' => 'Financial Report',
            'filename' => 'financial-report.xlsx',
            'backUrl' => route(
                'admin.reports.financial',
                $request->query()
            ),
            'downloadUrl' => route(
                'admin.reports.financial.export',
                $request->query()
            ),
            'headings' => $export->headings(),
            'rows' => $export->collection(),
            'summary' => [
                'Gross Receipts' => $data['grossReceipts'],
                'Total Refunds' => $data['totalRefunds'],
                'Net Revenue' => $data['netRevenue'],
                'Successful Transactions' => $data['totalTransactions'],
                'Refund Transactions' => $data['totalRefundTransactions'],
            ],
        ]);
    }

    public function export(Request $request)
    {
        $data = $this->buildReport($request);

        return Excel::download(
            new FinancialReportExport($data['events']),
            'financial-report.xlsx'
        );
    }

    private function buildReport(Request $request): array
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        $relations = [
            'invoice.registration.patient',
            'cashierShift',
            'cashier',
            'refunder',
        ];

        // Successful payments.
        $payments = Payment::query()
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            })
            ->with($relations)
            ->whereHas('cashierShift', function ($query) {
                $query->where('status', 'closed');
            })
            ->when(
                $filters['start_date'] ?? null,
                fn ($query, $date) =>
                    $query->whereDate('paid_at', '>=', $date)
            )
            ->when(
                $filters['end_date'] ?? null,
                fn ($query, $date) =>
                    $query->whereDate('paid_at', '<=', $date)
            )
            ->latest('paid_at')
            ->get();

        // Refunded payments.
        $refunds = Payment::query()
            ->whereNotNull('refunded_at')
            ->with($relations)
            ->whereHas('cashierShift', function ($query) {
                $query->where('status', 'closed');
            })
            ->when(
                $filters['start_date'] ?? null,
                fn ($query, $date) =>
                    $query->whereDate('refunded_at', '>=', $date)
            )
            ->when(
                $filters['end_date'] ?? null,
                fn ($query, $date) =>
                    $query->whereDate('refunded_at', '<=', $date)
            )
            ->latest('refunded_at')
            ->get();

        $grossReceipts = $payments->sum(
            fn (Payment $payment) => (float) $payment->amount
        );

        $totalRefunds = $refunds->sum(
            fn (Payment $payment) =>
                (float) ($payment->refunded_amount ?? $payment->amount)
        );

        $events = collect()
            ->merge($payments->map(fn (Payment $payment) => [
                'payment' => $payment,
                'type' => 'payment',
                'event_at' => $payment->paid_at,
                'amount' => (float) $payment->amount,
            ]))
            ->merge($refunds->map(fn (Payment $payment) => [
                'payment' => $payment,
                'type' => 'refund',
                'event_at' => $payment->refunded_at,
                'amount' => (float) (
                    $payment->refunded_amount ?? $payment->amount
                ),
            ]))
            ->sortByDesc('event_at')
            ->values();

        return [
            'events' => $events,
            'grossReceipts' => $grossReceipts,
            'totalRefunds' => $totalRefunds,
            'netRevenue' => $grossReceipts - $totalRefunds,
            'totalTransactions' => $payments->count(),
            'totalRefundTransactions' => $refunds->count(),
            'startDate' => $filters['start_date'] ?? null,
            'endDate' => $filters['end_date'] ?? null,
        ];
    }
}
