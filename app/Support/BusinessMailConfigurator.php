<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;

class BusinessMailConfigurator
{
    public function forUser(User $user): bool
    {
        $settings = $user->business?->invoice_settings ?? [];
        $mail = $settings['mail'] ?? [];

        if (! ($mail['smtp_enabled'] ?? false) || empty($mail['gmail_address']) || empty($mail['gmail_app_password'])) {
            return false;
        }

        try {
            $password = Crypt::decryptString($mail['gmail_app_password']);
        } catch (\Throwable) {
            return false;
        }

        $this->configure($mail['gmail_address'], $password, $user->business?->name ?: config('app.name', 'Universal POS'));

        return true;
    }

    public function configure(string $gmailAddress, string $appPassword, string $fromName): void
    {
        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.transport', 'smtp');
        Config::set('mail.mailers.smtp.host', 'smtp.gmail.com');
        Config::set('mail.mailers.smtp.port', 587);
        Config::set('mail.mailers.smtp.encryption', 'tls');
        Config::set('mail.mailers.smtp.scheme', null);
        Config::set('mail.mailers.smtp.username', $gmailAddress);
        Config::set('mail.mailers.smtp.password', $appPassword);
        Config::set('mail.from.address', $gmailAddress);
        Config::set('mail.from.name', $fromName);
    }
}
