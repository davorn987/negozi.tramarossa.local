<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductsInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Anagrafica prodotto')
                ->schema([
                    TextEntry::make('sku')->label('SKU'),
                    TextEntry::make('ean')->label('EAN'),
                    TextEntry::make('barcode')->label('Barcode'),
                    TextEntry::make('genere'),
                    TextEntry::make('tipologia'),
                    TextEntry::make('tipo_modello')->label('Tipo modello'),
                    TextEntry::make('modello'),
                    TextEntry::make('tessuto'),
                    TextEntry::make('cod_tessuto')->label('Cod tessuto'),
                    TextEntry::make('trattamento'),
                    TextEntry::make('colore'),
                    TextEntry::make('taglia'),
                    TextEntry::make('source_updated_at')->label('Aggiornato sorgente')->dateTime('d/m/Y H:i'),
                    TextEntry::make('updated_at')->label('Aggiornato app')->dateTime('d/m/Y H:i'),
                ])
                ->columns(3),
        ]);
    }
}