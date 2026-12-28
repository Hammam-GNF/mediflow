<?php

namespace App\Services\Registration;

use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegistrationWorkflowService
{
    public function update(
        Registration $registration,
        array $data,
        User $actor
    ): Registration {
        return DB::transaction(function () use (
            $registration,
            $data,
            $actor
        ) {
            $this->lockQueue($registration->id);

            $lockedRegistration = Registration::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            Gate::forUser($actor)->authorize(
                'update',
                $lockedRegistration
            );

            $lockedRegistration->update($data);

            activity()
                ->causedBy($actor)
                ->performedOn($lockedRegistration)
                ->event('updated')
                ->log('Registration updated');

            return $lockedRegistration->fresh();
        }, 3);
    }

    public function delete(
        Registration $registration,
        User $actor
    ): void {
        DB::transaction(function () use ($registration, $actor) {
            $queue = $this->lockQueue($registration->id);

            $lockedRegistration = Registration::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            Gate::forUser($actor)->authorize(
                'delete',
                $lockedRegistration
            );

            $this->ensureDeletable($lockedRegistration, $queue);

            $queue->delete();
            $lockedRegistration->delete();

            activity()
                ->causedBy($actor)
                ->performedOn($lockedRegistration)
                ->event('deleted')
                ->log('Registration and its queue deleted');
        }, 3);
    }

    public function restore(
        int $registrationId,
        User $actor
    ): void {
        DB::transaction(function () use ($registrationId, $actor) {
            $registration = Registration::onlyTrashed()
                ->findOrFail($registrationId);

            $queue = Queue::withTrashed()
                ->where('registration_id', $registrationId)
                ->lockForUpdate()
                ->first();

            if ($queue === null || ! $queue->trashed()) {
                throw ValidationException::withMessages([
                    'registration' => 'Registration tidak memiliki antrean terhapus yang dapat dipulihkan.',
                ]);
            }

            $registration = Registration::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($registrationId);

            Gate::forUser($actor)->authorize(
                'restore',
                $registration
            );

            $registration->restore();
            $queue->restore();

            activity()
                ->causedBy($actor)
                ->performedOn($registration)
                ->event('restored')
                ->log('Registration and its queue restored');
        }, 3);
    }

    public function forceDelete(
        int $registrationId,
        User $actor
    ): void {
        DB::transaction(function () use ($registrationId, $actor) {
            $registration = Registration::onlyTrashed()
                ->findOrFail($registrationId);

            $queue = Queue::withTrashed()
                ->where('registration_id', $registrationId)
                ->lockForUpdate()
                ->first();

            $registration = Registration::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($registrationId);

            Gate::forUser($actor)->authorize(
                'forceDelete',
                $registration
            );

            if ($queue === null || ! $queue->trashed()) {
                throw ValidationException::withMessages([
                    'registration' => 'Antrean harus berada di trash sebelum Registration dihapus permanen.',
                ]);
            }

            $this->ensureNoClinicalOrFinancialHistory($registration);

            activity()
                ->causedBy($actor)
                ->performedOn($registration)
                ->event('force deleted')
                ->log('Registration and its queue permanently deleted');

            $queue->forceDelete();
            $registration->forceDelete();
        }, 3);
    }

    private function lockQueue(int $registrationId): Queue
    {
        return Queue::query()
            ->where('registration_id', $registrationId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureDeletable(
        Registration $registration,
        Queue $queue
    ): void {
        if (
            $registration->status !== 'registered'
            || $queue->status !== 'waiting'
        ) {
            throw ValidationException::withMessages([
                'registration' => 'Hanya Registration dengan antrean waiting yang dapat dihapus.',
            ]);
        }

        $this->ensureNoClinicalOrFinancialHistory($registration);
    }

    private function ensureNoClinicalOrFinancialHistory(
        Registration $registration
    ): void {
        $hasMedicalRecord = MedicalRecord::withTrashed()
            ->where('registration_id', $registration->id)
            ->exists();

        $hasInvoice = Invoice::withTrashed()
            ->where('registration_id', $registration->id)
            ->exists();

        if ($hasMedicalRecord || $hasInvoice) {
            throw ValidationException::withMessages([
                'registration' => 'Registration yang memiliki riwayat medis atau invoice tidak dapat dihapus permanen.',
            ]);
        }
    }
}
