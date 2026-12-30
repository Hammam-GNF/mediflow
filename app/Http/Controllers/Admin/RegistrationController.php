<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegistrationRequest;
use App\Http\Requests\Admin\UpdateRegistrationRequest;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Registration;
use App\Services\Registration\RegistrationService;
use App\Services\Registration\RegistrationWorkflowService;
use App\Services\Satusehat\SatusehatRetryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class RegistrationController extends Controller
{
    public function __construct(
        private RegistrationService $registrationService,
        private SatusehatRetryService $retryService,
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Registration::class);

        if ($request->ajax()) {
            return DataTables::eloquent(
                Registration::query()
                    ->with([
                        'patient',
                        'doctor.user',
                        'polyclinic',
                    ])
            )
                ->addIndexColumn()

                ->addColumn('patient_name', function ($registration) {
                    return $registration->patient?->name ?? '-';
                })
                ->filterColumn('patient_name', function ($query, $keyword) {
                    $query->whereHas('patient', function ($patientQuery) use ($keyword) {
                        $patientQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->addColumn('doctor_name', function ($registration) {
                    return $registration->doctor?->user?->name ?? '-';
                })
                ->filterColumn('doctor_name', function ($query, $keyword) {
                    $query->whereHas('doctor.user', function ($userQuery) use ($keyword) {
                        $userQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->addColumn('polyclinic_name', function ($registration) {
                    return $registration->polyclinic?->name ?? '-';
                })
                ->filterColumn('polyclinic_name', function ($query, $keyword) {
                    $query->whereHas('polyclinic', function ($polyclinicQuery) use ($keyword) {
                        $polyclinicQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->editColumn('registration_date', function ($registration) {
                    return $registration->registration_date
                        ? $registration->registration_date->format('d-m-Y H:i')
                        : '-';
                })

                ->editColumn('status', function ($registration) {
                    return view(
                        'admin.registrations.partials.status-badge',
                        compact('registration')
                    )->render();
                })

                ->addColumn('satusehat_sync_status', function ($registration) {
                    return view(
                        'admin.registrations.partials.satusehat-badge',
                        compact('registration')
                    )->render();
                })
                ->filterColumn('satusehat_sync_status', function ($query, $keyword) {
                    $query->where('satusehat_sync_status', 'like', "%{$keyword}%");
                })

                ->addColumn('action', function ($registration) {
                    return view(
                        'admin.registrations.partials.index-actions',
                        compact('registration')
                    )->render();
                })

                ->rawColumns([
                    'status',
                    'satusehat_sync_status',
                    'action',
                ])
                ->make(true);
        }

        return view('admin.registrations.index');
    }

    public function create()
    {
        $this->authorize('create', Registration::class);

        $selectedPatient = old('patient_id')
            ? Patient::where('is_active', true)->find(old('patient_id'))
            : null;

        $doctors = Doctor::with('user')
            ->where('is_active', true)
            ->orderBy('doctor_code')
            ->get();

        $nextRegistrationNumber = $this->registrationService
            ->generateRegistrationNumber();

        return view(
            'admin.registrations.create',
            compact(
                'selectedPatient',
                'doctors',
                'nextRegistrationNumber'
            )
        );
    }

    public function store(StoreRegistrationRequest $request)
    {
        $this->authorize('create', Registration::class);

        $this->registrationService->create(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('admin.registrations.index')
            ->with(
                'success',
                'Registration created successfully.'
            );
    }

    public function edit(Registration $registration)
    {
        $this->authorize('update', $registration);

        $patients = Patient::where('is_active', true)
            ->orderBy('name')
            ->get();

        $doctors = Doctor::with('user')
            ->where('is_active', true)
            ->orderBy('doctor_code')
            ->get();

        return view(
            'admin.registrations.edit',
            compact(
                'registration',
                'patients',
                'doctors',
            )
        );
    }

    public function update(
        UpdateRegistrationRequest $request,
        Registration $registration,
        RegistrationWorkflowService $workflowService
    ) {
        $this->authorize('update', $registration);

        $doctor = Doctor::findOrFail($request->doctor_id);

        $workflowService->update(
            $registration,
            [
                ...$request->validated(),
                'polyclinic_id' => $doctor->polyclinic_id,
            ],
            Auth::user()
        );

        return redirect()
            ->route('admin.registrations.index')
            ->with(
                'success',
                'Registration updated successfully.'
            );
    }

    public function trash(Request $request)
    {
        $this->authorize('viewTrash', Registration::class);

        if ($request->ajax()) {

            $registrations = Registration::onlyTrashed()
                ->with([
                    'patient',
                    'doctor.user',
                    'polyclinic'
                ])
                ->latest();

            return DataTables::of($registrations)
                ->addIndexColumn()

                ->addColumn('patient_name', function ($registration) {
                    return $registration->patient?->name;
                })

                ->addColumn('doctor_name', function ($registration) {
                    return $registration->doctor?->user?->name;
                })

                ->addColumn('polyclinic_name', function ($registration) {
                    return $registration->polyclinic?->name;
                })

                ->editColumn('deleted_at', function ($registration) {
                    return $registration->deleted_at
                        ->format('Y-m-d H:i:s');
                })

                ->addColumn('action', function ($registration) {
                    return view(
                        'admin.registrations.partials.trash-actions',
                        compact('registration')
                    )->render();
                })

                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.registrations.trash');
    }

    public function restore(
        $id,
        RegistrationWorkflowService $workflowService
    ) {
        $workflowService->restore(
            (int) $id,
            Auth::user()
        );

        return back()->with(
            'success',
            'Registration restored successfully.'
        );
    }

    public function forceDelete(
    $id,
        RegistrationWorkflowService $workflowService
    ) {
        $workflowService->forceDelete(
            (int) $id,
            Auth::user()
        );

        return back()->with(
            'success',
            'Registration force deleted successfully.'
        );
    }

    public function retrySatusehat(Registration $registration)
    {
        $this->authorize('retrySatusehat', $registration);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($registration)
            ->event('satusehat_retry')
            ->log('SATUSEHAT synchronization retry requested.');

        try {
            $result = $this->retryService->retry($registration);

            $status = $result['status'] ?? null;

            $activity = match ($status) {
                'success' => [
                    'event' => 'satusehat_retry_succeeded',
                    'description' => 'SATUSEHAT synchronization completed successfully.',
                    'message' => 'SATUSEHAT synchronization completed successfully.',
                ],
                'already_synced' => [
                    'event' => 'satusehat_retry_already_synced',
                    'description' => 'Registration was already synchronized with SATUSEHAT.',
                    'message' => 'Registration is already synchronized with SATUSEHAT.',
                ],
                'in_progress' => [
                    'event' => 'satusehat_retry_in_progress',
                    'description' => 'SATUSEHAT synchronization is already in progress.',
                    'message' => 'SATUSEHAT synchronization is already in progress.',
                ],
                default => throw new \RuntimeException(
                    'Unknown SATUSEHAT synchronization status.'
                ),
            };

            activity()
                ->causedBy(Auth::user())
                ->performedOn($registration)
                ->event($activity['event'])
                ->log($activity['description']);

            return back()->with('success', $activity['message']);
        } catch (\Throwable $e) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($registration)
                ->event('satusehat_retry_failed')
                ->log('SATUSEHAT synchronization failed.');

            return back()->with(
                'error',
                'SATUSEHAT synchronization failed.'
            );
        }
    }

    public function destroy(
        Registration $registration,
        RegistrationWorkflowService $workflowService
    ) {
        $this->authorize('delete', $registration);

        $workflowService->delete(
            $registration,
            Auth::user()
        );

        return redirect()
            ->route('admin.registrations.index')
            ->with(
                'success',
                'Registration deleted successfully.'
            );
    }
}
