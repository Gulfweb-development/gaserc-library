<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/** Lookups store `name` (Arabic) and optional `name_en`; `label` is the one to show in the current language. */
trait HasLocalizedName
{
    use HasTranslatedFields;

    public function localizedName(): ?string
    {
        return $this->localized('name');
    }

    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->localizedName());
    }
}
