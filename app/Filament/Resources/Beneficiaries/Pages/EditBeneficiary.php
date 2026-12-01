<?php

namespace App\Filament\Resources\Beneficiaries\Pages;

use App\Filament\Resources\Beneficiaries\BeneficiaryResource;
use App\Models\Beneficiary;
use App\Services\Audit;
use Filament\Resources\Pages\EditRecord;

class EditBeneficiary extends EditRecord
{
    protected static string $resource = BeneficiaryResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        abort_if($this->record->isAnonymized(), 403);
        $data['name_key'] = Beneficiary::nameKey($data['full_name']);

        return $data;
    }

    protected function afterSave(): void
    {
        // Correction of personal data is audited (field names only).
        Audit::log('beneficiary.corrected', $this->record, ['fields' => array_keys($this->record->getChanges())]);
    }
}
