<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.allow_indexing', true);
        $this->migrator->add('seo.og_image');
        $this->migrator->add('seo.google_site_verification');
        $this->migrator->add('seo.bing_site_verification');
    }
};
