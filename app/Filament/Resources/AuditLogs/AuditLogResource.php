<?php

namespace App\Filament\Resources\AuditLogs;

use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.system');
    }

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.audit.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.audit.plural');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('audit.view') ?? false;
    }

    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextEntry::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i:s'),
                TextEntry::make('user.name')->label(__('admin.fields.user'))->placeholder(__('admin.registrations.system')),
                TextEntry::make('action')->label(__('admin.audit.action')),
                TextEntry::make('subject_type')->label(__('admin.audit.subject'))->formatStateUsing(fn ($state, AuditLog $r) => $state . ' #' . $r->subject_id)->placeholder('—'),
                TextEntry::make('ip_address')->label('IP')->placeholder('—'),
                TextEntry::make('user_agent')->label('User agent')->placeholder('—'),
                KeyValueEntry::make('flat')->label(__('admin.audit.details'))->state(fn (AuditLog $r) => collect($r->properties ?? [])->map(fn ($v) => is_scalar($v) || $v === null ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE))->all())->columnSpanFull(),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i')->sortable(),
            TextColumn::make('user.name')->label(__('admin.fields.user'))->placeholder(__('admin.registrations.system'))->searchable(),
            TextColumn::make('action')->label(__('admin.audit.action'))->badge()->searchable(),
            TextColumn::make('subject_type')->label(__('admin.audit.subject'))->formatStateUsing(fn ($state, AuditLog $r) => $state . ' #' . $r->subject_id)->placeholder('—'),
            TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
        ])->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->filters([
                SelectFilter::make('action')->label(__('admin.audit.action'))->options(fn () => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all())->searchable(),
                SelectFilter::make('user_id')->label(__('admin.fields.user'))->relationship('user', 'name'),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditLogs::route('/'), 'view' => Pages\ViewAuditLog::route('/{record}')];
    }
}
