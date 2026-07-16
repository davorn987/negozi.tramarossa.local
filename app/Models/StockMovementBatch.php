<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockMovementBatch extends Model
{
    public const STATUS_IMPORTED = 'imported';
    public const STATUS_TRANSMITTED = 'transmitted';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_SYNCED = 'synced';

    protected $fillable = [
        'movement_date',
        'receiver_warehouse_code',
        'status',
        'external_id',
        'lines_count',
        'total_quantity',
        'transmitted_at',
        'received_at',
        'synced_at',
        'online_reference',
    ];

    protected $casts = [
        'movement_date' => 'date',
        'total_quantity' => 'decimal:3',
        'transmitted_at' => 'datetime',
        'received_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(StockMovementLine::class, 'batch_id');
    }
}