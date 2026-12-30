<?php

namespace App\Services\Medication;

use App\Models\Medication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MedicationService
{
    public function __construct(
        private MedicationCodeService $codeService,
    ) {
    }

    public function create(
        array $attributes,
        int $initialStock,
        ?int $userId
    ): Medication {
        if ($initialStock < 0) {
            throw ValidationException::withMessages([
                'initial_stock' => 'Initial stock cannot be negative.',
            ]);
        }

        return DB::transaction(function () use (
            $attributes,
            $initialStock,
            $userId
        ) {
            $medication = $this->codeService->create($attributes);

            $medication->stock()->create([
                'current_stock' => $initialStock,
            ]);

            if ($initialStock > 0) {
                $medication->stockMovements()->create([
                    'type' => 'in',
                    'quantity' => $initialStock,
                    'notes' => 'Initial stock',
                    'user_id' => $userId,
                ]);
            }

            activity()
                ->causedBy(
                    $userId ? User::find($userId) : null
                )
                ->performedOn($medication)
                ->event('medication_created')
                ->log(
                    "Medication created with initial stock: {$initialStock}"
                );

            return $medication;
        }, 3);
    }

    public function adjustStock(
        Medication $medication,
        string $type,
        int $quantity,
        ?string $notes,
        ?int $userId
    ): void {
        if (! in_array($type, ['in', 'out'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Invalid stock adjustment type.',
            ]);
        }

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be greater than zero.',
            ]);
        }

        DB::transaction(function () use (
            $medication,
            $type,
            $quantity,
            $notes,
            $userId
        ) {
            $stock = $medication->stock()
                ->lockForUpdate()
                ->first();

            if ($stock === null) {
                throw new RuntimeException(
                    'Medication stock record is missing.'
                );
            }

            if (
                $type === 'out'
                && $stock->current_stock < $quantity
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock.',
                ]);
            }

            if ($type === 'in') {
                $stock->increment('current_stock', $quantity);
            } else {
                $stock->decrement('current_stock', $quantity);
            }

            $medication->stockMovements()->create([
                'type' => $type,
                'quantity' => $quantity,
                'notes' => $notes,
                'user_id' => $userId,
            ]);

            $action = $type === 'in'
                ? 'increased'
                : 'decreased';

            activity()
                ->causedBy(
                    $userId ? User::find($userId) : null
                )
                ->performedOn($medication)
                ->event('medication_stock_adjusted')
                ->log(
                    "Medication stock {$action} by {$quantity}"
                );
        }, 3);
    }
}
