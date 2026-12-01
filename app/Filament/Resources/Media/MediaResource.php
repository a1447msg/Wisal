<?php

namespace App\Filament\Resources\Media;

use App\Filament\Support\Bilingual;
use App\Models\Media;
use App\Services\MediaLibrary;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.media');
    }

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.media.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.media.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $upload = fn (string $disk) => FileUpload::make($disk . '_file')->label(__('admin.media.file'))
            ->disk($disk === 'public' ? 'public' : 'local')
            ->directory(($disk === 'public' ? 'media/' : 'private-media/') . now()->format('Y/m'))
            ->visibility($disk === 'public' ? 'public' : 'private')
            ->acceptedFileTypes(MediaLibrary::acceptedMimes())->maxSize(MediaLibrary::MAX_KB)
            ->storeFileNamesIn('original_name')
            ->required(fn (Get $get) => $get('disk') === $disk)
            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('disk') === $disk)
            ->helperText(__('admin.media.types_help'));

        return $schema->components([
            Section::make()->schema([
                Radio::make('disk')->label(__('admin.media.visibility'))->options([
                    'public' => __('admin.media.public'),
                    'local' => __('admin.media.private'),
                ])->default('public')->required()->live()->visibleOn('create')
                    ->disableOptionWhen(fn (string $value) => $value === 'local' && ! auth()->user()->can('media.view_private')),
                $upload('public'),
                $upload('local'),
                Bilingual::text('title', __('admin.fields.title'), false, 200),
                Bilingual::text('alt', __('admin.media.alt'), false, 200),
                Bilingual::textarea('description', __('admin.fields.description'), false, 2),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('preview')->label('')->state(fn (Media $r) => $r->isPublic() && $r->isImage() ? $r->url() : null)->square()->size(48),
            TextColumn::make('title.ar')->label(__('admin.fields.title'))->default(fn (Media $r) => $r->original_name)->searchable(['original_name'])->wrap(),
            TextColumn::make('disk')->label(__('admin.media.visibility'))->badge()
                ->formatStateUsing(fn ($state) => $state === 'public' ? __('admin.media.public') : __('admin.media.private'))
                ->color(fn ($state) => $state === 'public' ? 'success' : 'warning'),
            TextColumn::make('mime_type')->label(__('admin.media.type'))->toggleable(),
            TextColumn::make('size')->label(__('admin.media.size'))->formatStateUsing(fn ($state) => Number::fileSize($state, 1))->sortable(),
            TextColumn::make('alt_status')->label(__('admin.media.alt'))->state(fn (Media $r) => $r->isImage() ? ($r->tr('alt', 'ar') ? '✓' : __('admin.media.alt_missing')) : '—'),
            TextColumn::make('created_at')->label(__('admin.fields.created_at'))->date('Y-m-d')->sortable(),
        ])->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => auth()->user()->can('media.view_private') ? $query : $query->where('disk', 'public'))
            ->filters([SelectFilter::make('disk')->label(__('admin.media.visibility'))->options(['public' => __('admin.media.public'), 'local' => __('admin.media.private')])])
            ->recordActions([
                Action::make('open')->label(__('admin.media.open'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Media $r) => $r->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Media $r) => auth()->user()->can('download', $r)),
                EditAction::make(),
                DeleteAction::make()->before(function (Media $record, DeleteAction $action) {
                    if (static::isReferenced($record)) {
                        \Filament\Notifications\Notification::make()->title(__('admin.media.in_use'))->danger()->send();
                        $action->cancel();
                    }
                }),
            ]);
    }

    public static function isReferenced(Media $m): bool
    {
        return \App\Models\Document::withTrashed()->where('media_id', $m->id)->exists()
            || \App\Models\Program::withTrashed()->withoutGlobalScopes()->where('image_id', $m->id)->exists()
            || \App\Models\Event::withTrashed()->withoutGlobalScopes()->where('image_id', $m->id)->exists()
            || \App\Models\Post::withTrashed()->withoutGlobalScopes()->where('image_id', $m->id)->exists()
            || \App\Models\Page::withTrashed()->where('og_image_id', $m->id)->exists();
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMedia::route('/'), 'create' => Pages\CreateMedia::route('/create'), 'edit' => Pages\EditMedia::route('/{record}/edit')];
    }
}
