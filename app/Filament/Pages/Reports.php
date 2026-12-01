<?php

namespace App\Filament\Pages;

use App\Models\AgeGroup;
use App\Models\Neighborhood;
use App\Models\Registration;
use App\Policies\RegistrationPolicy;
use App\Services\ReportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.reports');
    }

    protected string $view = 'filament.pages.reports';

    public ?string $from = null;

    public ?string $until = null;

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.title');
    }

    public function getTitle(): string
    {
        return __('admin.reports.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public function getViewData(): array
    {
        $report = new ReportService(auth()->user(), $this->from, $this->until);

        return [
            'summary' => $report->summary(),
            'byOffering' => $report->byOffering(),
            'byNeighborhood' => $report->byDimension('neighborhood_id', Neighborhood::class),
            'byAgeGroup' => $report->byDimension('age_group_id', AgeGroup::class),
            'canExport' => auth()->user()->can('reports.export'),
        ];
    }
}
