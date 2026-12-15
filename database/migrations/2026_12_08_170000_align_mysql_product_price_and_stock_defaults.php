<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $columns = collect(Schema::getColumns('products'))->keyBy('name');
        $priceNeedsWidening = $columns['price']['type'] !== 'bigint unsigned';
        $stockNeedsDefault = (string) $columns['stock']['default'] !== '0';

        if (!$priceNeedsWidening && !$stockNeedsDefault) {
            return;
        }

        Schema::table('products', function (Blueprint $table) use ($priceNeedsWidening, $stockNeedsDefault) {
            if ($priceNeedsWidening) {
                $table->unsignedBigInteger('price')->change();
            }

            if ($stockNeedsDefault) {
                $table->unsignedInteger('stock')->default(0)->change();
            }
        });
    }

    public function down(): void
    {
        // Environments had different definitions before this migration.
        // Preserve widened prices to avoid losing data on rollback.
    }
};
