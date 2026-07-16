<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movement_batches', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movement_batches', 'username')) {
                $table->renameColumn('username', 'receiver_warehouse_code');
            }
        });

        Schema::table('stock_movement_batches', function (Blueprint $table) {
            $table->index('receiver_warehouse_code', 'smb_receiver_warehouse_code_idx');

            // sostituisco unique vecchia (movement_date, username) con nuova
            // se il nome indice differisce nel tuo DB, vedi nota sotto
            try {
                $table->dropUnique('stock_movement_batches_movement_date_username_unique');
            } catch (\Throwable $e) {
                // ignore
            }

            try {
                $table->unique(['movement_date', 'receiver_warehouse_code'], 'smb_date_receiver_wh_unique');
            } catch (\Throwable $e) {
                // ignore
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movement_batches', function (Blueprint $table) {
            try {
                $table->dropUnique('smb_date_receiver_wh_unique');
            } catch (\Throwable $e) {
                // ignore
            }

            try {
                $table->dropIndex('smb_receiver_warehouse_code_idx');
            } catch (\Throwable $e) {
                // ignore
            }
        });

        Schema::table('stock_movement_batches', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movement_batches', 'receiver_warehouse_code')) {
                $table->renameColumn('receiver_warehouse_code', 'username');
            }
        });

        Schema::table('stock_movement_batches', function (Blueprint $table) {
            try {
                $table->unique(['movement_date', 'username'], 'stock_movement_batches_movement_date_username_unique');
            } catch (\Throwable $e) {
                // ignore
            }
        });
    }
};