<?php

namespace App\Notifications\Channels;

class NullMessagingChannel implements MessagingChannel
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(string $phone, string $message): bool
    {
        return false;
    }
}
