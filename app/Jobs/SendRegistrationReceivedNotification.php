<?php

namespace App\Jobs;

use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationReceived;
use App\Services\Mailer;
use App\Services\Settings;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Runs AFTER the registration is committed. Any failure here only updates
 * notification_status; it never deletes the registration nor changes its status.
 */
class SendRegistrationReceivedNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $registrationId) {}

    public function handle(Settings $settings): void
    {
        $registration = Registration::query()->with(['beneficiary', 'registrable'])->find($this->registrationId);
        if (! $registration) {
            return;
        }

        // In-panel notification for staff allowed to see registrations.
        try {
            $recipients = User::permission('registrations.view')->where('is_active', true)->get()
                ->merge(User::role(User::SUPER_ADMIN)->where('is_active', true)->get())->unique('id');
            foreach ($recipients as $user) {
                FilamentNotification::make()
                    ->title(__('admin.notifications.new_registration', [], $user->locale))
                    ->body($registration->reference . ' — ' . $registration->offeringTitle($user->locale))
                    ->info()
                    ->sendToDatabase($user);
            }
        } catch (\Throwable $e) {
            Log::warning('In-panel notification failed', ['registration' => $registration->id, 'error' => $e->getMessage()]);
        }

        $email = $registration->beneficiary?->email;
        if (! $settings->enabled('notify_on_submission') || ! $email || ! Mailer::isConfigured()) {
            $registration->forceFill(['notification_status' => 'skipped'])->save();

            return;
        }

        try {
            Notification::route('mail', $email)->notify(new RegistrationReceived($registration));
            $registration->forceFill(['notification_status' => 'sent'])->save();
        } catch (\Throwable $e) {
            $registration->forceFill(['notification_status' => 'failed'])->save();
            Log::error('Registration notification failed', ['registration' => $registration->id, 'error' => $e->getMessage()]);
        }
    }
}
