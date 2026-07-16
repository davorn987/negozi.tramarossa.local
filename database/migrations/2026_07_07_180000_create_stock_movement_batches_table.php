<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movement_batches', function (Blueprint $table) {
            $table->id();

            $table->date('movement_date')->index();
            $table->string('username', 100)->index(); // ora: SEDE
            $table->string('status', 20)->default('imported')->index(); // draft|imported|synced
            $table->string('external_id', 64)->unique(); // hash movement_date|username

            $table->unsignedInteger('lines_count')->default(0);
            $table->decimal('total_quantity', 14, 3)->default(0);

            $table->timestamps();

            $table->unique(['movement_date', 'username']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movement_batches');
    }
};