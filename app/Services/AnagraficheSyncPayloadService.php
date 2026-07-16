<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Warehouse;

class AnagraficheSyncPayloadService
{
    public function buildPayload(): array
    {
        $warehouses = Warehouse::query()
            ->orderBy('code')
            ->get()
            ->map(fn (Warehouse $w) => [
                'code' => (string) $w->code,
                'name' => $w->name,
            ])
            ->values()
            ->all();

        $stores = Store::query()
            ->with('warehouse:id,code')
            ->orderBy('name')
            ->get()
            ->map(fn (Store $s) => [
                'name' => $s->name,
                'address' => $s->address,
                'street_number' => $s->street_number,
                'zip' => $s->zip,
                'city' => $s->city,
                'province' => $s->province,
                'warehouse_code' => $s->warehouse?->code,
                'is_headquarter' => (bool) $s->is_headquarter,
                'ignore_inbound_movements' => (bool) $s->ignore_inbound_movements,
                'store_type' => $s->store_type,
            ])
            ->values()
            ->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'warehouses' => $warehouses,
            'stores' => $stores,
        ];
    }
}