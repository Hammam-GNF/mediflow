<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Medical records must not be deleted when their registration is deleted.
        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropForeign(['registration_id']);

            $table->foreign('registration_id')
                ->references('id')
                ->on('registrations')
                ->restrictOnDelete();

            $table->dropSoftDeletes();
        });

        // Preserve diagnosis history and prevent deleting referenced ICD-10 codes.
        Schema::table('medical_record_icd10_codes', function (Blueprint $table) {
            $table->dropForeign(['medical_record_id']);
            $table->dropForeign(['icd10_code_id']);

            $table->foreign('medical_record_id')
                ->references('id')
                ->on('medical_records')
                ->restrictOnDelete();

            $table->foreign('icd10_code_id')
                ->references('id')
                ->on('icd10_codes')
                ->restrictOnDelete();
        });

        // A prescription cannot be deleted through deletion of its medical record.
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['medical_record_id']);

            $table->foreign('medical_record_id')
                ->references('id')
                ->on('medical_records')
                ->restrictOnDelete();
        });

        // Prescription items must remain attached to their prescription.
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->dropForeign(['prescription_id']);

            $table->foreign('prescription_id')
                ->references('id')
                ->on('prescriptions')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore the original soft-delete column.
        Schema::table('medical_records', function (Blueprint $table) {
            $table->softDeletes();

            $table->dropForeign(['registration_id']);

            $table->foreign('registration_id')
                ->references('id')
                ->on('registrations')
                ->cascadeOnDelete();
        });

        Schema::table('medical_record_icd10_codes', function (Blueprint $table) {
            $table->dropForeign(['medical_record_id']);
            $table->dropForeign(['icd10_code_id']);

            $table->foreign('medical_record_id')
                ->references('id')
                ->on('medical_records')
                ->cascadeOnDelete();

            $table->foreign('icd10_code_id')
                ->references('id')
                ->on('icd10_codes')
                ->cascadeOnDelete();
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['medical_record_id']);

            $table->foreign('medical_record_id')
                ->references('id')
                ->on('medical_records')
                ->cascadeOnDelete();
        });

        Schema::table('prescription_items', function (Blueprint $table) {
            $table->dropForeign(['prescription_id']);

            $table->foreign('prescription_id')
                ->references('id')
                ->on('prescriptions')
                ->cascadeOnDelete();
        });
    }
};
