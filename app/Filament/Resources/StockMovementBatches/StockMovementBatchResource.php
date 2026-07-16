<?php

namespace App\Filament\Resources\StockMovementBatches;

use App\Filament\Resources\StockMovementBatches\Pages\ListStockMovementBatches;
use App\Filament\Resources\StockMovementBatches\Pages\ViewStockMovementBatch;
use App\Filament\Resources\StockMovementBatches\RelationManagers\LinesRelationManager;
use App\Filament\Resources\StockMovementBatches\Schemas\StockMovementBatchForm;
use App\Filament\Resources\StockMovementBatches\Tables\StockMovementBatchesTable;
use App\Models\StockMovementBatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class StockMovementBatchResource extends Resource
{
    protected static ?string $model = StockMovementBatch::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'Movimenti (Batch)';

    public static function form(Schema $schema): Schema
    {
        return StockMovementBatchForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockMovementBatchesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockMovementBatches::route('/'),
            'view' => ViewStockMovementBatch::route('/{record}'),
        ];
    }
}