<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDoctorRequest;
use App\Http\Requests\Admin\UpdateDoctorRequest;
use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use App\Services\Doctor\DoctorCodeService;
use App\Services\Satusehat\SatusehatPractitionerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Doctor::class);

        if ($request->ajax()) {
            $doctors = Doctor::query()
                ->with(['user', 'polyclinic']);

            return DataTables::of($doctors)
                ->addIndexColumn()

                ->filterColumn('doctor_name', function ($query, $keyword) {
                    $query->whereHas('user', function ($userQuery) use ($keyword) {
                        $userQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('polyclinic', function ($query, $keyword) {
                    $query->whereHas('polyclinic', function ($polyclinicQuery) use ($keyword) {
                        $polyclinicQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('user_account', function ($query, $keyword) {
                    $query->whereHas('user', function ($userQuery) use ($keyword) {
                        $userQuery->where('email', 'like', "%{$keyword}%");
                    });
                })

                ->addColumn('polyclinic', function (Doctor $doctor) {
                    return $doctor->polyclinic?->name ?? '-';
                })

                ->addColumn('user_account', function (Doctor $doctor) {
                    return $doctor->user?->email ?? '-';
                })

                ->addColumn('doctor_name', function (Doctor $doctor) {
                    return $doctor->user?->name ?? '-';
                })

                ->editColumn('is_active', function (Doctor $doctor) {
                    return view(
                        'admin.doctors.partials.status-badge',
                        compact('doctor')
                    )->render();
                })

                ->addColumn('satusehat_status', function (Doctor $doctor) {
                    return view(
                        'admin.doctors.partials.satusehat-badge',
                        compact('doctor')
                    )->render();
                })

                ->addColumn('action', function (Doctor $doctor) {
                    return view(
                        'admin.doctors.partials.index-actions',
                        compact('doctor')
                    )->render();
                })

                ->rawColumns([
                    'is_active',
                    'satusehat_status',
                    'action',
                ])

                ->make(true);
        }

        return view('admin.doctors.index');
    }

    public function create(DoctorCodeService $doctorCodeService)
    {
        $this->authorize('create', Doctor::class);

        $users = User::role('doctor')
            ->whereDoesntHave('doctor', function ($query) {
                $query->withTrashed();
            })
            ->orderBy('name')
            ->get();

        $polyclinics = Polyclinic::where('is_active', true)
            ->orderBy('name')
            ->get();

        $nextDoctorCode = $doctorCodeService->preview();

        return view(
            'admin.doctors.create',
            compact('users', 'polyclinics', 'nextDoctorCode')
        );
    }

    public function store(
        StoreDoctorRequest $request,
        DoctorCodeService $doctorCodeService
    ) {
        $this->authorize('create', Doctor::class);

        DB::transaction(function () use ($request, $doctorCodeService) {
            $doctor = $doctorCodeService->create(
                $request->validated()
            );

            activity()
                ->causedBy(Auth::user())
                ->performedOn($doctor)
                ->event('created')
                ->withProperties([
                    'doctor_code' => $doctor->doctor_code,
                    'user_id' => $doctor->user_id,
                    'polyclinic_id' => $doctor->polyclinic_id,
                ])
                ->log('Doctor created successfully.');
        });

        return redirect()
            ->route('admin.doctors.index')
            ->with('success', 'Doctor created successfully.');
    }

    public function edit(Doctor $doctor)
    {
        $this->authorize('update', $doctor);

        $polyclinics = Polyclinic::query()
            ->where(function ($query) use ($doctor) {
                $query->where('is_active', true)
                    ->orWhere('id', $doctor->polyclinic_id);
            })
            ->orderBy('name')
            ->get();

        return view(
            'admin.doctors.edit',
            compact('doctor', 'polyclinics')
        );
    }

    public function update(
        UpdateDoctorRequest $request,
        Doctor $doctor
    ) {
        $this->authorize('update', $doctor);

        DB::transaction(function () use ($request, $doctor) {
            $validated = $request->validated();

            $nikChanged = array_key_exists('nik', $validated)
                && $validated['nik'] !== $doctor->nik;

            if ($nikChanged) {
                $validated['satusehat_practitioner_id'] = null;
                $validated['satusehat_synced_at'] = null;
            }

            $doctor->update($validated);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($doctor)
                ->event('updated')
                ->withProperties([
                    'doctor_code' => $doctor->doctor_code,
                    'user_id' => $doctor->user_id,
                    'polyclinic_id' => $doctor->polyclinic_id,
                    'nik_changed' => $nikChanged,
                ])
                ->log('Doctor updated successfully.');
        });

        return redirect()
            ->route('admin.doctors.index')
            ->with('success', 'Doctor updated successfully.');
    }

    public function trash(Request $request)
    {
        $this->authorize('viewAny', Doctor::class);

        if ($request->ajax()) {
            $doctors = Doctor::onlyTrashed()
                ->with(['user', 'polyclinic'])
                ->latest();

            return DataTables::of($doctors)
                ->addIndexColumn()

                ->filterColumn('polyclinic', function ($query, $keyword) {
                    $query->whereHas('polyclinic', function ($polyclinicQuery) use ($keyword) {
                        $polyclinicQuery->where('name', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('user_account', function ($query, $keyword) {
                    $query->whereHas('user', function ($userQuery) use ($keyword) {
                        $userQuery->where('email', 'like', "%{$keyword}%");
                    });
                })

                ->addColumn('polyclinic', function (Doctor $doctor) {
                    return $doctor->polyclinic?->name ?? '-';
                })

                ->addColumn('user_account', function (Doctor $doctor) {
                    return $doctor->user?->email ?? '-';
                })

                ->editColumn('deleted_at', function (Doctor $doctor) {
                    return $doctor->deleted_at->format('Y-m-d H:i:s');
                })

                ->editColumn('is_active', function (Doctor $doctor) {
                    return view(
                        'admin.doctors.partials.status-badge',
                        compact('doctor')
                    )->render();
                })

                ->addColumn('action', function (Doctor $doctor) {
                    return view(
                        'admin.doctors.partials.trash-actions',
                        compact('doctor')
                    )->render();
                })

                ->rawColumns([
                    'is_active',
                    'action',
                ])

                ->make(true);
        }

        return view('admin.doctors.trash');
    }

    public function restore($id)
    {
        $doctor = Doctor::onlyTrashed()
            ->findOrFail($id);

        $this->authorize('restore', $doctor);

        DB::transaction(function () use ($doctor) {
            $doctor->restore();

            activity()
                ->causedBy(Auth::user())
                ->performedOn($doctor)
                ->event('restored')
                ->withProperties([
                    'doctor_code' => $doctor->doctor_code,
                    'user_id' => $doctor->user_id,
                    'polyclinic_id' => $doctor->polyclinic_id,
                ])
                ->log('Doctor restored successfully.');
        });

        return back()
            ->with('success', 'Doctor restored successfully.');
    }

    public function forceDelete($id)
    {
        $doctor = Doctor::onlyTrashed()
            ->findOrFail($id);

        $this->authorize('forceDelete', $doctor);

        if ($doctor->registrations()->withTrashed()->exists()) {
            return back()->with(
                'error',
                'Doctor cannot be permanently deleted because it has registration history.'
            );
        }

        DB::transaction(function () use ($doctor) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($doctor)
                ->event('force_deleted')
                ->withProperties([
                    'doctor_id' => $doctor->id,
                    'doctor_code' => $doctor->doctor_code,
                    'user_id' => $doctor->user_id,
                    'polyclinic_id' => $doctor->polyclinic_id,
                ])
                ->log('Doctor permanently deleted.');

            $doctor->forceDelete();
        });

        return back()
            ->with('success', 'Doctor permanently deleted successfully.');
    }

    public function sync(
        Doctor $doctor,
        SatusehatPractitionerService $service
    ) {
        $this->authorize('sync', $doctor);

        try {
            $service->sync($doctor);
        } catch (\Throwable $e) {
            Log::warning('Doctor SATUSEHAT synchronization failed.', [
                'doctor_id' => $doctor->id,
                'exception_type' => get_class($e),
            ]);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($doctor)
                ->event('satusehat_sync_failed')
                ->log('Doctor SATUSEHAT synchronization failed.');

            return back()->with(
                'error',
                'Doctor synchronization failed. Check the doctor data and SATUSEHAT configuration.'
            );
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($doctor)
            ->event('satusehat synced')
            ->log('Doctor synced to SATUSEHAT');

        return back()->with(
            'success',
            'Doctor synced successfully.'
        );
    }

    public function destroy(Doctor $doctor)
    {
        $this->authorize('delete', $doctor);

        DB::transaction(function () use ($doctor) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($doctor)
                ->event('deleted')
                ->withProperties([
                    'doctor_code' => $doctor->doctor_code,
                    'user_id' => $doctor->user_id,
                    'polyclinic_id' => $doctor->polyclinic_id,
                ])
                ->log('Doctor deleted successfully.');

            $doctor->delete();
        });

        return redirect()
            ->route('admin.doctors.index')
            ->with('success', 'Doctor deleted successfully.');
    }
}
