<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['buyer_address', 'refund_bank', 'refund_account_holder', 'refund_account_number'] as $column) {
                $table->text($column)->nullable();
            }
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('refund_proof_path')->nullable();
            $table->string('refund_proof_mime', 32)->nullable();
            $table->text('refund_recipient')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['buyer_address', 'refund_bank', 'refund_account_holder', 'refund_account_number']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['refund_proof_path', 'refund_proof_mime', 'refund_recipient']));
    }
};
