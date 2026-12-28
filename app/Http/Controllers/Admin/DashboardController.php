<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Queue;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $isAdmin = $user->hasRole('admin');

        $currentShifts = CashierShift::query()
            ->with('cashier')
            ->where('status', 'open')
            ->when(
                ! $isAdmin,
                fn (Builder $query) => $query->where('user_id', $user->id)
            )
            ->latest('opened_at')
            ->get();

        $todayRevenue = $this->netRevenue(
            today()->startOfDay(),
            today()->endOfDay()
        );

        $monthlyRevenue = $this->netRevenue(
            now()->startOfMonth(),
            now()->endOfMonth()
        );

        $adminData = $isAdmin
            ? $this->adminDashboardData()
            : [
                'totalMedicalRecords' => null,
                'satusehatSuccess' => null,
                'satusehatFailed' => null,
                'satusehatPending' => null,
                'satusehatTotal' => null,
                'failedSatusehatRegistrations' => collect(),
                'satusehatSuccessRate' => null,
            ];

        return view('admin.dashboard', array_merge([
            'isAdmin' => $isAdmin,
            'currentShifts' => $currentShifts,
            'totalPatients' => Patient::count(),
            'totalDoctors' => Doctor::count(),
            'todayRegistrations' => Registration::whereDate(
                'created_at',
                today()
            )->count(),
            'todayQueue' => Queue::whereDate(
                'queue_date',
                today()
            )->count(),
            'todayRevenue' => $todayRevenue,
            'monthlyRevenue' => $monthlyRevenue,
            'recentRegistrations' => Registration::with([
                'patient',
                'doctor.user',
            ])->latest()->take(5)->get(),
            'recentPayments' => Payment::with([
                'invoice.registration.patient',
            ])
                ->where(function (Builder $query) {
                    $query->where('status', 'paid')
                        ->orWhereNotNull('refunded_at');
                })
                ->latest('paid_at')
                ->take(5)
                ->get(),
        ], $adminData));
    }

    private function netRevenue($startDate, $endDate): float
    {
        $payments = Payment::query()
            ->where(function (Builder $query) {
                $query->where('status', 'paid')
                    ->orWhereNotNull('refunded_at');
            });

        $grossReceipts = (clone $payments)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('amount');

        $refunds = (clone $payments)
            ->whereNotNull('refunded_at')
            ->whereBetween('refunded_at', [$startDate, $endDate])
            ->sum(DB::raw('COALESCE(refunded_amount, amount)'));

        return (float) $grossReceipts - (float) $refunds;
    }

    private function adminDashboardData(): array
    {
        $totalRegistrations = Registration::count();

        $success = Registration::where(
            'satusehat_sync_status',
            'success'
        )->count();

        return [
            'totalMedicalRecords' => MedicalRecord::count(),
            'satusehatSuccess' => $success,
            'satusehatFailed' => Registration::where(
                'satusehat_sync_status',
                'failed'
            )->count(),
            'satusehatPending' => Registration::where(
                'satusehat_sync_status',
                'pending'
            )->orWhereNull('satusehat_sync_status')->count(),
            'satusehatTotal' => $totalRegistrations,
            'failedSatusehatRegistrations' => Registration::with('patient')
                ->where('satusehat_sync_status', 'failed')
                ->latest()
                ->take(10)
                ->get(),
            'satusehatSuccessRate' => $totalRegistrations > 0
                ? round(($success / $totalRegistrations) * 100, 1)
                : 0,
        ];
    }
}
