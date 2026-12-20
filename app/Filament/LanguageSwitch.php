<?php

namespace App\Filament;

use BezhanSalleh\LanguageSwitch\LanguageSwitch as BaseLanguageSwitch;

/**
 * The package rejects flag URLs whose host has an underscore (e.g. filament_template.test),
 * because filter_var() does. The flags are set in our own code, so that check is dropped.
 */
class LanguageSwitch extends BaseLanguageSwitch
{
    public function getFlags(): array
    {
        return (array) $this->evaluate($this->flags);
    }
}
