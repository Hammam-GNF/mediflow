<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFrontDeskPatientRequest;
use App\Models\Patient;
use App\Models\Registration;
use App\Services\Patient\PatientMrnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientFrontDeskController extends Controller
{
    private function maskNik(?string $nik): ?string
    {
        if (! $nik) {
            return null;
        }

        return str_repeat('*', max(strlen($nik) - 4, 0))
            . substr($nik, -4);
    }

    public function search(Request $request): JsonResponse
    {
        $this->authorize('create', Registration::class);

        $request->merge([
            'search' => trim((string) $request->input('search')),
        ]);

        $validated = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $search = $validated['search'];

        $patients = Patient::query()
            ->where('is_active', true)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('medical_record_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get([
                'id',
                'medical_record_number',
                'name',
                'nik',
            ]);

        return response()->json([
            'data' => $patients->map(function ($patient) {
                return [
                    'id' => $patient->id,
                    'medical_record_number' => $patient->medical_record_number,
                    'name' => $patient->name,
                    'nik' => $this->maskNik($patient->nik),
                ];
            }),
        ]);
    }

    public function store(
        StoreFrontDeskPatientRequest $request,
        PatientMrnService $mrnService
    ): JsonResponse {
        $this->authorize('create', Registration::class);

        $patient = $mrnService->create([
            ...$request->validated(),
            'is_active' => true,
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($patient)
            ->event('created')
            ->log('Patient created through front desk');

        return response()->json([
            'message' => 'Patient created successfully.',
            'data' => [
                'id' => $patient->id,
                'medical_record_number' => $patient->medical_record_number,
                'name' => $patient->name,
                'nik' => $this->maskNik($patient->nik),
            ],
        ], 201);
    }
}
