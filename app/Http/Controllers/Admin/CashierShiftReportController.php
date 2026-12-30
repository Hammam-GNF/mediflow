<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CashierShiftReportExport;
use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class CashierShiftReportController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $filters = $this->validateFilters($request);
        $shifts = $this->shiftQuery($filters)->get();

        return view('admin.reports.cashier-shifts.index', [
            'shifts' => $shifts,
            'cashiers' => $user->hasRole('admin')
                ? User::role('cashier')->orderBy('name')->get()
                : collect([$user]),
            'totalShifts' => $shifts->count(),
            'openShifts' => $shifts->where('status', 'open')->count(),
            'closedShifts' => $shifts->where('status', 'closed')->count(),
            'totalRevenue' => $shifts->sum('revenue'),
            'totalOpeningBalance' => $shifts->sum('opening_balance'),
            'totalExpectedClosing' => $shifts->sum('expected_closing_balance'),
            'totalClosingBalance' => $shifts
                ->where('status', 'closed')
                ->sum('closing_balance'),
            'totalDifference' => $shifts
                ->where('status', 'closed')
                ->sum('difference_amount'),
        ]);
    }

    public function pdf(Request $request)
    {
        $filters = $this->validateFilters($request);
        $shifts = $this->shiftQuery($filters)->get();

        $pdf = Pdf::loadView(
            'admin.reports.cashier-shifts.pdf',
            [
                'shifts' => $shifts,
                'totalRevenue' => $shifts->sum('revenue'),
                'totalDifference' => $shifts
                    ->where('status', 'closed')
                    ->sum('difference_amount'),
                'totalShifts' => $shifts->count(),
            ]
        );

        return $pdf->stream('cashier-shift-report.pdf');
    }

    public function downloadPdf(Request $request)
    {
        $filters = $this->validateFilters($request);
        $shifts = $this->shiftQuery($filters)->get();

        $pdf = Pdf::loadView(
            'admin.reports.cashier-shifts.pdf',
            [
                'shifts' => $shifts,
                'totalRevenue' => $shifts->sum('revenue'),
                'totalDifference' => $shifts
                    ->where('status', 'closed')
                    ->sum('difference_amount'),
                'totalShifts' => $shifts->count(),
            ]
        );

        return $pdf->download('cashier-shift-report.pdf');
    }

    public function preview(Request $request)
    {
        $filters = $this->validateFilters($request);
        $shifts = $this->shiftQuery($filters)->get();

        $export = new CashierShiftReportExport($shifts);

        return view('admin.reports.exports.excel-preview', [
            'title' => 'Cashier Shift Report',
            'filename' => 'cashier-shift-report.xlsx',
            'backUrl' => route(
                'admin.reports.cashier-shifts',
                $request->query()
            ),
            'downloadUrl' => route(
                'admin.reports.cashier-shifts.export',
                $request->query()
            ),
            'headings' => $export->headings(),
            'rows' => $export->collection(),
        ]);
    }

    public function export(Request $request)
    {
        $filters = $this->validateFilters($request);
        $shifts = $this->shiftQuery($filters)->get();

        return Excel::download(
            new CashierShiftReportExport($shifts),
            'cashier-shift-report.xlsx'
        );
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
            'cashier_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('id', function ($subquery) {
                        $subquery
                            ->select('model_has_roles.model_id')
                            ->from('model_has_roles')
                            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                            ->where('model_has_roles.model_type', User::class)
                            ->where('roles.name', 'cashier');
                    });
                }),
            ],
            'status' => [
                'nullable',
                Rule::in(['open', 'closed']),
            ],
        ]);
    }

    private function shiftQuery(array $filters)
    {
        /** @var User $user */
        $user = Auth::user();

        return CashierShift::query()
            ->with([
                'cashier',
                'payments',
            ])
            ->when(
                ! $user->hasRole('admin'),
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->when(
                $filters['start_date'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'opened_at',
                    '>=',
                    $date
                )
            )
            ->when(
                $filters['end_date'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'opened_at',
                    '<=',
                    $date
                )
            )
            ->when(
                $filters['cashier_id'] ?? null,
                fn ($query, $cashierId) => $query->where(
                    'user_id',
                    $cashierId
                )
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where(
                    'status',
                    $status
                )
            )
            ->latest('opened_at');
    }
}
