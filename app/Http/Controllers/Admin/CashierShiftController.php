<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\User;
use App\Services\Billing\CashierShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashierShiftController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', CashierShift::class);

        /** @var User $user */
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');

        $query = CashierShift::query()
            ->with('cashier');

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        }

        $shifts = (clone $query)
            ->latest()
            ->paginate(15);

        $currentShift = CashierShift::query()
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->latest()
            ->first();

        $totalShifts = (clone $query)->count();

        $openShifts = (clone $query)
            ->where('status', 'open')
            ->count();

        $closedShifts = (clone $query)
            ->where('status', 'closed')
            ->count();

        $revenueQuery = DB::table('payments')
            ->join(
                'cashier_shifts',
                'cashier_shifts.id',
                '=',
                'payments.cashier_shift_id'
            )
            ->where(function ($paymentQuery) {
                $paymentQuery
                    ->where('payments.status', 'paid')
                    ->orWhereNotNull('payments.refunded_at');
            });

        if (! $isAdmin) {
            $revenueQuery->where(
                'cashier_shifts.user_id',
                $user->id
            );
        }

        $totalRevenue = $revenueQuery
            ->selectRaw(
                'COALESCE(SUM(payments.amount - COALESCE(payments.refunded_amount, 0)), 0) AS total'
            )
            ->value('total');

        return view('admin.cashier-shifts.index', [
            'currentShift' => $currentShift,
            'shifts' => $shifts,
            'totalShifts' => $totalShifts,
            'openShifts' => $openShifts,
            'closedShifts' => $closedShifts,
            'totalRevenue' => $totalRevenue,
        ]);
    }

    public function close(
        Request $request,
        CashierShift $cashierShift,
        CashierShiftService $cashierShiftService
    ) {
        /** @var User $user */
        $user = Auth::user();

        $this->authorize('close', $cashierShift);

        $validated = $request->validate([
            'closing_balance' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $shift = $cashierShiftService->close(
                $cashierShift,
                $validated
            );
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors([
                    'shift' => $exception->getMessage(),
                ])
                ->withInput();
        }

        activity()
            ->causedBy($user)
            ->performedOn($shift)
            ->event('cashier_shift_closed')
            ->log('Cashier shift closed');

        return back()->with(
            'success',
            'Cashier shift closed successfully.'
        );
    }

    public function open(
        Request $request,
        CashierShiftService $cashierShiftService
    ) {
        $this->authorize('open', CashierShift::class);

        $validated = $request->validate([
            'opening_balance' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $shift = $cashierShiftService->open(
            $user,
            $validated
        );

        if (! $shift) {
            return back()->withErrors([
                'shift' => 'You already have an open cashier shift.',
            ]);
        }

        activity()
            ->causedBy($user)
            ->performedOn($shift)
            ->event('cashier_shift_opened')
            ->log('Cashier shift opened');

        return back()->with(
            'success',
            'Cashier shift opened successfully.'
        );
    }

    public function show(CashierShift $cashierShift)
    {
        $this->authorize('view', $cashierShift);

        $cashierShift->load([
            'cashier',
            'payments.invoice.registration.patient',
            'payments.refunder',
            'payments.confirmer',
        ]);

        return view(
            'admin.cashier-shifts.show',
            compact('cashierShift')
        );
    }
}
