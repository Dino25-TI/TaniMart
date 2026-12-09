<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('payment_due_at')->nullable()->index();
            $table->timestamp('delivered_at')->nullable();
            $table->string('delivery_proof_path')->nullable();
            $table->string('delivery_proof_mime', 32)->nullable();
            $table->foreignId('delivery_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('seller_withdrawals', function (Blueprint $table) {
            $table->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
        });
        Schema::table('seller_verifications', function (Blueprint $table) {
            $table->boolean('is_account_change')->default(false);
        });
        Schema::create('order_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 24)->default('pending');
            $table->string('evidence_path');
            $table->string('evidence_mime', 32);
            $table->string('return_tracking', 100)->nullable();
            $table->timestamp('return_received_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('marketplace_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 160);
            $table->string('message');
            $table->string('path');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'event_key']);
        });
        Schema::create('seller_balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('event_key', 160);
            $table->string('description');
            $table->bigInteger('held_delta')->default(0);
            $table->bigInteger('available_delta')->default(0);
            $table->bigInteger('pending_delta')->default(0);
            $table->boolean('is_sandbox');
            $table->timestamps();
            $table->unique(['seller_id', 'event_key', 'is_sandbox'], 'balance_entry_event_unique');
        });
        Schema::create('marketplace_audit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject');
            $table->unsignedBigInteger('subject_id');
            $table->string('action');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_audit_entries');
        Schema::dropIfExists('seller_balance_entries');
        Schema::dropIfExists('marketplace_notices');
        Schema::dropIfExists('order_complaints');
        Schema::table('seller_verifications', fn (Blueprint $table) => $table->dropColumn('is_account_change'));
        Schema::table('seller_withdrawals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('claimed_by');
            $table->dropColumn('claimed_at');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_confirmed_by');
            $table->dropColumn(['payment_due_at', 'delivered_at', 'delivery_proof_path', 'delivery_proof_mime']);
        });
    }
};
