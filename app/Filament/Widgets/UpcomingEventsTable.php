<?php

namespace App\Filament\Widgets;

use App\Models\Event;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingEventsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('events.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.dashboard.upcoming_events'))
            ->query(Event::query()->upcoming()->withCount(['registrations', 'registrations as accepted_count' => fn ($q) => $q->where('status', 'accepted')]))
            ->columns([
                TextColumn::make('title.ar')->label(__('admin.fields.title')),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->dateTime('Y-m-d H:i'),
                TextColumn::make('status')->label(__('admin.publishing.status'))->badge(),
                TextColumn::make('registrations_count')->label(__('admin.programs.requests')),
                TextColumn::make('seats')->label(__('admin.programs.accepted_capacity'))->state(fn (Event $r) => $r->accepted_count . ' / ' . ($r->capacity ?? '∞')),
            ])
            ->emptyStateHeading(__('admin.dashboard.no_upcoming'))
            ->emptyStateDescription(__('admin.dashboard.no_upcoming_help'))
            ->paginated([5]);
    }
}
