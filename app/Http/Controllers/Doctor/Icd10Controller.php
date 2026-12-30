<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Icd10Code;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class Icd10Controller extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $request->merge([
            'q' => trim((string) $request->input('q')),
        ]);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        $term = $validated['q'] ?? null;

        if (! $term) {
            return response()->json([]);
        }

        $codes = Icd10Code::query()
            ->active()
            ->search($term)
            ->orderBy('code')
            ->limit(20)
            ->get(['id', 'code', 'name']);

        return response()->json($codes);
    }
}
