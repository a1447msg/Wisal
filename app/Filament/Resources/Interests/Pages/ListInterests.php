<?php

namespace App\Filament\Resources\Interests\Pages;

use App\Filament\Resources\Interests\InterestSubmissionResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListInterests extends ListRecords
{
    protected static string $resource = InterestSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label(__('admin.export_csv'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn () => auth()->user()->can('interests.export'))
                ->url(fn () => route('admin.export.interests'))->openUrlInNewTab(),
        ];
    }
}
