<?php

namespace App\Filament\Resources\Stores\Schemas;

use App\Models\Warehouse;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class StoreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nome negozio')
                ->required()
                ->maxLength(255),

            TextInput::make('address')
                ->label('Indirizzo')
                ->maxLength(255),

            TextInput::make('street_number')
                ->label('Civico')
                ->maxLength(20),

            TextInput::make('zip')
                ->label('CAP')
                ->maxLength(10),

            TextInput::make('city')
                ->label('Città')
                ->maxLength(255),

            TextInput::make('province')
                ->label('Provincia')
                ->maxLength(10),

            Select::make('warehouse_id')
                ->label('Magazzino assegnato')
                ->options(fn () => Warehouse::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(fn (Warehouse $w) => [$w->id => "{$w->code} - {$w->name}"])
                    ->toArray()
                )
                ->searchable()
                ->preload()
                ->nullable(),

            Toggle::make('is_headquarter')
                ->label('Sede')
                ->helperText('Attiva se questo store rappresenta la sede.')
                ->default(false),

            Toggle::make('ignore_inbound_movements')
                ->label('Ignora movimenti di carico')
                ->helperText('Se attivo, i movimenti in entrata per questo negozio non vengono importati.')
                ->default(false),

            Select::make('store_type')
                ->label('Tipologia negozio')
                ->options([
                    'store' => 'Store',
                    'factory' => 'Factory',
                ])
                ->nullable()
                ->placeholder('Non definita'),
        ]);
    }
}