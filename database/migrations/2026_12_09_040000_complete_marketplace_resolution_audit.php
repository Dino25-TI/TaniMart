<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('marketplace_audit_entries', fn (Blueprint $table) => $table->text('note')->nullable());
        Schema::create('order_complaint_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('order_complaints')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->text('response');
            $table->timestamps();
            $table->unique(['complaint_id', 'seller_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_complaint_responses');
        Schema::table('marketplace_audit_entries', fn (Blueprint $table) => $table->dropColumn('note'));
    }
};
