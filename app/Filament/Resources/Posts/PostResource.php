<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Support\Bilingual;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\Publishing;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.media');
    }

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.posts.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.posts.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Section::make()->schema([
                    Bilingual::text('title', __('admin.fields.title'), true, 200),
                    Bilingual::textarea('excerpt', __('admin.fields.excerpt'), false, 2),
                    Bilingual::rich('body', __('admin.fields.body')),
                    MediaPicker::make('image_id', __('admin.fields.image')),
                    Bilingual::textarea('seo_description', __('admin.fields.seo_description'), false, 2),
                ])->columnSpan(2),
                Grid::make(1)->schema([
                    Publishing::section('posts'),
                    Section::make()->schema([
                        TextInput::make('slug')->label(__('admin.fields.slug'))->required()->alphaDash()->maxLength(150)->unique(ignoreRecord: true)
                            ->default(fn () => now()->format('Ymd') . '-' . Str::lower(Str::random(4))),
                        Select::make('category_id')->label(__('admin.fields.category'))
                            ->relationship('category', 'slug', fn (Builder $query) => $query->where('scope', 'post'))
                            ->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->preload(),
                    ]),
                ])->columnSpan(1),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.ar')->label(__('admin.fields.title'))->wrap()
                ->searchable(query: fn (Builder $query, string $search) => $query->where('title->ar', 'like', "%$search%")->orWhere('title->en', 'like', "%$search%")),
            Publishing::statusColumn(),
            TextColumn::make('published_at')->label(__('admin.publishing.published_at'))->dateTime('Y-m-d H:i')->sortable()->placeholder('—'),
            Publishing::translationColumn(),
        ])->defaultSort('created_at', 'desc')
            ->filters([SelectFilter::make('status')->label(__('admin.publishing.status'))->options(\App\Enums\ContentStatus::class), TrashedFilter::make()])
            ->recordActions([
                EditAction::make(),
                Action::make('preview')->label(__('admin.preview'))->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Post $r) => URL::temporarySignedRoute('preview.offering', now()->addMinutes(30), ['type' => 'post', 'id' => $r->id, 'lang' => 'ar']), shouldOpenInNewTab: true),
                RestoreAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPosts::route('/'), 'create' => Pages\CreatePost::route('/create'), 'edit' => Pages\EditPost::route('/{record}/edit')];
    }
}
