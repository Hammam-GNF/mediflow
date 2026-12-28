<?php

namespace App\Services\Satusehat;

use App\Models\Registration;

class SatusehatRetryService
{
    public function __construct(
        private SatusehatSyncService $syncService,
    ) {
    }

    public function retry(Registration $registration): array
    {
        return $this->syncService->sync($registration);
    }
}
