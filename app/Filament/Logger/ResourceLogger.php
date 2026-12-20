<?php

namespace App\Filament\Logger;

use Illuminate\Database\Eloquent\Model;
use Jacobtims\FilamentLogger\Loggers\ResourceLogger as BaseResourceLogger;

/**
 * Stores changes as properties.attributes (new) and properties.old (previous), the shape the
 * package's view page and the old/new value filters expect. The base logger only stores new values, flat.
 */
class ResourceLogger extends BaseResourceLogger
{
    public function created(Model $model): void
    {
        $this->logProperties($model, 'Created', ['attributes' => $model->getAttributes()]);
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();

        // Ignore the changes to remember_token
        if (count($changes) === 1 && array_key_exists('remember_token', $changes)) {
            return;
        }

        $this->logProperties($model, 'Updated', [
            'attributes' => $changes,
            // The model's original values are only synced after the "updated" event fires.
            'old' => array_intersect_key($model->getRawOriginal(), $changes),
        ]);
    }

    public function deleted(Model $model): void
    {
        $this->logProperties($model, 'Deleted', ['old' => $model->getAttributes()]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     */
    protected function logProperties(Model $model, string $event, array $properties): void
    {
        $description = $this->getModelName($model).' '.$event;

        if (auth()->check()) {
            $description .= ' by '.$this->getUserName(auth()->user());
        }

        $this->activityLogger()
            ->event($event)
            ->performedOn($model)
            // Hidden attributes (password, remember_token) are dropped from both sets.
            ->withProperties(array_filter(array_map(
                fn (array $values): array => $this->getLoggableAttributes($model, $values),
                $properties,
            )))
            ->log($description);
    }
}
