<?php

namespace App\Filament\Resources\Documents;

use App\Filament\Support\Bilingual;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\Publishing;
use App\Models\Document;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.media');
    }

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.documents.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.documents.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Section::make()->schema([
                    Bilingual::text('title', __('admin.fields.title'), true, 200),
                    Bilingual::textarea('description', __('admin.fields.description'), false, 2),
                    MediaPicker::make('media_id', __('admin.documents.file'), false)->required()
                        ->helperText(__('admin.documents.file_help')),
                    Grid::make(3)->schema([
                        TextInput::make('doc_type')->label(__('admin.documents.type'))->maxLength(40),
                        TextInput::make('year')->label(__('admin.documents.year'))->numeric()->minValue(2000)->maxValue(2100),
                        TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                    ]),
                ])->columnSpan(2),
                Publishing::section('documents')->columnSpan(1),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.ar')->label(__('admin.fields.title'))->wrap()->searchable(query: fn (Builder $query, string $search) => $query->where('title->ar', 'like', "%$search%")),
            TextColumn::make('doc_type')->label(__('admin.documents.type'))->placeholder('—'),
            TextColumn::make('year')->label(__('admin.documents.year'))->sortable()->placeholder('—'),
            Publishing::statusColumn(),
            Publishing::translationColumn(),
        ])->defaultSort('sort')->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make(), RestoreAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListDocuments::route('/'), 'create' => Pages\CreateDocument::route('/create'), 'edit' => Pages\EditDocument::route('/{record}/edit')];
    }
}
