<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('refunded_amount', 15, 2)
                ->nullable()
                ->after('refunded_at');

            $table->text('refund_reason')
                ->nullable()
                ->after('refunded_amount');

            $table->index(
                ['invoice_id', 'status'],
                'payments_invoice_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_invoice_status_index');
            $table->dropColumn([
                'refunded_amount',
                'refund_reason',
            ]);
        });
    }
};
