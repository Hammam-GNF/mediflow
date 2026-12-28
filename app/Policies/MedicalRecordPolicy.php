<?php

namespace App\Policies;

use App\Models\MedicalRecord;
use App\Models\User;

class MedicalRecordPolicy
{
    /**
     * Determine whether the user can view any medical records.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('doctor')
            && $user->doctor !== null
            && $user->doctor->is_active;
    }

    /**
     * Determine whether the user can view the medical record.
     */
    public function view(User $user, MedicalRecord $medicalRecord): bool
    {
        $doctor = $user->doctor;

        return $user->hasRole('doctor')
            && $doctor !== null
            && $doctor->is_active
            && $medicalRecord->registration?->doctor_id === $doctor->id;
    }

    /**
     * Determine whether the user can create medical records.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('doctor')
            && $user->doctor !== null
            && $user->doctor->is_active;
    }

    /**
     * Saved medical records are immutable through the normal workflow.
     */
    public function update(User $user, MedicalRecord $medicalRecord): bool
    {
        return false;
    }

    public function delete(User $user, MedicalRecord $medicalRecord): bool
    {
        return false;
    }

    public function restore(User $user, MedicalRecord $medicalRecord): bool
    {
        return false;
    }

    public function forceDelete(User $user, MedicalRecord $medicalRecord): bool
    {
        return false;
    }
}
