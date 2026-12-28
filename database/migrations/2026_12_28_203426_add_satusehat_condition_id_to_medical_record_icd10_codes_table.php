<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_record_icd10_codes', function (Blueprint $table) {
            $table->string('satusehat_condition_id')
                ->nullable()
                ->after('diagnosis_type');
        });
    }

    public function down(): void
    {
        Schema::table('medical_record_icd10_codes', function (Blueprint $table) {
            $table->dropColumn('satusehat_condition_id');
        });
    }
};
