<?php

namespace App\Filament\Forms;

use App\Support\AccessLog;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Model;

/** Unit / general-category limit picker for accounts using LimitsCorrespondenceAccess. Empty = no limit. Changes are logged. */
class AccessLimitSelect
{
    public static function make(string $relation, string $label): Select
    {
        return Select::make($relation)
            ->label($label)
            ->helperText(__('Leave empty for no limit.'))
            ->relationship($relation, 'name')
            ->saveRelationshipsUsing(function (Model $record, ?array $state) use ($relation): void {
                $old = $record->{$relation}()->pluck('name');
                $record->{$relation}()->sync($state ?? []);
                AccessLog::changed($record, $relation, $old, $record->{$relation}()->pluck('name'));
            })
            ->multiple()
            ->preload()
            ->searchable();
    }
}
