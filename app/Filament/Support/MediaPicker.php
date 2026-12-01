<?php

namespace App\Filament\Support;

use App\Models\Media;
use App\Services\MediaLibrary;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/**
 * Select an existing public image from the media library, or upload a new one
 * (validated, SVG rejected) with its alternative text.
 */
class MediaPicker
{
    public static function make(string $name, string $label, bool $imagesOnly = true): Select
    {
        return Select::make($name)
            ->label($label)
            ->searchable()
            ->preload()
            ->options(fn () => Media::query()->where('disk', 'public')
                ->when($imagesOnly, fn ($q) => $q->whereIn('mime_type', MediaLibrary::IMAGE_MIMES))
                ->latest()->limit(200)->get()
                ->mapWithKeys(fn (Media $m) => [$m->id => ($m->tr('title') ?? $m->original_name)]))
            ->getOptionLabelUsing(fn ($value) => ($m = Media::find($value)) ? ($m->tr('title') ?? $m->original_name) : null)
            ->createOptionForm([
                FileUpload::make('file')->label(__('admin.media.file'))->disk('public')->directory('media/' . now()->format('Y/m'))
                    ->acceptedFileTypes($imagesOnly ? MediaLibrary::IMAGE_MIMES : MediaLibrary::acceptedMimes())
                    ->maxSize(MediaLibrary::MAX_KB)->required()->storeFileNamesIn('original_name')->image($imagesOnly),
                Grid::make(2)->schema([
                    TextInput::make('alt.ar')->label(__('admin.media.alt') . ' (ع)')->required($imagesOnly)->maxLength(200),
                    TextInput::make('alt.en')->label(__('admin.media.alt') . ' (EN)')->maxLength(200),
                ]),
            ])
            ->createOptionUsing(function (array $data) {
                abort_unless(auth()->user()?->can('media.create'), 403);

                return MediaLibrary::register('public', $data['file'], $data['original_name'] ?? null, [
                    'alt' => $data['alt'] ?? null,
                    'title' => ['ar' => $data['original_name'] ?? null],
                ])->id;
            });
    }
}
