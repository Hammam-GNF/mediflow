<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class MedicalRecordReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $filters = $this->validateFilters($request);
        $medicalRecords = $this->medicalRecordQuery($filters)->get();

        return view('admin.reports.medical-records.index', [
            'medicalRecords' => $medicalRecords,
            'doctors' => Doctor::with('user')
                ->orderBy('doctor_code')
                ->get(),
            'patients' => Patient::orderBy('name')->get(),
            'totalMedicalRecords' => $medicalRecords->count(),
        ]);
    }

    public function pdf(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $filters = $this->validateFilters($request);
        $medicalRecords = $this->medicalRecordQuery($filters)->get();

        $pdf = Pdf::loadView('admin.reports.medical-records.pdf', [
            'medicalRecords' => $medicalRecords,
            'totalMedicalRecords' => $medicalRecords->count(),
        ]);

        return $pdf->stream('medical-record-report.pdf');
    }

    public function downloadPdf(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $filters = $this->validateFilters($request);
        $medicalRecords = $this->medicalRecordQuery($filters)->get();

        $pdf = Pdf::loadView('admin.reports.medical-records.pdf', [
            'medicalRecords' => $medicalRecords,
            'totalMedicalRecords' => $medicalRecords->count(),
        ]);

        return $pdf->download('medical-record-report.pdf');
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
            'patient_id' => [
                'nullable',
                'integer',
                'exists:patients,id',
            ],
        ]);
    }

    private function medicalRecordQuery(array $filters)
    {
        return MedicalRecord::query()
            ->with([
                'registration.patient',
                'registration.doctor.user',
            ])
            ->when(
                $filters['start_date'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'examined_at',
                    '>=',
                    $date
                )
            )
            ->when(
                $filters['end_date'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'examined_at',
                    '<=',
                    $date
                )
            )
            ->when(
                $filters['doctor_id'] ?? null,
                fn ($query, $doctorId) => $query->whereHas(
                    'registration',
                    fn ($registration) => $registration->where(
                        'doctor_id',
                        $doctorId
                    )
                )
            )
            ->when(
                $filters['patient_id'] ?? null,
                fn ($query, $patientId) => $query->whereHas(
                    'registration',
                    fn ($registration) => $registration->where(
                        'patient_id',
                        $patientId
                    )
                )
            )
            ->latest('examined_at');
    }
}
