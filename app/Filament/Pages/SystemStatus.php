<?php

namespace App\Filament\Pages;

use App\Services\SystemHealth;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Read-only operational status for the technical owner. Executes no shell commands. */
class SystemStatus extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.system');
    }

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.system-status';

    public static function getNavigationLabel(): string
    {
        return __('admin.system.title');
    }

    public function getTitle(): string
    {
        return __('admin.system.title');
    }

    public static function canAccess(): bool
    {
        return (auth()->user()?->isSuperAdmin() ?? false) && auth()->user()->can('system.view');
    }

    public function getViewData(): array
    {
        $h = app(SystemHealth::class);

        return [
            'db' => $h->database(),
            'scheduler' => $h->scheduler(),
            'queue' => $h->queue(),
            'mail' => $h->mail(),
            'backup' => $h->backup(),
            'mediaSize' => $h->mediaSize(),
            'env' => $h->environment(),
        ];
    }
}
