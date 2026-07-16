<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')->label('SKU')->searchable()->sortable(),
                TextColumn::make('ean')->label('EAN')->searchable()->sortable()->toggleable(),
                TextColumn::make('barcode')->label('Barcode')->searchable()->toggleable(),

                TextColumn::make('genere')->sortable()->toggleable(),
                TextColumn::make('tipologia')->sortable()->searchable()->toggleable(),
                TextColumn::make('tipo_modello')->label('Tipo modello')->sortable()->toggleable(),
                TextColumn::make('modello')->sortable()->searchable(),
                TextColumn::make('tessuto')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('cod_tessuto')->label('Cod tessuto')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('trattamento')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('colore')->sortable()->searchable(),
                TextColumn::make('taglia')->sortable()->searchable(),

                TextColumn::make('source_updated_at')->label('Agg. sorgente')->dateTime('d/m/Y H:i')->sortable()->toggleable(),
                TextColumn::make('updated_at')->label('Agg. app')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('genere')
                    ->options(fn () => Product::query()->whereNotNull('genere')->distinct()->orderBy('genere')->pluck('genere', 'genere')->toArray()),
                SelectFilter::make('tipologia')
                    ->options(fn () => Product::query()->whereNotNull('tipologia')->distinct()->orderBy('tipologia')->pluck('tipologia', 'tipologia')->toArray()),
                SelectFilter::make('colore')
                    ->options(fn () => Product::query()->whereNotNull('colore')->distinct()->orderBy('colore')->pluck('colore', 'colore')->toArray()),
                SelectFilter::make('taglia')
                    ->options(fn () => Product::query()->whereNotNull('taglia')->distinct()->orderBy('taglia')->pluck('taglia', 'taglia')->toArray()),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([])
            ->paginated([50, 100, 250])
            ->defaultPaginationPageOption(100);
    }
}