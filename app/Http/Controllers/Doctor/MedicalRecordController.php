<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class MedicalRecordController extends Controller
{
    public function index(Request $request)
    {
        $doctor = Auth::user()->doctor;

        abort_unless(
            $doctor !== null && $doctor->is_active,
            403
        );

        $this->authorize('viewAny', MedicalRecord::class);

        if ($request->ajax()) {
            return DataTables::of(
                MedicalRecord::query()
                    ->with([
                        'registration.patient',
                    ])
                    ->whereHas(
                        'registration',
                        function ($query) use ($doctor) {
                            $query->where(
                                'doctor_id',
                                $doctor->id
                            );
                        }
                    )
            )
                ->addIndexColumn()

                ->addColumn(
                    'mrn',
                    fn ($record) => $record
                        ->registration
                        ->patient
                        ->medical_record_number
                )

                ->addColumn(
                    'patient_name',
                    fn ($record) => $record
                        ->registration
                        ->patient
                        ->name
                )

                ->filterColumn('mrn', function ($query, $keyword) {
                    $query->whereHas('registration.patient', function ($patientQuery) use ($keyword) {
                        $patientQuery->where(
                            'medical_record_number',
                            'like',
                            "%{$keyword}%"
                        );
                    });
                })

                ->filterColumn('patient_name', function ($query, $keyword) {
                    $query->whereHas('registration.patient', function ($patientQuery) use ($keyword) {
                        $patientQuery->where(
                            'name',
                            'like',
                            "%{$keyword}%"
                        );
                    });
                })

                ->filterColumn('diagnosis', function ($query, $keyword) {
                    $query->where(
                        'medical_records.diagnosis',
                        'like',
                        "%{$keyword}%"
                    );
                })

                ->addColumn(
                    'diagnosis',
                    fn ($record) => Str::limit(
                        $record->diagnosis,
                        50
                    )
                )

                ->editColumn(
                    'examined_at',
                    fn ($record) => $record->examined_at
                        ? $record->examined_at->format('d-m-Y H:i')
                        : '-'
                )

                ->addColumn(
                    'action',
                    function ($record) {
                        return view(
                            'doctor.medical-records.partials.actions',
                            compact('record')
                        )->render();
                    }
                )

                ->rawColumns(['action'])
                ->make(true);
        }

        return view(
            'doctor.medical-records.index'
        );
    }

    public function show(MedicalRecord $medicalRecord)
    {
        $this->authorize('view', $medicalRecord);

        $medicalRecord->load([
            'registration.patient',
            'registration.doctor',
            'icd10Codes',
            'prescription.items.medication',
        ]);

        return view(
            'doctor.medical-records.show',
            compact('medicalRecord')
        );
    }
}
