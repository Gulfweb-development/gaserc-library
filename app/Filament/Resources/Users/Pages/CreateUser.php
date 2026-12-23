<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    // Accounts an admin creates need no approval.
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['reviewed_at' => now()];
    }
}
