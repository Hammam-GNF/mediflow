<?php

namespace App\Services\Patient;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PatientMrnService
{
    public function preview(): string
    {
        $sequence = DB::table('patient_mrn_sequences')
            ->where('id', 1)
            ->first();

        if ($sequence === null) {
            throw new RuntimeException('Patient MRN sequence is not initialized.');
        }

        return $this->format((int) $sequence->last_number + 1);
    }

    public function create(array $attributes): Patient
    {
        return DB::transaction(function () use ($attributes) {
            $sequence = DB::table('patient_mrn_sequences')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                throw new RuntimeException('Patient MRN sequence is not initialized.');
            }

            $nextNumber = (int) $sequence->last_number + 1;

            DB::table('patient_mrn_sequences')
                ->where('id', 1)
                ->update([
                    'last_number' => $nextNumber,
                ]);

            $attributes['medical_record_number'] = $this->format($nextNumber);

            return Patient::create($attributes);
        }, 3);
    }

    private function format(int $number): string
    {
        return 'MRN-' . str_pad(
            (string) $number,
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}
