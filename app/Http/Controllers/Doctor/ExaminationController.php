<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\StoreMedicalRecordRequest;
use App\Models\Icd10Code;
use App\Models\Medication;
use App\Models\Queue;
use App\Services\Doctor\ExaminationService;
use App\Services\Queue\QueueWorkflowService;
use App\Services\Satusehat\SatusehatSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class ExaminationController extends Controller
{
    public function __construct(
        private SatusehatSyncService $satusehatSyncService,
        private QueueWorkflowService $queueWorkflowService,
        private ExaminationService $examinationService,
    ) {
    }

    private function ensureDoctorOwnsQueue(Queue $queue): void
    {
        $doctor = Auth::user()?->doctor;

        if (
            $doctor === null
            || ! $doctor->is_active
            || $queue->registration->doctor_id !== $doctor->id
        ) {
            abort(403);
        }
    }

    public function index(Request $request)
    {
        $doctor = Auth::user()->doctor;

        abort_unless(
            $doctor !== null && $doctor->is_active,
            403
        );

        if ($request->ajax()) {
            return DataTables::eloquent(
                Queue::query()
                    ->with([
                        'registration.patient',
                    ])
                    ->whereIn('status', [
                        'called',
                        'in_progress',
                    ])
                    ->whereHas('registration', function ($query) use ($doctor) {
                        $query->where('doctor_id', $doctor->id);
                    })
            )
                ->addIndexColumn()

                ->addColumn(
                    'queue_number',
                    fn ($queue) => $queue->queue_number
                )

                ->addColumn(
                    'patient_name',
                    fn ($queue) => $queue->registration?->patient?->name ?? '-'
                )

                ->filterColumn('patient_name', function ($query, $keyword) {
                    $query->whereHas('registration.patient', function ($patientQuery) use ($keyword) {
                        $patientQuery->where(
                            'name',
                            'like',
                            "%{$keyword}%"
                        );
                    });
                })

                ->editColumn(
                    'status',
                    fn ($queue) => $queue->status
                )

                ->addColumn('action', function ($queue) {
                    return view(
                        'doctor.examinations.partials.actions',
                        compact('queue')
                    )->render();
                })

                ->rawColumns(['action'])
                ->make(true);
        }

        return view('doctor.examinations.index');
    }

    public function create(Queue $queue)
    {
        $this->ensureDoctorOwnsQueue($queue);

        $queue->load([
            'registration.patient',
        ]);

        if (
            $queue->status !== 'in_progress'
            || $queue->registration->status !== 'registered'
        ) {
            abort(403, 'Pemeriksaan hanya dapat dibuka untuk antrean aktif.');
        }

        $patient = $queue->registration->patient;
        $doctor = Auth::user()->doctor;

        $medicalHistory = $patient->medicalRecords()
            ->whereHas('registration', function ($query) use ($doctor) {
                $query->where('doctor_id', $doctor->id);
            })
            ->with([
                'registration.doctor',
                'icd10Codes',
            ])
            ->latest('examined_at')
            ->take(10)
            ->get();

        $icd10Codes = Icd10Code::query()
            ->active()
            ->orderBy('code')
            ->get();

        $medications = Medication::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view(
            'doctor.examinations.create',
            compact(
                'queue',
                'icd10Codes',
                'medications',
                'medicalHistory'
            )
        );
    }

    public function store(
        StoreMedicalRecordRequest $request,
        Queue $queue
    ) {
        $registration = $this->examinationService->store(
            $queue,
            $request->user(),
            $request->validated()
        );

        try {
            $this->satusehatSyncService->sync($registration);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('doctor.examinations.index')
            ->with(
                'success',
                'Medical record created successfully.'
            );
    }

    public function start(Queue $queue)
    {
        $this->queueWorkflowService->start(
            $queue,
            Auth::user()
        );

        return back()->with(
            'success',
            'Examination started successfully.'
        );
    }
}
