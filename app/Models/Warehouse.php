<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Warehouse extends Model
{
    protected $fillable = [
        'code',
        'name',
    ];

    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }
}