<?php

namespace App\Filament\Resources\AgeGroups;

use App\Filament\Support\Bilingual;
use App\Models\AgeGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AgeGroupResource extends Resource
{
    protected static ?string $model = AgeGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.taxonomies');
    }

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('admin.taxonomies.age_groups.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.taxonomies.age_groups.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Bilingual::text('name', __('admin.fields.name'), true, 100),
                
                TextInput::make('slug')->label(__('admin.fields.slug'))->required()->alphaDash()->maxLength(120)->unique(ignoreRecord: true)
                    ->default(fn () => Str::lower(Str::random(6))),
                TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                Toggle::make('is_active')->label(__('admin.taxonomies.active'))->default(true),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name.ar')->label(__('admin.fields.name'))->searchable(query: fn ($query, string $search) => $query->where('name->ar', 'like', "%$search%")),
            TextColumn::make('name.en')->label('EN')->placeholder('—'),
            
            ToggleColumn::make('is_active')->label(__('admin.taxonomies.active'))->disabled(fn () => ! auth()->user()->can('taxonomies.update')),
        ])->defaultSort('sort')->reorderable('sort')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAgeGroups::route('/'), 'create' => Pages\CreateAgeGroup::route('/create'), 'edit' => Pages\EditAgeGroup::route('/{record}/edit')];
    }
}
