<?php

namespace App\Filament\Pages;

use App\Filament\Support\Bilingual;
use App\Services\Audit;
use App\Services\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Identity, contact, consent texts, feature toggles and editorial settings.
 * Secrets (SMTP passwords, API keys) are NOT editable here: they live in .env.
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    /** Setting keys handled by this page (others are ignored on save). */
    private const KEYS = [
        'identity.site_name', 'identity.short_name', 'identity.tagline', 'identity.logo', 'identity.logo_alt', 'identity.favicon',
        'identity.color_primary', 'identity.color_secondary', 'identity.color_accent', 'identity.color_surface', 'identity.font', 'identity.radius',
        'contact.phone', 'contact.whatsapp', 'contact.email', 'contact.address', 'contact.map_url', 'contact.working_hours',
        'social.x', 'social.instagram', 'social.snapchat', 'social.tiktok', 'social.youtube', 'social.linkedin',
        'registration.received_message', 'consent.privacy_text', 'consent.marketing_text', 'consent.guardian_text',
        'features.news', 'features.volunteer', 'features.partners', 'features.governance', 'features.faq', 'features.contact_form', 'features.notify_on_submission',
        'editorial.noindex', 'editorial.admin_notification_email', 'editorial.english_name_provisional',
    ];

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.title');
    }

    public function getTitle(): string
    {
        return __('admin.settings.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.view') ?? false;
    }

    public function mount(): void
    {
        $settings = app(Settings::class);
        $state = [];
        foreach (self::KEYS as $key) {
            data_set($state, $key, $settings->get($key));
        }
        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        $canEdit = auth()->user()->can('settings.update');
        $upload = fn (string $name, string $label) => FileUpload::make($name)->label($label)->disk('public')->directory('identity')
            ->image()->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(2048)
            ->helperText(__('admin.settings.logo_help'));

        return $schema->statePath('data')->disabled(! $canEdit)->components([
            Tabs::make('settings')->persistTabInQueryString()->tabs([
                Tab::make(__('admin.settings.tab_identity'))->icon(Heroicon::OutlinedSwatch)->schema([
                    Grid::make(3)->schema([
                        Section::make()->schema([
                            Bilingual::text('identity.site_name', __('admin.settings.site_name'), true, 120),
                            Toggle::make('editorial.english_name_provisional')->label(__('admin.settings.english_provisional')),
                            Bilingual::text('identity.short_name', __('admin.settings.short_name'), true, 40),
                            Bilingual::text('identity.tagline', __('admin.settings.tagline'), false, 150),
                            Grid::make(3)->schema([
                                $upload('identity.logo', __('admin.settings.logo')),
                                $upload('identity.logo_alt', __('admin.settings.logo_alt')),
                                $upload('identity.favicon', __('admin.settings.favicon')),
                            ]),
                            Grid::make(4)->schema([
                                ColorPicker::make('identity.color_primary')->label(__('admin.settings.color_primary'))->required()->live()->regex('/^#[0-9a-fA-F]{6}$/'),
                                ColorPicker::make('identity.color_secondary')->label(__('admin.settings.color_secondary'))->required()->live()->regex('/^#[0-9a-fA-F]{6}$/'),
                                ColorPicker::make('identity.color_accent')->label(__('admin.settings.color_accent'))->required()->live()->regex('/^#[0-9a-fA-F]{6}$/'),
                                ColorPicker::make('identity.color_surface')->label(__('admin.settings.color_surface'))->required()->live()->regex('/^#[0-9a-fA-F]{6}$/'),
                            ]),
                            Grid::make(2)->schema([
                                Select::make('identity.font')->label(__('admin.settings.font'))->options(array_combine(array_keys(config('wisal.fonts')), array_keys(config('wisal.fonts'))))->required()->live(),
                                Select::make('identity.radius')->label(__('admin.settings.radius'))->options(collect(config('wisal.radius_options'))->mapWithKeys(fn ($v, $k) => [$k => __('admin.settings.radius_' . $k)]))->required()->live(),
                            ]),
                        ])->columnSpan(2),
                        Section::make(__('admin.settings.preview'))->description(__('admin.settings.preview_help'))->schema([
                            View::make('filament.settings-preview'),
                        ])->columnSpan(1),
                    ]),
                ]),
                Tab::make(__('admin.settings.tab_contact'))->icon(Heroicon::OutlinedPhone)->schema([
                    Text::make(__('admin.settings.contact_help'))->color('gray'),
                    Grid::make(3)->schema([
                        TextInput::make('contact.phone')->label(__('admin.settings.phone'))->tel()->maxLength(20),
                        TextInput::make('contact.whatsapp')->label(__('admin.settings.whatsapp'))->tel()->maxLength(20),
                        TextInput::make('contact.email')->label(__('admin.fields.email'))->email()->maxLength(150),
                    ]),
                    Bilingual::text('contact.address', __('admin.settings.address'), false, 200),
                    Bilingual::text('contact.working_hours', __('admin.settings.working_hours'), false, 150),
                    TextInput::make('contact.map_url')->label(__('admin.settings.map_url'))->url()->maxLength(500),
                    Grid::make(3)->schema(collect(['x', 'instagram', 'snapchat', 'tiktok', 'youtube', 'linkedin'])->map(fn ($s) => TextInput::make("social.$s")->label(__('admin.settings.social_' . $s))->url()->maxLength(300))->all()),
                ]),
                Tab::make(__('admin.settings.tab_texts'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->schema([
                    Text::make(__('admin.settings.texts_help'))->color('warning'),
                    Bilingual::textarea('registration.received_message', __('admin.settings.received_message'), true),
                    Bilingual::textarea('consent.privacy_text', __('admin.settings.privacy_text'), true),
                    Bilingual::textarea('consent.marketing_text', __('admin.settings.marketing_text'), true),
                    Bilingual::textarea('consent.guardian_text', __('admin.settings.guardian_text'), true),
                ]),
                Tab::make(__('admin.settings.tab_features'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->schema([
                    Grid::make(2)->schema([
                        Toggle::make('features.news')->label(__('admin.settings.feature_news')),
                        Toggle::make('features.volunteer')->label(__('admin.settings.feature_volunteer')),
                        Toggle::make('features.partners')->label(__('admin.settings.feature_partners')),
                        Toggle::make('features.governance')->label(__('admin.settings.feature_governance')),
                        Toggle::make('features.faq')->label(__('admin.settings.feature_faq')),
                        Toggle::make('features.contact_form')->label(__('admin.settings.feature_contact_form')),
                        Toggle::make('features.notify_on_submission')->label(__('admin.settings.feature_notify')),
                        Toggle::make('editorial.noindex')->label(__('admin.settings.noindex'))->helperText(__('admin.settings.noindex_help')),
                    ]),
                    TextInput::make('editorial.admin_notification_email')->label(__('admin.settings.admin_email'))->email(),
                    Text::make(__('admin.settings.integrations_help'))->color('gray'),
                ]),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('admin.save'))->submit('save')->keyBindings(['mod+s'])
                            ->visible(fn () => auth()->user()->can('settings.update')),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('settings.update'), 403);
        $state = $this->form->getState();
        $values = [];
        foreach (self::KEYS as $key) {
            $values[$key] = data_get($state, $key);
        }
        $settings = app(Settings::class);
        $changed = array_keys(array_filter($values, fn ($v, $k) => $settings->get($k) !== $v, ARRAY_FILTER_USE_BOTH));
        $settings->set($values, auth()->id());
        Audit::log('settings.updated', null, ['keys' => $changed]);
        Notification::make()->title(__('admin.saved'))->success()->send();
    }
}
