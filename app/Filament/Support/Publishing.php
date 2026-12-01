<?php

namespace App\Filament\Support;

use App\Enums\ContentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Publishing controls shared by pages, programs, events, posts and documents.
 * Users without "{module}.publish" can only save drafts: the fields are
 * disabled in the UI AND enforced server-side by enforce() before saving.
 */
class Publishing
{
    public static function section(string $module): Section
    {
        $canPublish = fn () => auth()->user()?->can($module . '.publish') ?? false;

        return Section::make(__('admin.publishing.title'))
            ->schema([
                Select::make('status')->label(__('admin.publishing.status'))
                    ->options(ContentStatus::class)->default(ContentStatus::Draft->value)->required()
                    ->disabled(fn () => ! $canPublish())->dehydrated(),
                DateTimePicker::make('published_at')->label(__('admin.publishing.published_at'))
                    ->helperText(__('admin.publishing.scheduled_help'))
                    ->seconds(false)->disabled(fn () => ! $canPublish())->dehydrated(),
                Toggle::make('en_enabled')->label(__('admin.publishing.en_enabled'))
                    ->helperText(__('admin.publishing.en_help'))
                    ->disabled(fn () => ! $canPublish())->dehydrated(),
            ])->columns(1);
    }

    /** Server-side enforcement: strip publishing changes made without permission. */
    public static function enforce(array $data, string $module, ?Model $record = null): array
    {
        if (auth()->user()?->can($module . '.publish')) {
            return $data;
        }
        $data['status'] = $record?->status?->value ?? ContentStatus::Draft->value;
        $data['published_at'] = $record?->published_at;
        $data['en_enabled'] = (bool) ($record?->en_enabled ?? false);

        return $data;
    }

    public static function statusColumn(): TextColumn
    {
        return TextColumn::make('status')->label(__('admin.publishing.status'))->badge()->sortable();
    }

    public static function translationColumn(): TextColumn
    {
        return TextColumn::make('translation')->label(__('admin.publishing.en_translation'))
            ->state(fn (Model $record) => $record->translationCompleteness('en') . '%' . ($record->en_enabled ? ' ✓' : ''))
            ->badge()
            ->color(fn (Model $record) => $record->translationCompleteness('en') === 100 ? 'success' : 'gray');
    }
}
