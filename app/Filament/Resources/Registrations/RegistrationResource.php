<?php

namespace App\Filament\Resources\Registrations;

use App\Enums\RegistrationStatus;
use App\Exceptions\CapacityExceededException;
use App\Models\Event;
use App\Models\Program;
use App\Models\Registration;
use App\Policies\RegistrationPolicy;
use App\Services\Phone;
use App\Services\RegistrationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.registrations');
    }

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getModelLabel(): string
    {
        return __('admin.registrations.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.registrations.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', RegistrationStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    /** Record-level scoping applied to EVERY query of this resource (list, view, actions). */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['beneficiary.neighborhood', 'registrable']);
        $user = auth()->user();

        return $user ? RegistrationPolicy::scopeQuery($query, $user) : $query->whereRaw('1 = 0');
    }

    public static function offeringOptions(): array
    {
        $opts = [];
        foreach (Program::query()->orderByDesc('id')->limit(300)->get() as $p) {
            $opts[__('admin.programs.plural')]['program:' . $p->id] = $p->tr('title', 'ar');
        }
        foreach (Event::query()->orderByDesc('starts_at')->limit(300)->get() as $e) {
            $opts[__('admin.events.plural')]['event:' . $e->id] = $e->tr('title', 'ar') . ' — ' . $e->starts_at?->timezone(config('wisal.display_timezone'))->format('Y-m-d');
        }

        return $opts;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label(__('admin.registrations.reference'))->searchable()->copyable()->weight('bold'),
                TextColumn::make('beneficiary.full_name')->label(__('admin.beneficiaries.name'))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('beneficiary', fn ($b) => $b->where('full_name', 'like', "%$search%")->orWhere('phone', 'like', '%' . (Phone::normalize($search) ?? $search) . '%'))),
                TextColumn::make('beneficiary.phone')->label(__('admin.beneficiaries.phone'))->formatStateUsing(fn ($state) => Phone::display($state))->toggleable(),
                TextColumn::make('offering')->label(__('admin.registrations.offering'))->state(fn (Registration $r) => $r->offeringTitle('ar'))->wrap(),
                TextColumn::make('status')->label(__('admin.registrations.status'))->badge()->sortable(),
                TextColumn::make('beneficiary.neighborhood.name.ar')->label(__('admin.fields.neighborhood'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notification_status')->label(__('admin.registrations.notification'))
                    ->formatStateUsing(fn ($state) => __('admin.registrations.notification_' . $state))->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label(__('admin.registrations.submitted_at'))->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin.registrations.status'))->options(RegistrationStatus::class)->multiple(),
                SelectFilter::make('offering')->label(__('admin.registrations.offering'))->options(fn () => static::offeringOptions())->searchable()
                    ->query(function (Builder $q, array $data) {
                        if (! filled($data['value'] ?? null)) {
                            return $q;
                        }
                        [$type, $id] = explode(':', $data['value']) + [null, null];

                        return $q->where('registrable_type', $type)->where('registrable_id', (int) $id);
                    }),
                Filter::make('created')->schema([
                    DatePicker::make('from')->label(__('admin.fields.from')),
                    DatePicker::make('until')->label(__('admin.fields.until')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
            ])
            ->recordActions([
                ViewAction::make(),
                static::changeStatusAction(),
            ])
            ->toolbarActions([
                BulkAction::make('bulk_status')->label(__('admin.registrations.bulk_status'))->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->schema([
                        Select::make('status')->label(__('admin.registrations.new_status'))->required()
                            ->options(collect([RegistrationStatus::UnderReview, RegistrationStatus::Accepted, RegistrationStatus::Waitlisted, RegistrationStatus::Rejected])->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])),
                        Textarea::make('note')->label(__('admin.fields.note'))->maxLength(1000),
                    ])
                    ->visible(fn () => auth()->user()->can('registrations.decide'))
                    ->action(function (Collection $records, array $data) {
                        $ok = 0;
                        $failed = [];
                        $to = RegistrationStatus::from($data['status']);
                        foreach ($records as $record) {
                            if (! auth()->user()->can('decide', $record)) {
                                $failed[] = $record->reference;

                                continue;
                            }
                            try {
                                app(RegistrationService::class)->changeStatus($record, $to, auth()->user(), $data['note'] ?? null);
                                $ok++;
                            } catch (\DomainException $e) {
                                $failed[] = $record->reference . ' (' . $e->getMessage() . ')';
                            }
                        }
                        $n = Notification::make()->title(__('admin.registrations.bulk_done', ['ok' => $ok]));
                        $failed ? $n->warning()->body(implode("\n", array_slice($failed, 0, 10)))->persistent() : $n->success();
                        $n->send();
                    })->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('change_status')
            ->label(__('admin.registrations.change_status'))
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn (Registration $record) => auth()->user()->can('decide', $record))
            ->schema(fn (Registration $record) => [
                Select::make('status')->label(__('admin.registrations.new_status'))->required()
                    ->options(collect(RegistrationStatus::transitions()[$record->status->value] ?? [])->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])),
                Textarea::make('note')->label(__('admin.fields.note'))->maxLength(1000),
            ])
            ->action(function (Registration $record, array $data) {
                abort_unless(auth()->user()->can('decide', $record), 403);
                try {
                    app(RegistrationService::class)->changeStatus($record, RegistrationStatus::from($data['status']), auth()->user(), $data['note'] ?? null);
                    Notification::make()->title(__('admin.registrations.status_updated'))->success()->send();
                } catch (CapacityExceededException $e) {
                    Notification::make()->title(__('admin.registrations.capacity_title'))->body($e->getMessage())->danger()->persistent()->send();
                } catch (\DomainException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Section::make(__('admin.registrations.request'))->schema([
                    TextEntry::make('reference')->label(__('admin.registrations.reference'))->copyable()->weight('bold'),
                    TextEntry::make('status')->label(__('admin.registrations.status'))->badge(),
                    TextEntry::make('offering')->label(__('admin.registrations.offering'))->state(fn (Registration $r) => $r->offeringTitle('ar')),
                    TextEntry::make('created_at')->label(__('admin.registrations.submitted_at'))->dateTime('Y-m-d H:i'),
                    TextEntry::make('submitted_locale')->label(__('admin.registrations.locale')),
                    TextEntry::make('notification_status')->label(__('admin.registrations.notification'))->formatStateUsing(fn ($state) => __('admin.registrations.notification_' . $state)),
                    TextEntry::make('decider.name')->label(__('admin.registrations.decided_by'))->placeholder('—'),
                    TextEntry::make('formVersion.version')->label(__('admin.registrations.form_version'))->placeholder('—'),
                ])->columns(2)->columnSpan(2),
                Section::make(__('admin.beneficiaries.single'))->schema([
                    TextEntry::make('beneficiary.full_name')->label(__('admin.beneficiaries.name')),
                    TextEntry::make('beneficiary.phone')->label(__('admin.beneficiaries.phone'))->formatStateUsing(fn ($state) => Phone::display($state)),
                    TextEntry::make('beneficiary.email')->label(__('admin.fields.email'))->placeholder('—'),
                    TextEntry::make('beneficiary.neighborhood.name.ar')->label(__('admin.fields.neighborhood'))->placeholder('—'),
                    TextEntry::make('beneficiary.ageGroup.name.ar')->label(__('admin.fields.age_group'))->placeholder('—'),
                    TextEntry::make('beneficiary.guardian_name')->label(__('site.form.guardian_name'))->placeholder('—')->visible(fn (Registration $r) => filled($r->beneficiary?->guardian_name)),
                    TextEntry::make('beneficiary.guardian_phone')->label(__('site.form.guardian_phone'))->formatStateUsing(fn ($state) => Phone::display($state))->visible(fn (Registration $r) => filled($r->beneficiary?->guardian_phone)),
                ])->columnSpan(1),
            ])->columnSpanFull(),
            Section::make(__('admin.registrations.answers'))->schema([
                RepeatableEntry::make('answers')->hiddenLabel()->schema([
                    TextEntry::make('label')->label(__('admin.registrations.question'))->state(fn ($record) => $record->label('ar')),
                    TextEntry::make('display')->label(__('admin.registrations.answer'))->state(fn ($record) => $record->displayValue('ar')),
                ])->columns(2)->placeholder(__('admin.registrations.no_answers')),
            ])->collapsible()->columnSpanFull(),
            Section::make(__('admin.registrations.consents'))->schema([
                RepeatableEntry::make('consents')->hiddenLabel()->schema([
                    TextEntry::make('type')->label(__('admin.registrations.consent_type'))->formatStateUsing(fn ($state) => __('admin.registrations.consent_' . $state)),
                    TextEntry::make('granted')->label(__('admin.registrations.granted'))->formatStateUsing(fn ($state) => $state ? '✓' : '✗'),
                    TextEntry::make('granted_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i'),
                    TextEntry::make('text_snapshot')->label(__('admin.registrations.consent_text'))->columnSpanFull(),
                ])->columns(3),
            ])->collapsible()->collapsed()->columnSpanFull(),
            Section::make(__('admin.registrations.internal_notes'))->schema([
                TextEntry::make('internal_notes')->hiddenLabel()->placeholder(__('admin.registrations.no_notes'))->columnSpanFull(),
            ])->columnSpanFull(),
            Section::make(__('admin.registrations.history'))->schema([
                RepeatableEntry::make('statusChanges')->hiddenLabel()->schema([
                    TextEntry::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i'),
                    TextEntry::make('from_status')->label(__('admin.registrations.from'))->badge()->placeholder('—'),
                    TextEntry::make('to_status')->label(__('admin.registrations.to'))->badge(),
                    TextEntry::make('user.name')->label(__('admin.fields.user'))->placeholder(__('admin.registrations.system')),
                    TextEntry::make('note')->label(__('admin.fields.note'))->placeholder('—'),
                ])->columns(5),
            ])->collapsible()->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRegistrations::route('/'),
            'view' => Pages\ViewRegistration::route('/{record}'),
        ];
    }
}
