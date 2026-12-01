<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Permissions;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.users');
    }

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.roles.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.roles.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $modules = [];
        foreach (Permissions::MODULES as $module => $actions) {
            $modules[] = CheckboxList::make('perm.' . $module)->label(__('admin.permissions.modules.' . $module))
                ->options(collect($actions)->mapWithKeys(fn ($a) => ["$module.$a" => __('admin.permissions.actions.' . $a)]))
                ->disableOptionWhen(fn (string $value) => ! auth()->user()->isSuperAdmin() && ! auth()->user()->can($value))
                ->columns(2)->bulkToggleable();
        }

        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->label(__('admin.roles.name'))->required()->maxLength(60)->alphaDash()->unique(ignoreRecord: true)
                    ->disabled(fn (?Role $record) => $record && in_array($record->name, array_merge([User::SUPER_ADMIN], array_keys(Permissions::roles())), true))
                    ->helperText(__('admin.roles.name_help')),
            ])->columnSpanFull(),
            Section::make(__('admin.roles.permissions'))->description(__('admin.roles.permissions_help'))
                ->schema([Grid::make(3)->schema($modules)])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('admin.roles.name'))->formatStateUsing(fn ($state) => UserResource::roleLabel($state)),
            TextColumn::make('permissions_count')->label(__('admin.roles.permissions'))->counts('permissions')
                ->formatStateUsing(fn ($state, Role $r) => $r->name === User::SUPER_ADMIN ? __('admin.roles.all') : $state),
            TextColumn::make('users_count')->label(__('admin.users.plural'))->counts('users'),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListRoles::route('/'), 'create' => Pages\CreateRole::route('/create'), 'edit' => Pages\EditRole::route('/{record}/edit')];
    }
}
