<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Icd10ImportSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/icd10_codes.csv');

        if (! is_file($path)) {
            throw new RuntimeException(
                "ICD-10 CSV file not found: {$path}"
            );
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException(
                "Unable to open ICD-10 CSV file: {$path}"
            );
        }

        $imported = 0;
        $rowNumber = 1;
        $now = now();

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');

            if ($header === false) {
                throw new RuntimeException('ICD-10 CSV file is empty.');
            }

            // Remove UTF-8 BOM if present.
            $header[0] = preg_replace(
                '/^\xEF\xBB\xBF/',
                '',
                $header[0]
            );

            $header = array_map(
                fn ($column) => strtoupper(trim($column)),
                $header
            );

            if ($header !== ['CODE', 'DISPLAY', 'VERSION']) {
                throw new RuntimeException(
                    'Invalid ICD-10 CSV header. Expected: CODE,DISPLAY,VERSION.'
                );
            }

            DB::transaction(function () use (
                $handle,
                &$imported,
                &$rowNumber,
                $now
            ) {
                $batch = [];

                while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    $rowNumber++;

                    // Ignore completely empty rows.
                    if ($row === [null] || $row === []) {
                        continue;
                    }

                    if (count($row) < 3) {
                        throw new RuntimeException(
                            "Invalid CSV data at row {$rowNumber}."
                        );
                    }

                    $code = trim($row[0] ?? '');
                    $name = trim($row[1] ?? '');

                    if ($code === '' || $name === '') {
                        throw new RuntimeException(
                            "Missing ICD-10 code or name at row {$rowNumber}."
                        );
                    }

                    $batch[] = [
                        'code' => $code,
                        'name' => $name,
                        'description' => null,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($batch) >= 1000) {
                        $this->upsertBatch($batch);
                        $imported += count($batch);
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    $this->upsertBatch($batch);
                    $imported += count($batch);
                }
            });

            $this->command?->info(
                "Successfully imported or updated {$imported} ICD-10 codes."
            );
        } finally {
            fclose($handle);
        }
    }

    private function upsertBatch(array $batch): void
    {
        DB::table('icd10_codes')->upsert(
            $batch,
            ['code'],
            ['name', 'description', 'updated_at']
        );
    }
}
