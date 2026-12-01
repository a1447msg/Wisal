<?php

namespace App\Filament\Resources\Programs;

use App\Filament\Resources\Programs\Pages;
use App\Filament\Support\OfferingSchema;
use App\Models\Program;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.programs');
    }

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.programs.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.programs.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(OfferingSchema::form('programs', false));
    }

    public static function table(Table $table): Table
    {
        return OfferingSchema::table($table, false);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrograms::route('/'),
            'create' => Pages\CreateProgram::route('/create'),
            'edit' => Pages\EditProgram::route('/{record}/edit'),
        ];
    }
}
