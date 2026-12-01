<?php

namespace App\Filament\Support;

use App\Enums\ContentStatus;
use App\Enums\RegistrationMode;
use App\Models\Category;
use App\Models\Form;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Shared admin form/table for programs (services & programs) and events. */
class OfferingSchema
{
    public static function form(string $module, bool $isEvent): array
    {
        $dates = $isEvent
            ? [
                Select::make('program_id')->label(__('admin.events.program'))->relationship('program', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->tr('title', 'ar'))->searchable()->preload(),
                DateTimePicker::make('starts_at')->label(__('admin.fields.starts_at'))->required()->seconds(false),
                DateTimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->seconds(false)->afterOrEqual('starts_at'),
            ]
            : [
                Select::make('kind')->label(__('admin.programs.kind'))->options(['program' => __('admin.programs.kind_program'), 'service' => __('admin.programs.kind_service')])->required()->default('program'),
                DatePicker::make('starts_on')->label(__('admin.fields.starts_on')),
                DatePicker::make('ends_on')->label(__('admin.fields.ends_on'))->afterOrEqual('starts_on'),
            ];

        return [
            Grid::make(3)->schema([
                Tabs::make('offering')->tabs([
                    Tab::make(__('admin.pages.tab_content'))->schema([
                        Bilingual::text('title', __('admin.fields.title'), true, 150),
                        Bilingual::textarea('summary', __('admin.fields.summary'), false, 2),
                        Bilingual::rich('description', __('admin.fields.description')),
                        Bilingual::rich('conditions', __('admin.fields.conditions')),
                        MediaPicker::make('image_id', __('admin.fields.image')),
                    ]),
                    Tab::make(__('admin.programs.tab_targeting'))->schema([
                        Select::make('category_id')->label(__('admin.fields.category'))
                            ->relationship('category', 'slug', fn (Builder $query) => $query->where('scope', 'program'))
                            ->getOptionLabelFromRecordUsing(fn (Category $c) => $c->label('ar'))->preload()->searchable(),
                        CheckboxList::make('audiences')->label(__('admin.fields.audiences'))
                            ->relationship('audiences', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->columns(3),
                        Select::make('neighborhoods')->label(__('admin.fields.neighborhoods'))->multiple()
                            ->relationship('neighborhoods', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->preload()
                            ->helperText(__('admin.programs.neighborhoods_help')),
                        Bilingual::text('location_name', __('admin.fields.location_name')),
                        TextInput::make('location_url')->label(__('admin.fields.location_url'))->url()->maxLength(500),
                        Grid::make(3)->schema($dates),
                        Bilingual::text('schedule_text', __('admin.fields.schedule_text')),
                    ]),
                    Tab::make(__('admin.programs.tab_registration'))->schema([
                        Select::make('registration_mode')->label(__('admin.fields.registration_mode'))->options(RegistrationMode::class)
                            ->default(RegistrationMode::Disabled->value)->required()->live(),
                        Grid::make(2)->schema([
                            DateTimePicker::make('registration_opens_at')->label(__('admin.fields.registration_opens_at'))->seconds(false),
                            DateTimePicker::make('registration_closes_at')->label(__('admin.fields.registration_closes_at'))->seconds(false)->afterOrEqual('registration_opens_at'),
                            TextInput::make('capacity')->label(__('admin.fields.capacity'))->numeric()->minValue(1)->maxValue(100000)->helperText(__('admin.programs.capacity_help')),
                            Select::make('form_id')->label(__('admin.fields.form'))->relationship('form', 'name')->preload()->searchable()
                                ->helperText(__('admin.programs.form_help')),
                            Toggle::make('waitlist_enabled')->label(__('admin.fields.waitlist_enabled'))->default(true),
                            Toggle::make('requires_guardian')->label(__('admin.fields.requires_guardian'))->helperText(__('admin.programs.guardian_help')),
                        ])->visible(fn (Get $get) => ($get('registration_mode') instanceof RegistrationMode ? $get('registration_mode') : RegistrationMode::tryFrom((string) $get('registration_mode'))) !== RegistrationMode::Disabled),
                    ]),
                    Tab::make(__('admin.pages.tab_seo'))->schema([
                        Bilingual::textarea('seo_description', __('admin.fields.seo_description'), false, 2),
                    ]),
                ])->columnSpan(2),
                Grid::make(1)->schema([
                    Publishing::section($module),
                    Section::make(__('admin.pages.structure'))->schema([
                        TextInput::make('slug')->label(__('admin.fields.slug'))->required()->alphaDash()->maxLength(150)
                            ->unique(ignoreRecord: true)
                            ->default(fn () => Str::lower(Str::random(6))),
                        Toggle::make('is_featured')->label(__('admin.fields.is_featured')),
                        TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                        Select::make('assignedUsers')->label(__('admin.programs.assigned_users'))->multiple()
                            ->relationship('assignedUsers', 'name', fn (Builder $query) => $query->where('is_active', true))
                            ->preload()->helperText(__('admin.programs.assigned_help'))
                            ->visible(fn () => auth()->user()->can('registrations.view_all')),
                    ]),
                ])->columnSpan(1),
            ])->columnSpanFull(),
        ];
    }

    public static function table(Table $table, bool $isEvent): Table
    {
        return $table
            ->columns(array_filter([
                TextColumn::make('title.ar')->label(__('admin.fields.title'))->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('title->ar', 'like', "%$search%")->orWhere('title->en', 'like', "%$search%")->orWhere('slug', 'like', "%$search%"))
                    ->description(fn (Model $r) => $r->is_demo ? __('admin.demo_badge') : null),
                $isEvent ? TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->dateTime('Y-m-d H:i')->sortable()
                    : TextColumn::make('kind')->label(__('admin.programs.kind'))->formatStateUsing(fn ($state) => __('admin.programs.kind_' . $state))->badge(),
                TextColumn::make('category.name.ar')->label(__('admin.fields.category'))->placeholder('—')->toggleable(),
                Publishing::statusColumn(),
                TextColumn::make('registration_state')->label(__('admin.fields.registration_mode'))
                    ->state(fn (Model $r) => __('site.registration_state.' . $r->registrationState()))->badge(),
                TextColumn::make('seats')->label(__('admin.programs.accepted_capacity'))
                    ->state(fn (Model $r) => $r->accepted_count . ' / ' . ($r->capacity ?? '∞')),
                TextColumn::make('registrations_count')->label(__('admin.programs.requests'))->sortable(),
                Publishing::translationColumn(),
            ]))
            ->modifyQueryUsing(fn (Builder $query) => $query->with('category')->withCount([
                'registrations',
                'registrations as accepted_count' => fn ($r) => $r->where('status', 'accepted'),
            ]))
            ->defaultSort($isEvent ? 'starts_at' : 'sort', $isEvent ? 'desc' : 'asc')
            ->filters(array_filter([
                SelectFilter::make('status')->label(__('admin.publishing.status'))->options(ContentStatus::class),
                $isEvent ? null : SelectFilter::make('kind')->label(__('admin.programs.kind'))->options(['program' => __('admin.programs.kind_program'), 'service' => __('admin.programs.kind_service')]),
                SelectFilter::make('category_id')->label(__('admin.fields.category'))->relationship('category', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar')),
                SelectFilter::make('audiences')->label(__('admin.fields.audiences'))->relationship('audiences', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->multiple(),
                SelectFilter::make('neighborhoods')->label(__('admin.fields.neighborhoods'))->relationship('neighborhoods', 'slug')->getOptionLabelFromRecordUsing(fn (\Illuminate\Database\Eloquent\Model $option) => $option->label('ar'))->multiple(),
                TrashedFilter::make(),
            ]))
            ->recordActions([
                EditAction::make(),
                Action::make('registrations')->label(__('admin.programs.requests'))->icon(Heroicon::OutlinedClipboardDocumentList)->color('gray')
                    ->url(fn (Model $r) => \App\Filament\Resources\Registrations\RegistrationResource::getUrl('index', [
                        'filters' => ['offering' => ['value' => $r->getMorphClass() . ':' . $r->id]],
                    ]))
                    ->visible(fn () => auth()->user()->can('registrations.view')),
                Action::make('preview')->label(__('admin.preview'))->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Model $r) => URL::temporarySignedRoute('preview.offering', now()->addMinutes(30), ['type' => $r->getMorphClass(), 'id' => $r->id, 'lang' => 'ar']), shouldOpenInNewTab: true),
                RestoreAction::make(),
            ]);
    }
}
