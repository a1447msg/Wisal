<?php

namespace App\Filament\Resources\Beneficiaries\Pages;

use App\Filament\Resources\Beneficiaries\BeneficiaryResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListBeneficiaries extends ListRecords
{
    protected static string $resource = BeneficiaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label(__('admin.export_csv'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn () => auth()->user()->can('beneficiaries.export'))
                ->url(fn () => route('admin.export.beneficiaries'))->openUrlInNewTab(),
        ];
    }
}
