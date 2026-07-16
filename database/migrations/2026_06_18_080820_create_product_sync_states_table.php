<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_sync_states', function (Blueprint $table) {
            $table->string('sku', 64)->primary();
            $table->char('last_sent_hash', 64)->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->unsignedInteger('send_attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sync_states');
    }
};