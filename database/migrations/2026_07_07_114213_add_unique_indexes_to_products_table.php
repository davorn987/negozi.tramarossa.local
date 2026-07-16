<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // sku già PK di solito; se non lo è:
            // $table->unique('sku');

            $table->unique('ean');
            $table->unique('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['ean']);
            $table->dropUnique(['barcode']);
            // $table->dropUnique(['sku']);
        });
    }
};