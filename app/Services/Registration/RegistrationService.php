<?php

namespace App\Services\Registration;

use App\Models\Doctor;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    private function ensureRegistrationEnabled(): void
    {
        $value = Setting::query()
            ->where('key', 'registration_enabled')
            ->value('value');

        // Jika setting belum tersedia, pendaftaran dianggap aktif.
        if (
            $value !== null
            && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)
        ) {
            throw ValidationException::withMessages([
                'registration' => 'Pendaftaran kunjungan sedang dinonaktifkan oleh administrator.',
            ]);
        }
    }

    public function generateRegistrationNumber(): string
    {
        $lastRegistration = Registration::withTrashed()
            ->latest('id')
            ->first();

        $nextNumber = $lastRegistration
            ? $lastRegistration->id + 1
            : 1;

        return 'REG-' . str_pad(
            $nextNumber,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    private function generateQueueNumber(): string
    {
        $today = now()->format('Ymd');

        $countToday = Queue::withTrashed()
            ->whereDate('queue_date', today())
            ->count();

        $nextNumber = $countToday + 1;

        return 'Q' . $today . '-' . str_pad(
            $nextNumber,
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

            $registration = Registration::create([
                ...$data,
                'registration_number' => $this->generateRegistrationNumber(),
                'polyclinic_id' => $doctor->polyclinic_id,
                'registration_date' => now(),
                'status' => 'registered',
            ]);

            $registration->queue()->create([
                'queue_number' => $this->generateQueueNumber(),
                'queue_date' => $registration->registration_date,
                'status' => 'waiting',
            ]);

            activity()
                ->causedBy($user)
                ->performedOn($registration)
                ->event('created')
                ->log('Registration created');

            return $registration;
        });
    }
}
