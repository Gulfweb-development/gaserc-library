<?php

namespace App\Filament\Resources\Lookups;

use App\Filament\Resources\Lookups\Pages\ManageMessageTypes;
use App\Models\MessageType;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class MessageTypeResource extends LookupResource
{
    protected static ?string $model = MessageType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function getPages(): array
    {
        return ['index' => ManageMessageTypes::route('/')];
    }
}
