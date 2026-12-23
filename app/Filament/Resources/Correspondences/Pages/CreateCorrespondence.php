<?php

namespace App\Filament\Resources\Correspondences\Pages;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCorrespondence extends CreateRecord
{
    protected static string $resource = CorrespondenceResource::class;

    // Go to the edit page so attachments can be added right away.
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
