<?php

namespace App\Services\Registration;

use App\Models\Doctor;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RegistrationService
{
    private function ensureRegistrationEnabled(): void
    {
        $value = Setting::query()
            ->where('key', 'registration_enabled')
            ->value('value');

        if (
            $value !== null
            && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)
        ) {
            throw ValidationException::withMessages([
                'registration' => 'Pendaftaran kunjungan sedang dinonaktifkan oleh administrator.',
            ]);
        }
    }

    private function nextSequenceNumber(string $key): int
    {
        DB::table('number_sequences')->insertOrIgnore([
            'sequence_key' => $key,
            'current_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('number_sequences')
            ->where('sequence_key', $key)
            ->lockForUpdate()
            ->first();

        if ($sequence === null) {
            throw new RuntimeException(
                "Number sequence [{$key}] could not be initialized."
            );
        }

        $nextNumber = (int) $sequence->current_value + 1;

        DB::table('number_sequences')
            ->where('sequence_key', $key)
            ->update([
                'current_value' => $nextNumber,
                'updated_at' => now(),
            ]);

        return $nextNumber;
    }

    public function generateRegistrationNumber(): string
    {
        $currentNumber = DB::table('number_sequences')
            ->where('sequence_key', 'registration')
            ->value('current_value');

        $nextNumber = (int) $currentNumber + 1;

        return $this->formatRegistrationNumber($nextNumber);
    }

    private function formatRegistrationNumber(int $number): string
    {
        return 'REG-' . str_pad(
            (string) $number,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    private function generateQueueNumber(string $date): string
    {
        $dateKey = str_replace('-', '', $date);
        $sequenceKey = 'queue:' . $dateKey;

        $nextNumber = $this->nextSequenceNumber($sequenceKey);

        return 'Q' . $dateKey . '-' . str_pad(
            (string) $nextNumber,
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    public function create(array $data, User $user): Registration
    {
        return DB::transaction(function () use ($data, $user) {
            $this->ensureRegistrationEnabled();

            $doctor = Doctor::findOrFail($data['doctor_id']);
            $registrationDate = now();

            $registration = Registration::create([
                ...$data,
                'registration_number' => $this->formatRegistrationNumber(
                    $this->nextSequenceNumber('registration')
                ),
                'polyclinic_id' => $doctor->polyclinic_id,
                'registration_date' => $registrationDate,
                'status' => 'registered',
            ]);

            $registration->queue()->create([
                'queue_number' => $this->generateQueueNumber(
                    $registrationDate->format('Y-m-d')
                ),
                'queue_date' => $registrationDate,
                'status' => 'waiting',
            ]);

            activity()
                ->causedBy($user)
                ->performedOn($registration)
                ->event('created')
                ->log('Registration created');

            return $registration;
        }, 3);
    }
}
