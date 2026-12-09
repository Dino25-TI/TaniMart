<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('midtrans_payments', function (Blueprint $table) {
            $table->boolean('is_production')->default(false);
        });
        Schema::create('seller_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->uuid('request_key')->unique();
            $table->unsignedBigInteger('amount');
            $table->text('bank_name');
            $table->text('account_holder');
            $table->text('account_number');
            $table->string('status', 16)->default('pending');
            $table->string('reference', 100)->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_mime', 32)->nullable();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_sandbox');
            $table->timestamps();
            $table->index(['seller_id', 'is_sandbox', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_withdrawals');
        Schema::table('midtrans_payments', fn (Blueprint $table) => $table->dropColumn('is_production'));
    }
};
