<?php

namespace Tests;

use App\Enums\ContentStatus;
use App\Enums\RegistrationMode;
use App\Models\Event;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected bool $seedBase = true;

    protected function setUp(): void
    {
        parent::setUp();
        if ($this->seedBase) {
            $this->seed(DatabaseSeeder::class);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(\App\Services\Settings::class)->flush();
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
    }

    protected function userWithRole(string $role, array $attrs = []): User
    {
        $u = User::query()->create($attrs + ['name' => 'U ' . Str::random(4), 'email' => Str::random(8) . '@t.test', 'password' => 'Secret-pass-123', 'locale' => 'ar']);
        $u->assignRole($role);

        return $u;
    }

    protected function userWithPermissions(array $permissions): User
    {
        $u = User::query()->create(['name' => 'P ' . Str::random(4), 'email' => Str::random(8) . '@t.test', 'password' => 'Secret-pass-123']);
        $u->givePermissionTo($permissions);

        return $u;
    }

    protected function superAdmin(): User
    {
        return $this->userWithRole(User::SUPER_ADMIN);
    }

    protected function program(array $attrs = []): Program
    {
        return Program::query()->create($attrs + [
            'slug' => 'p-' . Str::lower(Str::random(6)),
            'kind' => 'program',
            'title' => ['ar' => 'برنامج اختبار', 'en' => 'Test program'],
            'summary' => ['ar' => 'ملخص', 'en' => 'Summary'],
            'status' => ContentStatus::Published,
            'en_enabled' => true,
            'registration_mode' => RegistrationMode::Open,
        ]);
    }

    protected function event(array $attrs = []): Event
    {
        return Event::query()->create($attrs + [
            'slug' => 'e-' . Str::lower(Str::random(6)),
            'title' => ['ar' => 'فعالية اختبار', 'en' => 'Test event'],
            'starts_at' => now()->addDays(5),
            'status' => ContentStatus::Published,
            'en_enabled' => true,
            'registration_mode' => RegistrationMode::Open,
        ]);
    }

    protected function formToken(): string
    {
        return \App\Support\SpamGuard::token();
    }

    protected function registrationPayload(array $extra = []): array
    {
        return $extra + [
            'full_name' => 'سارة أحمد',
            'phone' => '0551234567',
            'age_group_id' => \App\Models\AgeGroup::query()->value('id'),
            'privacy_consent' => '1',
            'marketing_consent' => '0',
            'form_ts' => $this->formToken(),
            'website' => '',
        ];
    }
}
