<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitation / password-reset e-mail. The link is single-use and expires
 * (see config/auth.php "passwords.users.expire" and "passwords.invites.expire").
 */
class SetPasswordNotification extends Notification
{
    public function __construct(public string $token, public bool $invitation = true) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public static function url(object $notifiable, string $token, bool $invitation): string
    {
        return route('password.set', ['token' => $token, 'email' => $notifiable->email, 'invite' => $invitation ? 1 : 0]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? 'ar';
        $key = $this->invitation ? 'mail.invitation' : 'mail.reset';

        return (new MailMessage)
            ->subject(__($key . '.subject', [], $locale))
            ->line(__($key . '.line', [], $locale))
            ->action(__($key . '.action', [], $locale), self::url($notifiable, $this->token, $this->invitation))
            ->line(__($key . '.expiry', [], $locale));
    }
}
