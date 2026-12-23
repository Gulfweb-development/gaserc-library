<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public ?string $website_name;

    public ?string $website_name_ar;

    public ?string $tagline_en;

    public ?string $tagline_ar;

    public ?string $meta_description_en;

    public ?string $meta_description_ar;

    public ?string $logo;

    public ?string $favicon;

    public static function group(): string
    {
        return 'general';
    }
}
