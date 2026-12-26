<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePolyclinicRequest;
use App\Http\Requests\Admin\UpdatePolyclinicRequest;
use App\Models\Polyclinic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PolyclinicController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Polyclinic::class);

        if ($request->ajax()) {
            $polyclinics = Polyclinic::query();

            return DataTables::of($polyclinics)
                ->addIndexColumn()

                ->addColumn('satusehat_location_id', function ($polyclinic) {
                    return $polyclinic->satusehat_location_id ?? '-';
                })

                ->editColumn('is_active', function ($polyclinic) {
                    return view(
                        'admin.polyclinics.partials.status-badge',
                        compact('polyclinic')
                    )->render();
                })

                ->addColumn('action', function ($polyclinic) {
                    return view(
                        'admin.polyclinics.partials.actions',
                        compact('polyclinic')
                    )->render();
                })

                ->rawColumns(['is_active', 'action'])
                ->make(true);
        }

        return view('admin.polyclinics.index');
    }

    public function create()
    {
        $this->authorize('create', Polyclinic::class);

        return view('admin.polyclinics.create');
    }

    public function store(StorePolyclinicRequest $request)
    {
        $this->authorize('create', Polyclinic::class);

        DB::transaction(function () use ($request) {
            $polyclinic = Polyclinic::create(
                $request->validated()
            );

            activity()
                ->causedBy(Auth::user())
                ->performedOn($polyclinic)
                ->event('created')
                ->withProperties([
                    'name' => $polyclinic->name,
                ])
                ->log('Polyclinic created successfully.');
        });

        return redirect()
            ->route('admin.polyclinics.index')
            ->with('success', 'Polyclinic created successfully.');
    }

    public function edit(Polyclinic $polyclinic)
    {
        $this->authorize('update', $polyclinic);

        return view(
            'admin.polyclinics.edit',
            compact('polyclinic')
        );
    }

    public function update(
        UpdatePolyclinicRequest $request,
        Polyclinic $polyclinic
    ) {
        $this->authorize('update', $polyclinic);

        DB::transaction(function () use ($request, $polyclinic) {
            $polyclinic->update(
                $request->validated()
            );

            activity()
                ->causedBy(Auth::user())
                ->performedOn($polyclinic)
                ->event('updated')
                ->withProperties([
                    'name' => $polyclinic->name,
                ])
                ->log('Polyclinic updated successfully.');
        });

        return redirect()
            ->route('admin.polyclinics.index')
            ->with('success', 'Polyclinic updated successfully.');
    }

    public function trash(Request $request)
    {
        $this->authorize('viewAny', Polyclinic::class);

        if ($request->ajax()) {
            $polyclinics = Polyclinic::onlyTrashed()->latest();

            return DataTables::of($polyclinics)
                ->addIndexColumn()

                ->editColumn('is_active', function ($polyclinic) {
                    return view(
                        'admin.polyclinics.partials.status-badge',
                        compact('polyclinic')
                    )->render();
                })

                ->editColumn('deleted_at', function ($polyclinic) {
                    return $polyclinic->deleted_at->format('Y-m-d H:i:s');
                })

                ->addColumn('action', function ($polyclinic) {
                    return view(
                        'admin.polyclinics.partials.trash-actions',
                        compact('polyclinic')
                    )->render();
                })

                ->rawColumns(['is_active', 'action'])
                ->make(true);
        }

        return view('admin.polyclinics.trash');
    }

    public function restore($polyclinic)
    {
        $polyclinic = Polyclinic::onlyTrashed()
            ->findOrFail($polyclinic);

        $this->authorize('restore', $polyclinic);

        DB::transaction(function () use ($polyclinic) {
            $polyclinic->restore();

            activity()
                ->causedBy(Auth::user())
                ->performedOn($polyclinic)
                ->event('restored')
                ->withProperties([
                    'name' => $polyclinic->name,
                ])
                ->log('Polyclinic restored successfully.');
        });

        return back()
            ->with('success', 'Polyclinic restored successfully.');
    }

    public function forceDelete($polyclinic)
    {
        $polyclinic = Polyclinic::onlyTrashed()
            ->findOrFail($polyclinic);

        $this->authorize('forceDelete', $polyclinic);

        $hasDoctors = $polyclinic->doctors()
            ->withTrashed()
            ->exists();

        $hasRegistrations = $polyclinic->registrations()
            ->withTrashed()
            ->exists();

        if ($hasDoctors || $hasRegistrations) {
            return back()->with(
                'error',
                'Polyclinic cannot be permanently deleted because it is linked to doctors or registrations.'
            );
        }

        DB::transaction(function () use ($polyclinic) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($polyclinic)
                ->event('force_deleted')
                ->withProperties([
                    'polyclinic_id' => $polyclinic->id,
                    'name' => $polyclinic->name,
                ])
                ->log('Polyclinic permanently deleted');

            $polyclinic->forceDelete();
        });

        return back()
            ->with('success', 'Polyclinic permanently deleted successfully.');
    }

    public function destroy(Polyclinic $polyclinic)
    {
        $this->authorize('delete', $polyclinic);

        DB::transaction(function () use ($polyclinic) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($polyclinic)
                ->event('deleted')
                ->withProperties([
                    'name' => $polyclinic->name,
                ])
                ->log('Polyclinic deleted successfully.');

            $polyclinic->delete();
        });

        return redirect()
            ->route('admin.polyclinics.index')
            ->with('success', 'Polyclinic deleted successfully.');
    }
}
