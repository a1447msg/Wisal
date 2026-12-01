<?php

namespace App\Filament\Resources\Beneficiaries\Pages;

use App\Filament\Resources\Beneficiaries\BeneficiaryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBeneficiary extends ViewRecord
{
    protected static string $resource = BeneficiaryResource::class;

    protected function resolveRecord(int|string $key): \Illuminate\Database\Eloquent\Model
    {
        return parent::resolveRecord($key)->load(['registrations.registrable', 'neighborhood', 'ageGroup']);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->visible(fn () => ! $this->record->isAnonymized() && auth()->user()->can('update', $this->record)),
            BeneficiaryResource::eraseAction(),
        ];
    }
}
