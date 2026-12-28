<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_key', 100)->unique();
            $table->unsignedBigInteger('current_value')->default(0);
            $table->timestamps();
        });

        $now = now();

        $lastRegistrationNumber = 0;

        DB::table('registrations')
            ->select('registration_number')
            ->orderBy('id')
            ->chunk(500, function ($registrations) use (&$lastRegistrationNumber) {
                foreach ($registrations as $registration) {
                    if (
                        preg_match(
                            '/^REG-(\d+)$/',
                            $registration->registration_number,
                            $matches
                        )
                    ) {
                        $lastRegistrationNumber = max(
                            $lastRegistrationNumber,
                            (int) $matches[1]
                        );
                    }
                }
            });

        if ($lastRegistrationNumber > 0) {
            DB::table('number_sequences')->insert([
                'sequence_key' => 'registration',
                'current_value' => $lastRegistrationNumber,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $queueSequences = [];

        DB::table('queues')
            ->select(['queue_number', 'queue_date'])
            ->orderBy('id')
            ->chunk(500, function ($queues) use (&$queueSequences) {
                foreach ($queues as $queue) {
                    if (
                        ! preg_match(
                            '/^Q(\d{8})-(\d+)$/',
                            $queue->queue_number,
                            $matches
                        )
                    ) {
                        continue;
                    }

                    $dateKey = $matches[1];
                    $number = (int) $matches[2];

                    $queueSequences[$dateKey] = max(
                        $queueSequences[$dateKey] ?? 0,
                        $number
                    );
                }
            });

        foreach ($queueSequences as $dateKey => $lastNumber) {
            DB::table('number_sequences')->insert([
                'sequence_key' => 'queue:' . $dateKey,
                'current_value' => $lastNumber,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
