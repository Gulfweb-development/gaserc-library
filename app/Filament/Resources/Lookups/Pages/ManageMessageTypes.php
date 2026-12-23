<?php

namespace App\Filament\Resources\Lookups\Pages;

use App\Filament\Resources\Lookups\MessageTypeResource;
use Filament\Resources\Pages\ManageRecords;

class ManageMessageTypes extends ManageRecords
{
    protected static string $resource = MessageTypeResource::class;
}
