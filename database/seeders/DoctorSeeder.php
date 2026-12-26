<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use App\Services\Doctor\DoctorCodeService;
use Illuminate\Database\Seeder;
use RuntimeException;

class DoctorSeeder extends Seeder
{
    public function run(DoctorCodeService $doctorCodeService): void
    {
        $users = User::role('doctor')
            ->whereDoesntHave('doctor', function ($query) {
                $query->withTrashed();
            })
            ->orderBy('id')
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        $polyclinic = Polyclinic::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($polyclinic === null) {
            throw new RuntimeException(
                'An active polyclinic is required to seed doctors.'
            );
        }

        foreach ($users as $user) {
            $doctorCodeService->create([
                'user_id' => $user->id,
                'polyclinic_id' => $polyclinic->id,
                'nik' => null,
                'phone' => null,
                'is_active' => true,
            ]);
        }
    }
}
