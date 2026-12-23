<?php

use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\MailSettings;
use App\Settings\SeoSettings;

function setting($key, $default = null)
{
    try {
        $keys = explode('.', $key);

        switch ($keys[0]) {
            case 'general':
                $class = GeneralSettings::class;
                break;
            case 'contact':
                $class = ContactSettings::class;
                break;
            case 'mail':
                $class = MailSettings::class;
                break;
            case 'seo':
                $class = SeoSettings::class;
                break;
            default:
                return $default;
        }

        return app($class)->{$keys[1]} ?? $default;
    } catch (Throwable $th) {
        return $default;
    }
}
