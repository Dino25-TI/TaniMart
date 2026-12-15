<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('refund_attempts')->default(0);
            $table->timestamp('refund_last_attempt_at')->nullable();
            $table->timestamp('refund_submitted_at')->nullable();
            $table->timestamp('refund_completed_at')->nullable();
            $table->string('refund_reference', 100)->nullable();
            $table->string('refund_payment_type', 40)->nullable();
            $table->string('refund_note')->nullable();
            $table->foreignId('refund_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['refund_status', 'refund_last_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['refund_status', 'refund_last_attempt_at']);
            $table->dropConstrainedForeignId('refund_confirmed_by');
            $table->dropColumn([
                'refund_attempts', 'refund_last_attempt_at', 'refund_submitted_at', 'refund_completed_at',
                'refund_reference', 'refund_payment_type', 'refund_note',
            ]);
        });
    }
};
