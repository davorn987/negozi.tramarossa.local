<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'sku';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'sku',
        'ean',
        'barcode',
        'genere',
        'tipologia',
        'tipo_modello',
        'modello',
        'tessuto',
        'cod_tessuto',
        'trattamento',
        'colore',
        'taglia',
        'source_updated_at',
        'payload_hash',
    ];

    protected $casts = [
        'source_updated_at' => 'datetime',
    ];
}