<?php

namespace App\Notifications\Channels;

/**
 * Extension point for SMS / WhatsApp. No paid provider is wired in V1:
 * the "null" driver records nothing and reports itself as not configured,
 * so the UI never presents these channels as working.
 *
 * To add a provider: implement this interface, bind it in AppServiceProvider
 * based on env('WISAL_SMS_DRIVER') / env('WISAL_WHATSAPP_DRIVER'), test it,
 * then expose it in the admin.
 */
interface MessagingChannel
{
    public function isConfigured(): bool;

    /** @return bool true only when the provider confirmed acceptance */
    public function send(string $phone, string $message): bool;
}
