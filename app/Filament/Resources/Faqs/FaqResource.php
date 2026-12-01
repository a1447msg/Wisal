<?php

namespace App\Filament\Resources\Faqs;

use App\Filament\Support\Bilingual;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.communication');
    }

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.faqs.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.faqs.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Bilingual::text('question', __('admin.faqs.question'), true, 300),
                Bilingual::rich('answer', __('admin.faqs.answer'), true),
                TextInput::make('group')->label(__('admin.blocks.faq_group'))->maxLength(50),
                TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                Toggle::make('is_visible')->label(__('admin.blocks.visible'))->default(true),
                Toggle::make('en_enabled')->label(__('admin.publishing.en_enabled')),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('question.ar')->label(__('admin.faqs.question'))->wrap()->searchable(query: fn (Builder $query, string $search) => $query->where('question->ar', 'like', "%$search%")),
            TextColumn::make('group')->label(__('admin.blocks.faq_group'))->placeholder('—'),
            ToggleColumn::make('is_visible')->label(__('admin.blocks.visible'))->disabled(fn () => ! auth()->user()->can('faqs.update')),
            TextColumn::make('en')->label('EN')->state(fn (Faq $r) => $r->en_enabled && $r->hasTranslation('en') ? '✓' : '—'),
        ])->defaultSort('sort')->reorderable('sort')
            ->recordActions([EditAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListFaqs::route('/'), 'create' => Pages\CreateFaq::route('/create'), 'edit' => Pages\EditFaq::route('/{record}/edit')];
    }
}
