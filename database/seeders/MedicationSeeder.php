<?php

namespace Database\Seeders;

use App\Models\Medication;
use App\Services\Medication\MedicationService;
use Illuminate\Database\Seeder;

class MedicationSeeder extends Seeder
{
    public function run(MedicationService $medicationService): void
    {
        $items = [
            [
                'name' => 'Paracetamol 500mg',
                'unit' => 'Tablet',
                'price' => 1000,
                'stock' => 100,
            ],
            [
                'name' => 'Amoxicillin 500mg',
                'unit' => 'Capsule',
                'price' => 2000,
                'stock' => 50,
            ],
            [
                'name' => 'Vitamin C 500mg',
                'unit' => 'Tablet',
                'price' => 1500,
                'stock' => 75,
            ],
        ];

        foreach ($items as $item) {
            $exists = Medication::query()
                ->where('name', $item['name'])
                ->exists();

            if ($exists) {
                continue;
            }

            $medicationService->create(
                attributes: [
                    'name' => $item['name'],
                    'unit' => $item['unit'],
                    'price' => $item['price'],
                    'is_active' => true,
                ],
                initialStock: $item['stock'],
                userId: null,
            );
        }
    }
}
