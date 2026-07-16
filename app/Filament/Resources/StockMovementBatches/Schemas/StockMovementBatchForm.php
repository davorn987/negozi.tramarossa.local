<?php

namespace App\Filament\Resources\StockMovementBatches\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;

class StockMovementBatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Placeholder::make('movement_date')
                ->label('Data')
                ->content(fn ($record) => optional($record->movement_date)?->format('d/m/Y')),

            Placeholder::make('receiver_warehouse_code')
                ->label('Magazzino ricevente')
                ->content(fn ($record) => $record->receiver_warehouse_code),

            Placeholder::make('status')
                ->label('Stato')
                ->content(fn ($record) => $record->status),

            Placeholder::make('lines_count')
                ->label('Righe')
                ->content(fn ($record) => (string) $record->lines_count),

            Placeholder::make('total_quantity')
                ->label('Q.tà Totale')
                ->content(fn ($record) => number_format((float) $record->total_quantity, 3, ',', '.')),
        ]);
    }
}