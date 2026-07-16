<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Store extends Model
{
    protected $fillable = [
        'name',
        'address',
        'street_number',
        'zip',
        'city',
        'province',
        'warehouse_id',
        'is_headquarter',
        'ignore_inbound_movements',
        'store_type',
    ];

    protected $casts = [
        'is_headquarter' => 'boolean',
        'ignore_inbound_movements' => 'boolean',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}