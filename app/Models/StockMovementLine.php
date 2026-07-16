<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovementLine extends Model
{
    protected $fillable = [
        'batch_id',
        'movement_type',
        'warehouse_code',
        'store_id',
        'sku',
        'modello',
        'tessuto',
        'trattamento',
        'colore',
        'taglia',
        'list_price',
        'quantity',
        'external_id',
    ];

    protected $casts = [
        'sku' => 'integer',
        'list_price' => 'decimal:2',
        'quantity' => 'decimal:3',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockMovementBatch::class, 'batch_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}