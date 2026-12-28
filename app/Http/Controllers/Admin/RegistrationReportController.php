<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RegistrationReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validateFilters($request);

        $registrations = $this->registrationQuery($filters)->get();

        return view(
            'admin.reports.registrations.index',
            [
                'registrations' => $registrations,
                'doctors' => Doctor::with('user')->whereHas('user')->get(),
                'polyclinics' => Polyclinic::all(),
                'totalRegistrations' => $registrations->count(),
            ]
        );
    }

    public function pdf(Request $request)
    {
        $filters = $this->validateFilters($request);

        $registrations = $this->registrationQuery($filters)->get();

        $pdf = Pdf::loadView(
            'admin.reports.registrations.pdf',
            [
                'registrations' => $registrations,
                'totalRegistrations' => $registrations->count(),
            ]
        );

        return $pdf->download('registration-report.pdf');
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
            'doctor_id' => [
                'nullable',
                'integer',
                'exists:doctors,id',
            ],
            'polyclinic_id' => [
                'nullable',
                'integer',
                'exists:polyclinics,id',
            ],
        ]);
    }

    private function registrationQuery(array $filters)
    {
        return Registration::query()
            ->with([
                'patient',
                'doctor.user',
                'polyclinic',
            ])
            ->whereHas('patient')
            ->whereHas('doctor.user')
            ->whereHas('polyclinic')
            ->when(
                $filters['start_date'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'registration_date',
                    '>=',
                    $date
                )
            )
            ->when(
                $filters['end_date'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'registration_date',
                    '<=',
                    $date
                )
            )
            ->when(
                $filters['doctor_id'] ?? null,
                fn ($query, $doctorId) => $query->where(
                    'doctor_id',
                    $doctorId
                )
            )
            ->when(
                $filters['polyclinic_id'] ?? null,
                fn ($query, $polyclinicId) => $query->where(
                    'polyclinic_id',
                    $polyclinicId
                )
            )
            ->latest();
    }
}
