<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\InterestSubmission;
use App\Models\Registration;
use App\Policies\RegistrationPolicy;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Real figures only. Registrations ≠ unique beneficiaries; site visits are never counted as beneficiaries.
 */
class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->can('registrations.view') || auth()->user()?->can('reports.view');
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $regs = RegistrationPolicy::scopeQuery(Registration::query(), $user);
        $new = (clone $regs)->where('status', RegistrationStatus::New->value)->count();
        $total = (clone $regs)->count();
        $unique = (clone $regs)->distinct('beneficiary_id')->count('beneficiary_id');
        $accepted = (clone $regs)->where('status', RegistrationStatus::Accepted->value)->count();
        $upcoming = Event::query()->published()->upcoming()->count();

        $stats = [
            Stat::make(__('admin.dashboard.new_requests'), $new)->description(__('admin.dashboard.new_requests_help'))->color($new ? 'info' : 'gray')->icon('heroicon-o-inbox-arrow-down'),
            Stat::make(__('admin.dashboard.registrations_total'), $total)->description(__('admin.dashboard.accepted', ['n' => $accepted]))->icon('heroicon-o-clipboard-document-list'),
            Stat::make(__('admin.dashboard.unique_beneficiaries'), $unique)->description(__('admin.dashboard.unique_help'))->icon('heroicon-o-users'),
            Stat::make(__('admin.dashboard.upcoming_events'), $upcoming)->description(__('admin.dashboard.upcoming_help'))->icon('heroicon-o-calendar-days'),
        ];

        if ($user->can('messages.view') || $user->can('interests.view')) {
            $stats[] = Stat::make(__('admin.dashboard.new_messages'), ($user->can('messages.view') ? ContactMessage::query()->where('status', 'new')->count() : 0) + ($user->can('interests.view') ? InterestSubmission::query()->where('status', 'new')->count() : 0))
                ->description(__('admin.dashboard.new_messages_help'))->icon('heroicon-o-envelope');
        }

        return $stats;
    }
}
