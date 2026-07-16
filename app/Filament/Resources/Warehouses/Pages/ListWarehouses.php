<?php

namespace App\Filament\Resources\Warehouses\Pages;

use App\Filament\Resources\Warehouses\WarehouseResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

class ListWarehouses extends ListRecords
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importWarehouses')
                ->label('Importa magazzini')
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->action(function (): void {
                    Artisan::call('warehouses:import-oracle');

                    Notification::make()
                        ->title('Import magazzini completato')
                        ->body(trim(Artisan::output()) ?: 'Operazione completata.')
                        ->success()
                        ->send();
                }),

            CreateAction::make(),
        ];
    }
}