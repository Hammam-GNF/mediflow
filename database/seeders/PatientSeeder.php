<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Services\Patient\PatientMrnService;
use Illuminate\Database\Seeder;
use RuntimeException;

class PatientSeeder extends Seeder
{
    public function run(PatientMrnService $mrnService): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'PatientSeeder can only be executed in local or testing environments.'
            );
        }

        $patients = [
            [
                'name' => 'Andi Pratama',
                'nik' => '0000000000000001',
                'gender' => 'male',
                'birth_date' => '1995-04-12',
                'phone' => '080000000001',
                'address' => 'Jl. Melati No. 12',
                'is_active' => true,
            ],
            [
                'name' => 'Siti Rahmawati',
                'nik' => '0000000000000002',
                'gender' => 'female',
                'birth_date' => '1998-08-21',
                'phone' => '080000000002',
                'address' => 'Jl. Kenanga No. 8',
                'is_active' => true,
            ],
            [
                'name' => 'Budi Santoso',
                'nik' => '0000000000000003',
                'gender' => 'male',
                'birth_date' => '1982-01-15',
                'phone' => '080000000003',
                'address' => 'Jl. Anggrek No. 21',
                'is_active' => true,
            ],
            [
                'name' => 'Dewi Anggraini',
                'nik' => '0000000000000004',
                'gender' => 'female',
                'birth_date' => '1990-06-30',
                'phone' => '080000000004',
                'address' => 'Jl. Mawar No. 15',
                'is_active' => true,
            ],
            [
                'name' => 'Rizky Ramadhan',
                'nik' => null,
                'gender' => 'male',
                'birth_date' => '2001-11-09',
                'phone' => '080000000005',
                'address' => 'Jl. Flamboyan No. 4',
                'is_active' => true,
            ],
            [
                'name' => 'Nur Aisyah',
                'nik' => null,
                'gender' => 'female',
                'birth_date' => '1975-03-18',
                'phone' => '080000000006',
                'address' => 'Jl. Cempaka No. 32',
                'is_active' => true,
            ],
            [
                'name' => 'Fajar Hidayat',
                'nik' => '0000000000000007',
                'gender' => 'male',
                'birth_date' => '1988-09-25',
                'phone' => '080000000007',
                'address' => 'Jl. Teratai No. 17',
                'is_active' => true,
            ],
            [
                'name' => 'Rina Marlina',
                'nik' => '0000000000000008',
                'gender' => 'female',
                'birth_date' => '1996-02-14',
                'phone' => null,
                'address' => 'Jl. Dahlia No. 6',
                'is_active' => true,
            ],
            [
                'name' => 'Dimas Saputra',
                'nik' => '0000000000000009',
                'gender' => 'male',
                'birth_date' => '2015-07-07',
                'phone' => null,
                'address' => 'Jl. Melati No. 19',
                'is_active' => true,
            ],
            [
                'name' => 'Putri Amelia',
                'nik' => '0000000000000010',
                'gender' => 'female',
                'birth_date' => '2003-12-03',
                'phone' => '080000000010',
                'address' => 'Jl. Mawar No. 28',
                'is_active' => true,
            ],
            [
                'name' => 'Hendra Wijaya',
                'nik' => '0000000000000011',
                'gender' => 'male',
                'birth_date' => '1965-05-20',
                'phone' => '080000000011',
                'address' => 'Jl. Anggrek No. 10',
                'is_active' => false,
            ],
            [
                'name' => 'Maya Lestari',
                'nik' => '0000000000000012',
                'gender' => 'female',
                'birth_date' => '1993-10-11',
                'phone' => '080000000012',
                'address' => 'Jl. Kenanga No. 23',
                'is_active' => true,
            ],
        ];

        foreach ($patients as $attributes) {
            $query = Patient::withTrashed();

            if ($attributes['nik'] !== null) {
                $query->where('nik', $attributes['nik']);
            } else {
                $query->whereNull('nik')
                    ->where('name', $attributes['name'])
                    ->where('birth_date', $attributes['birth_date'])
                    ->where('gender', $attributes['gender']);
            }

            if ($query->exists()) {
                continue;
            }

            $mrnService->create($attributes);
        }
    }
}
