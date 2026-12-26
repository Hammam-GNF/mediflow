<?php

namespace App\Services\Medication;

use App\Models\Medication;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MedicationCodeService
{
    public function preview(): string
    {
        $sequence = DB::table('medication_code_sequences')
            ->where('id', 1)
            ->first();

        if ($sequence === null) {
            throw new RuntimeException(
                'Medication code sequence is not initialized.'
            );
        }

        return $this->format((int) $sequence->last_number + 1);
    }

    public function create(array $attributes): Medication
    {
        return DB::transaction(function () use ($attributes) {
            $sequence = DB::table('medication_code_sequences')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                throw new RuntimeException(
                    'Medication code sequence is not initialized.'
                );
            }

            $nextNumber = (int) $sequence->last_number + 1;

            DB::table('medication_code_sequences')
                ->where('id', 1)
                ->update([
                    'last_number' => $nextNumber,
                ]);

            $attributes['code'] = $this->format($nextNumber);

            return Medication::create($attributes);
        }, 3);
    }

    private function format(int $number): string
    {
        return 'MED' . str_pad(
            (string) $number,
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}
