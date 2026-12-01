<?php

namespace App\Filament\Resources\Forms;

use App\Enums\FieldType;
use App\Filament\Support\Bilingual;
use App\Models\Form;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FormResource extends Resource
{
    protected static ?string $model = Form::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.programs');
    }

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.forms.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.forms.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->label(__('admin.forms.name'))->required()->maxLength(150),
                Textarea::make('description')->label(__('admin.fields.description'))->rows(2)->maxLength(1000),
                Text::make(__('admin.forms.base_fields_help'))->color('gray'),
            ])->columnSpanFull(),
            Section::make(__('admin.forms.fields'))->schema([
                Text::make(fn (?Form $record) => $record?->currentVersion?->isLocked() ? __('admin.forms.locked_notice', ['v' => $record->currentVersion->version]) : __('admin.forms.unlocked_notice'))->color('warning'),
                Repeater::make('fields_state')->hiddenLabel()
                    ->schema([
                        Hidden::make('key'),
                        Grid::make(3)->schema([
                            Select::make('type')->label(__('admin.forms.field_type'))->options(FieldType::class)->required()->live(),
                            Toggle::make('is_required')->label(__('admin.forms.required'))->inline(false),
                        ]),
                        Bilingual::text('label', __('admin.forms.label'), true, 200),
                        Bilingual::text('help', __('admin.forms.help'), false, 300),
                        Bilingual::text('validation_message', __('admin.forms.validation_message'), false, 200),
                        Repeater::make('options')->label(__('admin.forms.options'))
                            ->schema([
                                TextInput::make('value')->label(__('admin.forms.option_value'))->required()->alphaDash()->maxLength(50),
                                Bilingual::text('label', __('admin.forms.option_label'), true, 120),
                            ])
                            ->visible(fn (Get $get) => (($t = $get('type')) instanceof FieldType ? $t : FieldType::tryFrom((string) $t))?->hasOptions() ?? false)
                            ->minItems(1)->defaultItems(2)->reorderable(),
                    ])
                    ->reorderable()->collapsible()->cloneable()
                    ->itemLabel(fn (array $state) => $state['label']['ar'] ?? null)
                    ->addActionLabel(__('admin.forms.add_field'))
                    ->default([]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('admin.forms.name'))->searchable(),
            TextColumn::make('currentVersion.version')->label(__('admin.forms.current_version'))->badge(),
            TextColumn::make('versions_count')->label(__('admin.forms.versions'))->counts('versions'),
            TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->since(),
        ])->recordActions([EditAction::make()]);
    }

    public static function newFieldKey(): string
    {
        return 'f_' . Str::lower(Str::random(8));
    }

    public static function getRelations(): array
    {
        return [RelationManagers\VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListForms::route('/'),
            'create' => Pages\CreateForm::route('/create'),
            'edit' => Pages\EditForm::route('/{record}/edit'),
        ];
    }
}
