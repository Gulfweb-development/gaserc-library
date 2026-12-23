<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class MailSettings extends Settings
{
    public ?string $host;

    public ?int $port;

    public ?string $encryption;

    public ?string $username;

    public ?string $password;

    public ?string $from_address;

    public ?string $from_name;

    public static function group(): string
    {
        return 'mail';
    }

    public static function encrypted(): array
    {
        return ['password'];
    }

    /** Point Laravel's SMTP mailer at these values; .env stays in charge until a host is saved. */
    public function apply(): void
    {
        if (blank($this->host)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $this->host,
            'mail.mailers.smtp.port' => $this->port ?: 587,
            'mail.mailers.smtp.scheme' => $this->encryption === 'ssl' ? 'smtps' : null,
            'mail.mailers.smtp.username' => $this->username,
            'mail.mailers.smtp.password' => $this->password,
        ]);

        if (filled($this->from_address)) {
            config(['mail.from.address' => $this->from_address, 'mail.from.name' => $this->from_name ?: config('app.name')]);
        }
    }
}
