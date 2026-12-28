<?php

namespace App\Services\Queue;

use App\Models\Queue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueWorkflowService
{
    public function call(Queue $queue, User $actor): Queue
    {
        return DB::transaction(function () use ($queue, $actor) {
            $lockedQueue = Queue::query()
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $registration = $lockedQueue->registration()
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedQueue->status !== 'waiting'
                || $registration->status !== 'registered'
            ) {
                throw ValidationException::withMessages([
                    'queue' => 'Hanya antrean menunggu yang dapat dipanggil.',
                ]);
            }

            $lockedQueue->update([
                'status' => 'called',
            ]);

            activity()
                ->causedBy($actor)
                ->performedOn($lockedQueue)
                ->event('called')
                ->log('Queue called');

            return $lockedQueue->fresh();
        }, 3);
    }

    public function cancel(Queue $queue, User $actor): Queue
    {
        return DB::transaction(function () use ($queue, $actor) {
            $lockedQueue = Queue::query()
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $registration = $lockedQueue->registration()
                ->lockForUpdate()
                ->firstOrFail();

            if (
                ! in_array(
                    $lockedQueue->status,
                    ['waiting', 'called'],
                    true
                )
                || $registration->status !== 'registered'
            ) {
                throw ValidationException::withMessages([
                    'queue' => 'Antrean ini tidak dapat dibatalkan pada tahap proses saat ini.',
                ]);
            }

            $lockedQueue->update([
                'status' => 'cancelled',
            ]);

            $registration->update([
                'status' => 'cancelled',
            ]);

            activity()
                ->causedBy($actor)
                ->performedOn($lockedQueue)
                ->event('cancelled')
                ->log('Queue cancelled');

            return $lockedQueue->fresh();
        }, 3);
    }

    public function start(Queue $queue, User $actor): Queue
    {
        return DB::transaction(function () use ($queue, $actor) {
            $lockedQueue = Queue::query()
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $registration = $lockedQueue->registration()
                ->lockForUpdate()
                ->firstOrFail();

            $doctor = $actor->doctor;

            if (
                $doctor === null
                || ! $doctor->is_active
                || $registration->doctor_id !== $doctor->id
            ) {
                abort(403);
            }

            if (
                $lockedQueue->status !== 'called'
                || $registration->status !== 'registered'
            ) {
                throw ValidationException::withMessages([
                    'queue' => 'Hanya antrean yang sudah dipanggil dan masih terdaftar yang dapat dimulai pemeriksaannya.',
                ]);
            }

            $lockedQueue->update([
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            activity()
                ->causedBy($actor)
                ->performedOn($lockedQueue)
                ->event('started')
                ->log('Examination started');

            return $lockedQueue->fresh();
        }, 3);
    }
}
