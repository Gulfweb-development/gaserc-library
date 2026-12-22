<?php

namespace App\Models\Concerns;

/** Fields stored as `x` (Arabic) and optional `x_en`: shows English in the English UI, else Arabic. */
trait HasTranslatedFields
{
    public function localized(string $attribute): ?string
    {
        return app()->getLocale() === 'en' && filled($this->{$attribute.'_en'}) ? $this->{$attribute.'_en'} : $this->{$attribute};
    }
}
