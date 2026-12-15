<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('midtrans_cancel_requested_at')
                ->nullable();

            $table->unsignedTinyInteger('midtrans_cancel_attempts')
                ->default(0);

            $table->timestamp('midtrans_cancel_last_attempt_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'midtrans_cancel_requested_at',
                'midtrans_cancel_attempts',
                'midtrans_cancel_last_attempt_at',
            ]);
        });
    }
};
