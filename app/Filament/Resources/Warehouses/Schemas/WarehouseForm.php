<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WarehouseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Codice')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),

            TextInput::make('name')
                ->label('Nome magazzino')
                ->required()
                ->maxLength(255),
        ]);
    }
}