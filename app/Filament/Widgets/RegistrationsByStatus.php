<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Policies\RegistrationPolicy;
use Filament\Widgets\ChartWidget;

class RegistrationsByStatus extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return __('admin.dashboard.by_status');
    }

    public static function canView(): bool
    {
        return auth()->user()?->can('registrations.view') || auth()->user()?->can('reports.view');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $counts = RegistrationPolicy::scopeQuery(Registration::query(), auth()->user())
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $statuses = RegistrationStatus::cases();

        return [
            'datasets' => [[
                'label' => __('admin.registrations.plural'),
                'data' => array_map(fn ($s) => (int) ($counts[$s->value] ?? 0), $statuses),
                'backgroundColor' => ['#2F7FA3', '#D9A441', '#2E8B57', '#94A3B8', '#C0392B', '#7F8C8D'],
            ]],
            'labels' => array_map(fn ($s) => $s->getLabel(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['ticks' => ['precision' => 0]]]];
    }
}
