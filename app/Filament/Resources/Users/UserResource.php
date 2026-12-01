<?php

namespace App\Filament\Resources\Users;

use App\Models\User;
use App\Notifications\SetPasswordNotification;
use App\Services\Audit;
use App\Services\Mailer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.users');
    }

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.users.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users.plural');
    }

    public static function roleLabel(string $name): string
    {
        $key = 'admin.roles.names.' . $name;

        return __($key) !== $key ? __($key) : $name;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
                TextInput::make('email')->label(__('admin.fields.email'))->email()->required()->maxLength(150)->unique(ignoreRecord: true),
                Select::make('locale')->label(__('admin.users.locale'))->options(['ar' => 'العربية', 'en' => 'English'])->default('ar')->required(),
                Toggle::make('is_active')->label(__('admin.users.active'))->default(true)
                    ->disabled(fn (?User $record) => $record && $record->is(auth()->user())),
                Select::make('role_ids')->label(__('admin.users.roles'))->multiple()->preload()
                    ->options(fn () => Role::query()->orderBy('id')->get()
                        ->filter(fn (Role $r) => $r->name !== User::SUPER_ADMIN || auth()->user()->isSuperAdmin())
                        ->mapWithKeys(fn (Role $r) => [$r->id => static::roleLabel($r->name)]))
                    ->disabled(fn (?User $record) => $record && $record->is(auth()->user()))
                    ->helperText(__('admin.users.roles_help')),
                Select::make('program_ids')->label(__('admin.users.assigned_programs'))->multiple()->preload()
                    ->options(fn () => \App\Models\Program::query()->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('title', 'ar')]))
                    ->helperText(__('admin.users.assigned_help')),
                Select::make('event_ids')->label(__('admin.users.assigned_events'))->multiple()->preload()
                    ->options(fn () => \App\Models\Event::query()->latest('starts_at')->limit(300)->get()->mapWithKeys(fn ($e) => [$e->id => $e->tr('title', 'ar')])),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
            TextColumn::make('email')->label(__('admin.fields.email'))->searchable(),
            TextColumn::make('roles.name')->label(__('admin.users.roles'))->badge()->formatStateUsing(fn ($state) => static::roleLabel($state)),
            IconColumn::make('is_active')->label(__('admin.users.active'))->boolean(),
            IconColumn::make('mfa')->label(__('admin.users.mfa'))->state(fn (User $r) => $r->hasMfaEnabled())->boolean(),
            TextColumn::make('status')->label(__('admin.registrations.status'))
                ->state(fn (User $r) => $r->password ? __('admin.users.status_active') : __('admin.users.status_invited'))->badge(),
            TextColumn::make('last_login_at')->label(__('admin.users.last_login'))->since()->placeholder('—'),
        ])->filters([TrashedFilter::make()])
            ->modifyQueryUsing(fn ($query) => $query->with('roles'))
            ->recordActions([
                EditAction::make(),
                static::inviteAction(),
                Action::make('reset_mfa')->label(__('admin.users.reset_mfa'))->icon(Heroicon::OutlinedShieldExclamation)->color('warning')
                    ->visible(fn (User $r) => auth()->user()->isSuperAdmin() && $r->hasMfaEnabled() && ! $r->is(auth()->user()))
                    ->requiresConfirmation()
                    ->action(function (User $record) {
                        abort_unless(auth()->user()->isSuperAdmin(), 403);
                        $record->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
                        Audit::log('user.mfa_reset', $record);
                        Notification::make()->title(__('admin.saved'))->success()->send();
                    }),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    /** Creates a single-use expiring link. Sent by e-mail when mail is configured; otherwise shown once to the inviter. */
    public static function inviteAction(): Action
    {
        return Action::make('invite')->label(__('admin.users.send_invite'))->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->visible(fn (User $r) => auth()->user()->can('update', $r) && ! $r->is(auth()->user()))
            ->requiresConfirmation()->modalDescription(__('admin.users.invite_help'))
            ->action(fn (User $record) => static::sendInvitation($record));
    }

    public static function sendInvitation(User $user): void
    {
        $token = Password::broker('invites')->createToken($user);
        $user->forceFill(['invited_at' => now(), 'invited_by' => auth()->id()])->saveQuietly();
        Audit::log('user.invited', $user);
        $url = SetPasswordNotification::url($user, $token, true);
        if (Mailer::isConfigured()) {
            try {
                $user->notify(new SetPasswordNotification($token, true));
                Notification::make()->title(__('admin.users.invite_sent'))->success()->send();

                return;
            } catch (\Throwable) {
                // fall through to manual link
            }
        }
        Notification::make()->title(__('admin.users.invite_manual'))
            ->body(__('admin.users.invite_manual_body') . "\n\n" . $url)
            ->warning()->persistent()->send();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListUsers::route('/'), 'create' => Pages\CreateUser::route('/create'), 'edit' => Pages\EditUser::route('/{record}/edit')];
    }
}
