<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movement_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('batch_id')
                ->constrained('stock_movement_batches')
                ->cascadeOnDelete();

            $table->string('movement_type', 20)->index();   // CF, CTM...
            $table->string('warehouse_code', 50)->index();  // TR-VI, TR-TV...
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();

            $table->unsignedBigInteger('sku')->index();     // G22_KEY
            $table->string('modello')->nullable()->index();
            $table->string('tessuto')->nullable();
            $table->string('trattamento')->nullable();
            $table->string('colore')->nullable();
            $table->string('taglia', 20)->nullable()->index();

            $table->decimal('list_price', 12, 2)->nullable();
            $table->decimal('quantity', 12, 3)->default(0);

            $table->string('external_id', 64)->unique(); // hash riga idempotente
            $table->timestamps();

            $table->index(['batch_id', 'warehouse_code']);
            $table->index(['batch_id', 'movement_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movement_lines');
    }
};