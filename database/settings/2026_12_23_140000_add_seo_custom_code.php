<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.robots_extra');
        $this->migrator->add('seo.head_code');
        $this->migrator->add('seo.body_code');
    }
};
