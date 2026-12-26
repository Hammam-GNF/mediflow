<?php

namespace App\Services\Doctor;

use App\Models\Doctor;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DoctorCodeService
{
    public function preview(): string
    {
        $sequence = DB::table('doctor_code_sequences')
            ->where('id', 1)
            ->first();

        if ($sequence === null) {
            throw new RuntimeException('Doctor code sequence is not initialized.');
        }

        return $this->format((int) $sequence->last_number + 1);
    }

    public function create(array $attributes): Doctor
    {
        return DB::transaction(function () use ($attributes) {
            $sequence = DB::table('doctor_code_sequences')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                throw new RuntimeException('Doctor code sequence is not initialized.');
            }

            $nextNumber = (int) $sequence->last_number + 1;

            DB::table('doctor_code_sequences')
                ->where('id', 1)
                ->update([
                    'last_number' => $nextNumber,
                ]);

            $attributes['doctor_code'] = $this->format($nextNumber);

            return Doctor::create($attributes);
        }, 3);
    }

    private function format(int $number): string
    {
        return 'DOC-' . str_pad(
            (string) $number,
            4,
            '0',
            STR_PAD_LEFT
        );
    }
}
