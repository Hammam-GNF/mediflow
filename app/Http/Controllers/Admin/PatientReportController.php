<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PatientReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validateFilters($request);
        $patients = $this->patientQuery($filters)->get();

        return view('admin.reports.patients.index', [
            'patients' => $patients,
            'totalPatients' => $patients->count(),
            'activePatients' => $patients->where('is_active', true)->count(),
            'inactivePatients' => $patients->where('is_active', false)->count(),
        ]);
    }

    public function pdf(Request $request)
    {
        $filters = $this->validateFilters($request);
        $patients = $this->patientQuery($filters)->get();

        $pdf = Pdf::loadView('admin.reports.patients.pdf', [
            'patients' => $patients,
            'totalPatients' => $patients->count(),
        ]);

        return $pdf->stream('patient-report.pdf');
    }

    public function downloadPdf(Request $request)
    {
        $filters = $this->validateFilters($request);
        $patients = $this->patientQuery($filters)->get();

        $pdf = Pdf::loadView('admin.reports.patients.pdf', [
            'patients' => $patients,
            'totalPatients' => $patients->count(),
        ]);

        return $pdf->download('patient-report.pdf');
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'gender' => ['nullable', 'in:male,female'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function patientQuery(array $filters)
    {
        return Patient::query()
            ->when(
                $filters['gender'] ?? null,
                fn ($query, $gender) => $query->where('gender', $gender)
            )
            ->when(
                array_key_exists('is_active', $filters),
                fn ($query) => $query->where(
                    'is_active',
                    $filters['is_active']
                )
            )
            ->latest();
    }
}
