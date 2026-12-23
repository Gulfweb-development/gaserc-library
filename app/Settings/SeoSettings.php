<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SeoSettings extends Settings
{
    public bool $allow_indexing;

    public ?string $og_image;

    public ?string $google_site_verification;

    public ?string $bing_site_verification;

    public ?string $robots_extra;

    public ?string $head_code;

    public ?string $body_code;

    public static function group(): string
    {
        return 'seo';
    }

    public function robotsTxt(): string
    {
        $rules = "User-agent: *\n".($this->allow_indexing ? 'Disallow: /admin' : 'Disallow: /')."\n";

        return filled($this->robots_extra) ? $rules."\n".trim(str_replace("\r\n", "\n", $this->robots_extra))."\n" : $rules;
    }
}
