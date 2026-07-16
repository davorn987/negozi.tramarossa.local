<?php

namespace App\Filament\Resources\Stores\Tables;

use Filament\Tables;
use Filament\Tables\Table;

class StoresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('is_headquarter')
                    ->label('Sede')
                    ->boolean(),

                Tables\Columns\IconColumn::make('ignore_inbound_movements')
                    ->label('Ignora carichi')
                    ->boolean(),

                Tables\Columns\TextColumn::make('store_type')
                    ->label('Tipologia')
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'store' => 'Store',
                        'factory' => 'Factory',
                        default => '-',
                    })
                    ->badge(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Negozio')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('warehouse.code')
                    ->label('Cod. Magazzino')
                    ->placeholder('-')
                    ->sortable(),

                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('Magazzino')
                    ->placeholder('-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('city')
                    ->label('Città')
                    ->placeholder('-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('province')
                    ->label('Prov.')
                    ->placeholder('-'),
            ]);
    }
}