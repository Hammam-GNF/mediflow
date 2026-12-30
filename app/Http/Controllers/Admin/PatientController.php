<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePatientRequest;
use App\Http\Requests\Admin\UpdatePatientRequest;
use App\Models\Patient;
use App\Services\Patient\PatientMrnService;
use App\Services\Satusehat\SatusehatPatientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Patient::class);

        if ($request->ajax()) {
            return DataTables::of(Patient::query())
                ->addIndexColumn()

                ->editColumn('gender', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.gender-badge',
                        compact('patient')
                    )->render();
                })

                ->editColumn('is_active', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.status-badge',
                        compact('patient')
                    )->render();
                })

                ->addColumn('satusehat_status', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.satusehat-badge',
                        compact('patient')
                    )->render();
                })

                ->addColumn('action', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.index-actions',
                        compact('patient')
                    )->render();
                })

                ->rawColumns([
                    'gender',
                    'is_active',
                    'satusehat_status',
                    'action',
                ])

                ->make(true);
        }

        return view('admin.patients.index');
    }

    public function create(PatientMrnService $mrnService)
    {
        $this->authorize('create', Patient::class);

        $nextMedicalRecordNumber = $mrnService->preview();

        return view(
            'admin.patients.create',
            compact('nextMedicalRecordNumber')
        );
    }

    public function store(
        StorePatientRequest $request,
        PatientMrnService $mrnService
    ) {
        $this->authorize('create', Patient::class);

        $patient = $mrnService->create(
            $request->validated()
        );

        activity()
            ->causedBy(Auth::user())
            ->performedOn($patient)
            ->event('created')
            ->log('Patient created');

        return redirect()
            ->route('admin.patients.index')
            ->with('success', 'Patient created successfully.');
    }

    public function edit(Patient $patient)
    {
        $this->authorize('update', $patient);

        return view(
            'admin.patients.edit',
            compact('patient')
        );
    }

    public function update(
        UpdatePatientRequest $request,
        Patient $patient
    ) {
        $this->authorize('update', $patient);

        $patient->update(
            $request->validated()
        );

        activity()
            ->causedBy(Auth::user())
            ->performedOn($patient)
            ->event('updated')
            ->log('Patient updated');

        return redirect()
            ->route('admin.patients.index')
            ->with('success', 'Patient updated successfully.');
    }

    public function trash(Request $request)
    {
        $this->authorize('viewAny', Patient::class);

        if ($request->ajax()) {
            $patients = Patient::onlyTrashed()->latest();

            return DataTables::of($patients)
                ->addIndexColumn()

                ->editColumn('gender', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.gender-badge',
                        compact('patient')
                    )->render();
                })

                ->editColumn('is_active', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.status-badge',
                        compact('patient')
                    )->render();
                })

                ->editColumn('deleted_at', function (Patient $patient) {
                    return $patient->deleted_at->format('Y-m-d H:i:s');
                })

                ->addColumn('action', function (Patient $patient) {
                    return view(
                        'admin.patients.partials.trash-actions',
                        compact('patient')
                    )->render();
                })

                ->rawColumns([
                    'gender',
                    'is_active',
                    'action',
                ])

                ->make(true);
        }

        return view('admin.patients.trash');
    }

    public function restore($id)
    {
        $patient = Patient::onlyTrashed()
            ->findOrFail($id);

        $this->authorize('restore', $patient);

        $patient->restore();

        activity()
            ->causedBy(Auth::user())
            ->performedOn($patient)
            ->event('restored')
            ->log('Patient has been restored.');

        return back()->with(
            'success',
            'Patient restored successfully.'
        );
    }

    public function forceDelete($id)
    {
        $patient = Patient::onlyTrashed()
            ->findOrFail($id);

        $this->authorize('forceDelete', $patient);

        if ($patient->registrations()->withTrashed()->exists()) {
            return back()->with(
                'error',
                'Patient cannot be permanently deleted because registration history exists.'
            );
        }

        if (!empty($patient->satusehat_patient_id)) {
            return back()->with(
                'error',
                'Patient cannot be permanently deleted because a SATUSEHAT identity exists.'
            );
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($patient)
            ->event('force deleted')
            ->log('Patient has been force deleted.');

        $patient->forceDelete();

        return back()->with(
            'success',
            'Patient force deleted successfully.'
        );
    }

    public function sync(
        Patient $patient,
        SatusehatPatientService $service
    ) {
        $this->authorize('syncSatusehat', $patient);

        if (empty($patient->nik)) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($patient)
                ->event('satusehat_sync_failed')
                ->log('Patient SATUSEHAT synchronization failed.');

            return back()->with(
                'error',
                'Patient NIK is required for SATUSEHAT synchronization.'
            );
        }

        try {
            $service->sync($patient);
        } catch (\Throwable $e) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($patient)
                ->event('satusehat_sync_failed')
                ->log('Patient SATUSEHAT synchronization failed.');

            return back()->with(
                'error',
                'Unable to synchronize patient with SATUSEHAT. Verify the patient data or try again later.'
            );
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($patient)
            ->event('satusehat synced')
            ->log('Patient synced to SATUSEHAT');

        return back()->with(
            'success',
            'Patient synced successfully.'
        );
    }

    public function destroy(Patient $patient)
    {
        $this->authorize('delete', $patient);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($patient)
            ->event('deleted')
            ->log('Patient deleted');

        $patient->delete();

        return redirect()
            ->route('admin.patients.index')
            ->with(
                'success',
                'Patient deleted successfully.'
            );
    }
}
