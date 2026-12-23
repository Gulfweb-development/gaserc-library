<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // website_name stays the English title so existing readers keep working.
        $this->migrator->add('general.website_name_ar');
        $this->migrator->add('general.tagline_en');
        $this->migrator->add('general.tagline_ar');
        $this->migrator->add('general.meta_description_en');
        $this->migrator->add('general.meta_description_ar');

        $this->migrator->add('mail.host');
        $this->migrator->add('mail.port');
        $this->migrator->add('mail.encryption');
        $this->migrator->add('mail.username');
        $this->migrator->addEncrypted('mail.password');
        $this->migrator->add('mail.from_address');
        $this->migrator->add('mail.from_name');
    }
};
