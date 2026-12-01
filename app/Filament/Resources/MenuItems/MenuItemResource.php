<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Support\Bilingual;
use App\Models\MenuItem;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.content');
    }

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.menus.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.menus.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Radio::make('location')->label(__('admin.menus.location'))->options(['header' => __('admin.menus.header'), 'footer' => __('admin.menus.footer')])->required()->default('header')->inline()->live(),
                Select::make('parent_id')->label(__('admin.menus.parent'))->helperText(__('admin.menus.parent_help'))
                    ->relationship('parent', 'id', fn (Builder $query, Get $get, ?MenuItem $record) => $query->whereNull('parent_id')->where('location', $get('location'))->when($record, fn ($query) => $query->whereKeyNot($record->id)))
                    ->getOptionLabelFromRecordUsing(fn (MenuItem $m) => $m->tr('label', 'ar')),
                Bilingual::text('label', __('admin.menus.label'), true, 60),
                Radio::make('link_type')->label(__('admin.menus.link_type'))->options(['page' => __('admin.menus.to_page'), 'url' => __('admin.menus.to_url')])->default('page')->inline()->live(),
                Select::make('page_id')->label(__('admin.pages.single'))->relationship('page', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (Page $p) => $p->tr('title', 'ar') . ' (/' . $p->path() . ')')
                    ->searchable()->preload()->required(fn (Get $get) => $get('link_type') === 'page')->visible(fn (Get $get) => $get('link_type') === 'page'),
                TextInput::make('url')->label(__('admin.menus.url'))->maxLength(500)->required(fn (Get $get) => $get('link_type') === 'url')
                    ->rule('regex:/^(https?:\/\/|\/|mailto:|tel:)/i')->visible(fn (Get $get) => $get('link_type') === 'url'),
                Toggle::make('open_in_new_tab')->label(__('admin.menus.new_tab')),
                Toggle::make('is_visible')->label(__('admin.blocks.visible'))->default(true),
                TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('label.ar')->label(__('admin.menus.label'))
                ->formatStateUsing(fn ($state, MenuItem $r) => ($r->parent_id ? '↳ ' : '') . $state),
            TextColumn::make('target')->label(__('admin.menus.target'))->state(fn (MenuItem $r) => $r->link_type === 'page' ? '/' . $r->page?->path() : $r->url),
            TextColumn::make('parent.label.ar')->label(__('admin.menus.parent'))->placeholder('—'),
            ToggleColumn::make('is_visible')->label(__('admin.blocks.visible'))->disabled(fn () => ! auth()->user()->can('menus.update')),
            TextColumn::make('sort')->label(__('admin.fields.sort'))->sortable(),
        ])->defaultGroup(Group::make('location')->getTitleFromRecordUsing(fn (MenuItem $r) => __('admin.menus.' . $r->location)))
            ->modifyQueryUsing(fn ($query) => $query->with(['page.parent', 'parent']))
            ->defaultSort('sort')->reorderable('sort')
            ->filters([SelectFilter::make('location')->label(__('admin.menus.location'))->options(['header' => __('admin.menus.header'), 'footer' => __('admin.menus.footer')])])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMenuItems::route('/'), 'create' => Pages\CreateMenuItem::route('/create'), 'edit' => Pages\EditMenuItem::route('/{record}/edit')];
    }
}
