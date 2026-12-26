<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_code_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('last_number')->default(0);
        });

        $lastNumber = 0;

        $codes = DB::table('doctors')
            ->pluck('doctor_code');

        foreach ($codes as $code) {
            if (preg_match('/^DOC-(\d+)$/', $code, $matches)) {
                $lastNumber = max($lastNumber, (int) $matches[1]);
            }
        }

        DB::table('doctor_code_sequences')->insert([
            'id' => 1,
            'last_number' => $lastNumber,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_code_sequences');
    }
};
