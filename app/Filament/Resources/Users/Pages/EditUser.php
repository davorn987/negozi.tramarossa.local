<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $selected = $data['roles'] ?? [];

        $adminSelected = Role::query()
            ->whereIn('id', $selected)
            ->orWhereIn('name', $selected)
            ->where('name', 'admin')
            ->exists();

        $data['is_admin'] = $adminSelected;

        return $data;
    }
}