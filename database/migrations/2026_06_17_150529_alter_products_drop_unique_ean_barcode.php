<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // i nomi potrebbero essere questi; se diversi, vedi query sotto
            $table->dropUnique('products_ean_unique');
            $table->dropUnique('products_barcode_unique');

            $table->index('ean');
            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_ean_index');
            $table->dropIndex('products_barcode_index');

            $table->unique('ean');
            $table->unique('barcode');
        });
    }
};