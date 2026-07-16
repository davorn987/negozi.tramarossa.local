<?php

namespace App\Filament\Resources\StockMovementBatches\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Dettaglio movimenti';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('movement_type')->label('Mov.')->badge(),
                Tables\Columns\TextColumn::make('warehouse_code')->label('Magazzino')->searchable(),
                Tables\Columns\TextColumn::make('store.name')->label('Negozio')->placeholder('-'),
                Tables\Columns\TextColumn::make('sku')->label('SKU')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('modello')->label('Modello')->searchable(),
                Tables\Columns\TextColumn::make('tessuto')->label('Tessuto')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('trattamento')->label('Trattamento')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('colore')->label('Colore')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('taglia')->label('Taglia')->searchable(),
                Tables\Columns\TextColumn::make('list_price')->label('Listino')->money('EUR'),
                Tables\Columns\TextColumn::make('quantity')->label('Q.tà')->numeric(decimalPlaces: 3),
            ]);
    }
}