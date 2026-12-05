<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel pembayaran Midtrans.
     */
    public function up(): void
    {
        Schema::create('midtrans_payments', function (Blueprint $table) {

            $table->id();

            // Relasi dengan tabel orders.
            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->cascadeOnDelete();

            // Nomor pesanan TaniMart.
            $table->string('order_number')->unique();

            // Nominal pembayaran.
            $table->unsignedBigInteger('gross_amount');

            // Token popup Midtrans Snap.
            $table->text('snap_token')->nullable();

            // Status transaksi Midtrans.
            $table->string('transaction_status')
                ->default('not_started');

            // ID transaksi dari Midtrans.
            $table->string('gateway_transaction_id')
                ->nullable();

            // Waktu pembayaran berhasil.
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Membatalkan pembuatan tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('midtrans_payments');
    }
};
