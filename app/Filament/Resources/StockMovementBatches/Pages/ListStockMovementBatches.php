<?php

namespace App\Filament\Resources\StockMovementBatches\Pages;

use App\Filament\Resources\StockMovementBatches\StockMovementBatchResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

class ListStockMovementBatches extends ListRecords
{
    protected static string $resource = StockMovementBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importAllWarehouses')
                ->label('Importa movimenti (tutti i magazzini)')
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->action(function (): void {
                    Artisan::call('stock-movements:import-oracle');
                    Notification::make()
                        ->title('Import completato')
                        ->body(trim(Artisan::output()) ?: 'Operazione completata.')
                        ->success()
                        ->send();
                }),
        ];
    }
}