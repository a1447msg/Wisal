<?php

namespace App\Filament\Resources\Interests;

use App\Enums\InboxStatus;
use App\Models\InterestSubmission;
use App\Services\Phone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InterestSubmissionResource extends Resource
{
    protected static ?string $model = InterestSubmission::class;

    protected static ?string $slug = 'interests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.registrations');
    }

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.interests.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.interests.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $c = static::getModel()::query()->where('status', 'new')->count();

        return $c ? (string) $c : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Select::make('status')->label(__('admin.registrations.status'))->options(InboxStatus::class)->required(),
                Textarea::make('internal_notes')->label(__('admin.registrations.internal_notes'))->rows(4)->maxLength(5000),
            ])->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema(array_filter([
                TextEntry::make('type')->label(__('admin.interests.type'))->formatStateUsing(fn ($state) => __('admin.interests.type_' . $state))->badge(),
                TextEntry::make('name')->label(__('admin.fields.name')),
                TextEntry::make('organization')->label(__('admin.interests.organization'))->placeholder('—'),
                TextEntry::make('phone')->label(__('admin.beneficiaries.phone'))->formatStateUsing(fn ($state) => Phone::display($state))->placeholder('—'),
                TextEntry::make('email')->label(__('admin.fields.email'))->placeholder('—'),
                TextEntry::make('status')->label(__('admin.registrations.status'))->badge(),
                TextEntry::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i'),
                TextEntry::make('message')->label(__('admin.contact_messages.message'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('internal_notes')->label(__('admin.registrations.internal_notes'))->placeholder('—')->columnSpanFull(),
            ]))->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns(array_filter([
            TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
            TextColumn::make('type')->label(__('admin.interests.type'))->formatStateUsing(fn ($state) => __('admin.interests.type_' . $state))->badge(),
            TextColumn::make('phone')->label(__('admin.beneficiaries.phone'))->formatStateUsing(fn ($state) => Phone::display($state))->searchable(),
            TextColumn::make('status')->label(__('admin.registrations.status'))->badge(),
            TextColumn::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i')->sortable(),
        ]))->defaultSort('created_at', 'desc')
            ->filters(array_filter([
                SelectFilter::make('status')->label(__('admin.registrations.status'))->options(InboxStatus::class),
                SelectFilter::make('type')->label(__('admin.interests.type'))->options(['volunteer' => __('admin.interests.type_volunteer'), 'partnership' => __('admin.interests.type_partnership')]),
            ]))
            ->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInterests::route('/'),
            'view' => Pages\ViewInterestSubmission::route('/{record}'),
            'edit' => Pages\EditInterestSubmission::route('/{record}/edit'),
        ];
    }
}
