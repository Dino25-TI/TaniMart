<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_transfer_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 20);
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('reference', 100);
            $table->string('reference_hash', 64);
            $table->text('recipient');
            $table->boolean('is_sandbox');
            $table->timestamps();
            $table->unique(['subject', 'subject_id']);
            $table->unique(['is_sandbox', 'reference_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_transfer_receipts');
    }
};
