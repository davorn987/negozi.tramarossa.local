<?php

namespace App\Filament\Resources\StockMovementBatches\Tables;

use App\Filament\Resources\StockMovementBatches\StockMovementBatchResource;
use Filament\Tables;
use Filament\Tables\Table;

class StockMovementBatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('movement_date', 'desc')
            ->recordUrl(fn ($record) => StockMovementBatchResource::getUrl('view', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('movement_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('receiver_warehouse_code')
                    ->label('Magazzino ricevente')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Stato')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'imported' => 'gray',
                        'transmitted' => 'info',
                        'received' => 'warning',
                        'synced' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('lines_count')
                    ->label('Righe')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_quantity')
                    ->label('Q.tà Tot')
                    ->numeric(decimalPlaces: 3)
                    ->sortable(),

                Tables\Columns\TextColumn::make('transmitted_at')
                    ->label('Trasmesso')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('received_at')
                    ->label('Ricevuto')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('synced_at')
                    ->label('Sync Easyfatt')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->toggleable(),
            ]);
    }
}