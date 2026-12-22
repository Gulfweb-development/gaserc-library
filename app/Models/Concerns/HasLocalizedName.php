<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/** Lookups store `name` (Arabic) and optional `name_en`; `label` is the one to show in the current language. */
trait HasLocalizedName
{
    public function localizedName(): ?string
    {
        return app()->getLocale() === 'en' && filled($this->name_en) ? $this->name_en : $this->name;
    }

    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->localizedName());
    }
}
