<?php

namespace App\Filament\Resources\Beneficiaries;

use App\Models\Beneficiary;
use App\Services\Audit;
use App\Services\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BeneficiaryResource extends Resource
{
    protected static ?string $model = Beneficiary::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.registrations');
    }

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.beneficiaries.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.beneficiaries.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('full_name')->label(__('admin.beneficiaries.name'))->required()->maxLength(120),
                TextInput::make('phone')->label(__('admin.beneficiaries.phone'))->required()->tel()
                    ->formatStateUsing(fn ($state) => Phone::display($state))
                    ->dehydrateStateUsing(fn ($state) => Phone::normalize($state))
                    ->rule(fn () => function ($a, $v, $fail) {
                        if (! Phone::isValid($v)) {
                            $fail(__('site.validation.phone'));
                        }
                    }),
                TextInput::make('email')->label(__('admin.fields.email'))->email()->maxLength(150),
                Select::make('neighborhood_id')->label(__('admin.fields.neighborhood'))->relationship('neighborhood', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->preload(),
                Select::make('age_group_id')->label(__('admin.fields.age_group'))->relationship('ageGroup', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->preload(),
                TextInput::make('guardian_name')->label(__('site.form.guardian_name'))->maxLength(120),
                TextInput::make('guardian_phone')->label(__('site.form.guardian_phone'))->tel()
                    ->formatStateUsing(fn ($state) => Phone::display($state))->dehydrateStateUsing(fn ($state) => Phone::normalize($state)),
                TextInput::make('guardian_relation')->label(__('site.form.guardian_relation'))->maxLength(50),
                Textarea::make('notes')->label(__('admin.registrations.internal_notes'))->rows(3)->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('full_name')->label(__('admin.beneficiaries.name')),
                TextEntry::make('phone')->label(__('admin.beneficiaries.phone'))->formatStateUsing(fn ($state) => Phone::display($state)),
                TextEntry::make('email')->label(__('admin.fields.email'))->placeholder('—'),
                TextEntry::make('neighborhood.name.ar')->label(__('admin.fields.neighborhood'))->placeholder('—'),
                TextEntry::make('ageGroup.name.ar')->label(__('admin.fields.age_group'))->placeholder('—'),
                TextEntry::make('guardian_name')->label(__('site.form.guardian_name'))->placeholder('—'),
                TextEntry::make('anonymized_at')->label(__('admin.beneficiaries.anonymized_at'))->dateTime('Y-m-d H:i')->placeholder('—'),
                TextEntry::make('notes')->label(__('admin.registrations.internal_notes'))->placeholder('—')->columnSpanFull(),
            ])->columns(3)->columnSpanFull(),
            Section::make(__('admin.registrations.plural'))->schema([
                RepeatableEntry::make('registrations')->hiddenLabel()->schema([
                    TextEntry::make('reference')->label(__('admin.registrations.reference'))
                        ->url(fn ($record) => \App\Filament\Resources\Registrations\RegistrationResource::getUrl('view', ['record' => $record])),
                    TextEntry::make('offering')->label(__('admin.registrations.offering'))->state(fn ($record) => $record->offeringTitle('ar')),
                    TextEntry::make('status')->label(__('admin.registrations.status'))->badge(),
                    TextEntry::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d'),
                ])->columns(4),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label(__('admin.beneficiaries.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.beneficiaries.phone'))->formatStateUsing(fn ($state) => Phone::display($state))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('phone', 'like', '%' . (Phone::normalize($search) ?? $search) . '%')),
                TextColumn::make('neighborhood.name.ar')->label(__('admin.fields.neighborhood'))->placeholder('—'),
                TextColumn::make('ageGroup.name.ar')->label(__('admin.fields.age_group'))->placeholder('—')->toggleable(),
                TextColumn::make('registrations_count')->label(__('admin.registrations.plural'))->counts('registrations')->sortable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->date('Y-m-d')->sortable(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['neighborhood', 'ageGroup']))
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('neighborhood_id')->label(__('admin.fields.neighborhood'))->relationship('neighborhood', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar')),
                SelectFilter::make('age_group_id')->label(__('admin.fields.age_group'))->relationship('ageGroup', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar')),
                TernaryFilter::make('anonymized')->label(__('admin.beneficiaries.anonymized'))->nullable()->attribute('anonymized_at'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn (Beneficiary $r) => ! $r->isAnonymized() && auth()->user()->can('update', $r)),
                static::eraseAction(),
            ]);
    }

    /**
     * Controlled erasure: personal data is replaced, registrations are kept as
     * anonymous statistics, consent texts are kept (proof) without identity.
     */
    public static function eraseAction(): Action
    {
        return Action::make('erase')->label(__('admin.beneficiaries.erase'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
            ->visible(fn (Beneficiary $r) => ! $r->isAnonymized() && auth()->user()->can('erase', $r))
            ->requiresConfirmation()->modalDescription(__('admin.beneficiaries.erase_help'))
            ->schema([Textarea::make('reason')->label(__('admin.beneficiaries.erase_reason'))->required()->maxLength(500)])
            ->action(function (Beneficiary $record, array $data) {
                abort_unless(auth()->user()->can('erase', $record), 403);
                DB::transaction(function () use ($record) {
                    $record->forceFill([
                        'full_name' => __('admin.beneficiaries.erased_name'),
                        'name_key' => 'erased-' . $record->id,
                        'phone' => '0',
                        'email' => null,
                        'guardian_name' => null,
                        'guardian_phone' => null,
                        'guardian_relation' => null,
                        'notes' => null,
                        'anonymized_at' => now(),
                    ])->save();
                    $record->registrations()->update(['internal_notes' => null, 'ip_hash' => null]);
                    \App\Models\RegistrationAnswer::query()->whereIn('registration_id', $record->registrations()->pluck('id'))->update(['value' => null, 'value_label_snapshot' => null]);
                });
                Audit::log('beneficiary.erased', $record, ['reason' => $data['reason']]);
                Notification::make()->title(__('admin.beneficiaries.erased'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBeneficiaries::route('/'),
            'view' => Pages\ViewBeneficiary::route('/{record}'),
            'edit' => Pages\EditBeneficiary::route('/{record}/edit'),
        ];
    }
}
