<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

// Multi-line values (address, phones, hours) are shown one line per row in the library footer.
class ContactSettings extends Settings
{
    public ?string $email;

    public ?string $phones;

    public ?string $whatsapp;

    public ?string $address_ar;

    public ?string $address_en;

    public ?string $hours_ar;

    public ?string $hours_en;

    public static function group(): string
    {
        return 'contact';
    }

    /** "address" or "hours" in the current UI language, falling back to the other language; split into lines. */
    public function lines(string $field): array
    {
        [$first, $second] = app()->getLocale() === 'ar' ? ['ar', 'en'] : ['en', 'ar'];
        $text = $this->{"{$field}_{$first}"} ?: $this->{"{$field}_{$second}"};

        return self::split($text);
    }

    public static function split(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u',(string) $text))));
    }
}
