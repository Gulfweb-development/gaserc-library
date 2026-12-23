<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

// Footer address, phones and work hours become editable (Arabic + English), seeded with the wording the footer had hard-coded.
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->rename('contact.address', 'contact.address_ar');
        $this->migrator->rename('contact.mobile', 'contact.phones');

        $this->migrator->update('contact.address_ar', fn (?string $v) => $v ?: "شارع يوسف إبراهيم الغانم، قطعة 3، الشامية، الكويت\nص.ب 12580 الشامية 71656");
        $this->migrator->add('contact.address_en', "Yousef Ibrahim Al-Ghanim Street, Block 3, Shamiya, Kuwait\nP.O. Box 12580, Shamiya 71656");
        $this->migrator->update('contact.phones', fn (?string $v) => $v ?: "+965 24830428\n+965 24830499");
        $this->migrator->add('contact.hours_ar', "الأحد إلى الخميس\n8:00 ص – 2:00 م\nالجمعة والسبت: مغلق");
        $this->migrator->add('contact.hours_en', "Sunday to Thursday\n8:00 am – 2:00 pm\nFriday and Saturday: closed");
    }
};
