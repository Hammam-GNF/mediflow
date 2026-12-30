<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Http\Requests\Admin\StoreMedicationRequest;
use App\Http\Requests\Admin\UpdateMedicationRequest;
use App\Models\Medication;
use App\Services\Medication\MedicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class MedicationController extends Controller
{
    public function __construct(
        private MedicationService $medicationService,
    ) {
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTables::of(
                Medication::query()->with('stock')
            )
                ->addIndexColumn()

                ->addColumn(
                    'stock',
                    fn ($medication) =>
                        $medication->stock?->current_stock ?? 0
                )

                ->editColumn('price', function ($medication) {
                    return 'Rp ' . number_format(
                        $medication->price,
                        0,
                        ',',
                        '.'
                    );
                })

                ->addColumn('status', function ($medication) {
                    return view(
                        'admin.medications.partials.status-badge',
                        compact('medication')
                    )->render();
                })

                ->addColumn('action', function ($medication) {
                    return view(
                        'admin.medications.partials.actions',
                        compact('medication')
                    )->render();
                })

                ->rawColumns([
                    'status',
                    'action',
                ])

                ->make(true);
        }

        return view('admin.medications.index');
    }

    public function create()
    {
        return view('admin.medications.create');
    }

    public function store(StoreMedicationRequest $request)
    {
        $this->medicationService->create(
            attributes: [
                ...$request->safe()->except('current_stock'),
                'is_active' => $request->boolean('is_active'),
            ],
            initialStock: (int) $request->validated('current_stock'),
            userId: Auth::id(),
        );

        return redirect()
            ->route('admin.medications.index')
            ->with(
                'success',
                'Medication created successfully.'
            );
    }

    public function edit(Medication $medication)
    {
        $medication->load('stock');

        return view(
            'admin.medications.edit',
            compact('medication')
        );
    }

    public function update(
        UpdateMedicationRequest $request,
        Medication $medication
    ) {
        $medication->update([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
        ]);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($medication)
            ->event('medication_updated')
            ->log('Medication master data updated');

        return redirect()
            ->route('admin.medications.index')
            ->with(
                'success',
                'Medication updated successfully.'
            );
    }

    public function adjustStock(Medication $medication)
    {
        $medication->load('stock');

        return view(
            'admin.medications.adjust-stock',
            compact('medication')
        );
    }

    public function storeAdjustment(
        AdjustStockRequest $request,
        Medication $medication
    ) {
        $data = $request->validated();

        $this->medicationService->adjustStock(
            medication: $medication,
            type: $data['type'],
            quantity: (int) $data['quantity'],
            notes: $data['notes'] ?? null,
            userId: Auth::id(),
        );

        return redirect()
            ->route('admin.medications.index')
            ->with(
                'success',
                'Stock adjusted successfully.'
            );
    }

    public function stockHistory(Medication $medication)
    {
        $movements =
            $medication
                ->stockMovements()
                ->with('user')
                ->latest()
                ->paginate(20);

        return view(
            'admin.medications.stock-history',
            compact(
                'medication',
                'movements'
            )
        );
    }

    public function destroy(Medication $medication)
    {
        $newStatus = ! $medication->is_active;

        $medication->update([
            'is_active' => $newStatus,
        ]);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($medication)
            ->event('medication_status_changed')
            ->log(
                $newStatus
                    ? 'Medication activated'
                    : 'Medication deactivated'
            );

        return back()->with(
            'success',
            $newStatus
                ? 'Medication activated successfully.'
                : 'Medication deactivated successfully.'
        );
    }
}
