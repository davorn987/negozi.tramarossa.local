<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();

            $table->string('name'); // es. Tramarossa Costabissara
            $table->string('address')->nullable();
            $table->string('street_number', 20)->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('province', 10)->nullable();

            // 1:1 -> ogni warehouse può essere assegnato a un solo store
            $table->foreignId('warehouse_id')
                ->nullable()
                ->unique()
                ->constrained('warehouses')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};