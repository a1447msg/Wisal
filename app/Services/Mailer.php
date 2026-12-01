<?php

namespace App\Services;

/**
 * Reports whether outbound e-mail is really configured. The platform never
 * claims a message was sent when the mailer is "log"/"array" or has no host.
 */
class Mailer
{
    public static function isConfigured(): bool
    {
        $default = config('mail.default');
        if (in_array($default, ['log', 'array', null], true)) {
            return false;
        }
        if ($default === 'smtp') {
            return filled(config('mail.mailers.smtp.host')) && config('mail.mailers.smtp.host') !== '127.0.0.1';
        }

        return true;
    }

    public static function statusLabel(): string
    {
        return self::isConfigured() ? __('admin.system.mail_configured', ['driver' => config('mail.default')]) : __('admin.system.mail_not_configured');
    }
}
