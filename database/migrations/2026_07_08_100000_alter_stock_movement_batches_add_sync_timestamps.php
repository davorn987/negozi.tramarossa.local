<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movement_batches', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_movement_batches', 'transmitted_at')) {
                $table->timestamp('transmitted_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('stock_movement_batches', 'received_at')) {
                $table->timestamp('received_at')->nullable()->after('transmitted_at');
            }

            if (! Schema::hasColumn('stock_movement_batches', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('received_at');
            }

            if (! Schema::hasColumn('stock_movement_batches', 'online_reference')) {
                $table->string('online_reference', 100)->nullable()->after('synced_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movement_batches', function (Blueprint $table) {
            $toDrop = [];

            foreach (['transmitted_at', 'received_at', 'synced_at', 'online_reference'] as $col) {
                if (Schema::hasColumn('stock_movement_batches', $col)) {
                    $toDrop[] = $col;
                }
            }

            if (! empty($toDrop)) {
                $table->dropColumn($toDrop);
            }
        });
    }
};