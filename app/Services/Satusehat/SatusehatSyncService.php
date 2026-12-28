<?php

namespace App\Services\Satusehat;

use App\Models\Registration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SatusehatSyncService
{
    private const LOCK_TTL = 900;

    public function __construct(
        private SatusehatEncounterService $encounterService,
        private SatusehatBundleService $bundleService,
    ) {
    }

    public function sync(Registration $registration): array
    {
        $lock = Cache::lock(
            "satusehat:registration:{$registration->id}",
            self::LOCK_TTL
        );

        if (! $lock->get()) {
            return [
                'status' => 'in_progress',
            ];
        }

        try {
            $registration->refresh();

            if ($registration->satusehat_sync_status === 'success') {
                return [
                    'status' => 'already_synced',
                ];
            }

            $registration->update([
                'satusehat_sync_status' => 'pending',
                'satusehat_synced_at' => null,
                'satusehat_error_message' => null,
            ]);

            try {
                // Stage 1: Create or reuse Encounter.
                $this->encounterService->sync(
                    $registration->fresh()
                );

                // Stage 2: Synchronize clinical resources.
                $this->bundleService->sync(
                    $registration->fresh()
                );

                $registration->refresh();

                $registration->update([
                    'satusehat_sync_status' => 'success',
                    'satusehat_synced_at' => now(),
                    'satusehat_error_message' => null,
                ]);

                return [
                    'status' => 'success',
                ];
            } catch (Throwable $exception) {
                $registration->refresh();

                $registration->update([
                    'satusehat_sync_status' => 'failed',
                    'satusehat_synced_at' => null,
                    'satusehat_error_message' =>
                        'Sinkronisasi SATUSEHAT gagal. Periksa log untuk detail.',
                ]);

                Log::error(
                    'SATUSEHAT registration synchronization failed.',
                    [
                        'registration_id' => $registration->id,
                        'exception' => $exception::class,
                    ]
                );

                throw $exception;
            }
        } finally {
            $lock->release();
        }
    }
}
