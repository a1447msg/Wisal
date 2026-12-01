<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\Bilingual;
use App\Filament\Support\BlockSchema;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\Publishing;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Unique;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.content');
    }

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.pages.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.pages.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Tabs::make('page')->tabs([
                    Tab::make(__('admin.pages.tab_content'))->schema([
                        Bilingual::text('title', __('admin.fields.title'), true, 150),
                        Bilingual::textarea('excerpt', __('admin.fields.excerpt'), false, 2),
                        Repeater::make('blocks')->label(__('admin.pages.blocks'))
                            ->relationship('blocks')
                            ->orderColumn('sort')
                            ->schema(BlockSchema::fields())
                            ->collapsible()->collapsed(fn (string $operation) => $operation === 'edit')
                            ->cloneable()
                            ->itemLabel(fn (array $state) => trim(
                                (($t = \App\Enums\BlockType::tryFrom((string) ($state['type'] instanceof \BackedEnum ? $state['type']->value : $state['type']))) ? $t->getLabel() : '')
                                . ' — ' . ($state['data']['heading']['ar'] ?? '')
                                . (($state['is_visible'] ?? true) ? '' : ' (' . __('admin.blocks.hidden') . ')')
                            ))
                            ->addActionLabel(__('admin.pages.add_block'))
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
                    Tab::make(__('admin.pages.tab_seo'))->schema([
                        Bilingual::text('seo_title', __('admin.fields.seo_title'), false, 70),
                        Bilingual::textarea('seo_description', __('admin.fields.seo_description'), false, 2),
                        MediaPicker::make('og_image_id', __('admin.fields.og_image')),
                        Toggle::make('show_in_sitemap')->label(__('admin.fields.show_in_sitemap'))->default(true),
                    ]),
                ])->columnSpan(2),
                Grid::make(1)->schema([
                    Publishing::section('pages'),
                    Section::make(__('admin.pages.structure'))->schema([
                        TextInput::make('slug')->label(__('admin.fields.slug'))
                            ->required()->maxLength(150)->alphaDash()
                            ->disabled(fn (?Page $record) => $record?->isSystem())->dehydrated(fn (?Page $record) => ! $record?->isSystem())
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('parent_id', $get('parent_id'))->whereNull('deleted_at'))
                            ->helperText(__('admin.pages.slug_help')),
                        Select::make('parent_id')->label(__('admin.fields.parent'))
                            ->relationship('parent', 'slug', fn (Builder $query, ?Page $record) => $query->when($record, fn ($query) => $query->whereKeyNot($record->id)))
                            ->getOptionLabelFromRecordUsing(fn (Page $p) => $p->tr('title', 'ar') . ' (/' . $p->path() . ')')
                            ->searchable()->preload()
                            ->disabled(fn (?Page $record) => $record?->isSystem()),
                        TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                    ]),
                ])->columnSpan(1),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title.ar')->label(__('admin.fields.title'))->searchable(query: fn (Builder $query, string $search) => $query->where('title->ar', 'like', "%$search%")->orWhere('title->en', 'like', "%$search%"))
                    ->description(fn (Page $r) => '/' . $r->path()),
                TextColumn::make('system_key')->label(__('admin.pages.type'))->badge()
                    ->formatStateUsing(fn ($state) => $state ? __('admin.pages.system') : __('admin.pages.custom'))->default(null)->placeholder(__('admin.pages.custom')),
                TextColumn::make('parent.slug')->label(__('admin.fields.parent'))->placeholder('—')->toggleable(),
                Publishing::statusColumn(),
                Publishing::translationColumn(),
                TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->since()->sortable(),
            ])
            ->defaultSort('sort')
            ->filters([
                SelectFilter::make('status')->label(__('admin.publishing.status'))->options(\App\Enums\ContentStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('preview')->label(__('admin.preview'))->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Page $record) => URL::temporarySignedRoute('preview.page', now()->addMinutes(30), ['page' => $record->id, 'lang' => 'ar']), shouldOpenInNewTab: true),
                RestoreAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('parent')->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
