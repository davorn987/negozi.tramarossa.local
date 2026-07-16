<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->boolean('ignore_inbound_movements')
                ->default(false)
                ->after('is_headquarter');

            $table->string('store_type', 20)
                ->nullable()
                ->after('ignore_inbound_movements'); // null|store|factory
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'ignore_inbound_movements',
                'store_type',
            ]);
        });
    }
};