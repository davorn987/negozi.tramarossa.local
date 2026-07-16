<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            // PK business
            $table->string('sku', 64)->primary();

            // Unici
            $table->string('ean', 32)->unique();
            $table->string('barcode', 64)->unique();

            // Anagrafica
            $table->string('genere', 50)->nullable();
            $table->string('tipologia', 80)->nullable();
            $table->string('tipo_modello', 80)->nullable();
            $table->string('modello', 120)->nullable();
            $table->string('tessuto', 120)->nullable();
            $table->string('cod_tessuto', 50)->nullable();
            $table->string('trattamento', 120)->nullable();
            $table->string('colore', 80)->nullable();
            $table->string('taglia', 30)->nullable();

            // Metadata sync
            $table->timestamp('source_updated_at')->nullable();
            $table->char('payload_hash', 64)->nullable();

            $table->timestamps();

            // Indici
            $table->index('updated_at');
            $table->index('source_updated_at');
            $table->index(['genere', 'tipologia']);
            $table->index(['modello', 'colore', 'taglia'], 'ix_products_modello_colore_taglia');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};