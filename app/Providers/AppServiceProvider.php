<?php

namespace App\Providers;

use App\Models;
use App\Notifications\Channels\MessagingChannel;
use App\Notifications\Channels\NullMessagingChannel;
use App\Observers\UserObserver;
use App\Policies\RolePolicy;
use App\Services\Audit;
use App\Services\Settings;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        // SMS / WhatsApp extension points: not wired to any paid provider in V1.
        $this->app->bind(MessagingChannel::class, NullMessagingChannel::class);
    }

    public function boot(): void
    {
        // N+1 guard: throws in tests, logs a warning locally, disabled in production.
        Model::preventLazyLoading(! $this->app->isProduction());
        if (! $this->app->runningUnitTests()) {
            Model::handleLazyLoadingViolationUsing(fn ($model, $relation) => logger()->warning('Lazy loading ' . $model::class . '::' . $relation));
        }
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'user' => Models\User::class,
            'program' => Models\Program::class,
            'event' => Models\Event::class,
            'page' => Models\Page::class,
            'post' => Models\Post::class,
            'document' => Models\Document::class,
            'media' => Models\Media::class,
            'registration' => Models\Registration::class,
            'beneficiary' => Models\Beneficiary::class,
            'contact_message' => Models\ContactMessage::class,
            'interest' => Models\InterestSubmission::class,
            'setting' => Models\Setting::class,
            'form' => Models\Form::class,
            'role' => Role::class,
        ]);

        Gate::policy(Role::class, RolePolicy::class);
        Models\User::observe(UserObserver::class);

        FilamentTimezone::set(config('wisal.display_timezone'));

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('public-forms', function (Request $request) {
            return [
                Limit::perMinute(5)->by('f:' . $request->ip()),
                Limit::perDay(50)->by('fd:' . $request->ip()),
            ];
        });

        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof Models\User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                Audit::log('auth.login', $event->user);
            }
        });
        Event::listen(Failed::class, function (Failed $event) {
            Audit::log('auth.failed', null, ['email' => $event->credentials['email'] ?? null]);
        });
    }
}
