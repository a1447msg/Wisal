<?php

namespace App\Filament\Resources\Forms\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.forms.versions');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('version')->label(__('admin.forms.version'))->badge(),
            IconColumn::make('is_current')->label(__('admin.forms.current'))->boolean(),
            TextColumn::make('fields_count')->label(__('admin.forms.fields'))->counts('fields'),
            TextColumn::make('registrations_count')->label(__('admin.registrations.plural'))->counts('registrations'),
            TextColumn::make('locked_at')->label(__('admin.forms.locked_at'))->dateTime('Y-m-d H:i')->placeholder('—'),
            TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('Y-m-d H:i'),
        ])->defaultSort('version', 'desc');
    }
}
