<?php

namespace App\Notifications;

use App\Models\Registration;
use App\Services\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationReceived extends Notification
{
    public function __construct(public Registration $registration) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->registration->submitted_locale ?: 'ar';
        $settings = app(Settings::class);
        $site = $settings->text('identity.site_name', $locale, true);

        return (new MailMessage)
            ->subject(__('mail.registration_received.subject', ['site' => $site], $locale))
            ->greeting(__('mail.registration_received.greeting', ['name' => $this->registration->beneficiary->full_name], $locale))
            ->line(__('mail.registration_received.line', ['title' => $this->registration->offeringTitle($locale)], $locale))
            ->line(__('mail.registration_received.reference', ['reference' => $this->registration->reference], $locale))
            ->line(__('mail.registration_received.not_accepted_yet', [], $locale))
            ->salutation($site);
    }
}
