<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Services\Audit;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewRegistration extends ViewRecord
{
    protected static string $resource = RegistrationResource::class;

    protected function resolveRecord(int|string $key): \Illuminate\Database\Eloquent\Model
    {
        return parent::resolveRecord($key)->load(['statusChanges.user', 'answers', 'consents', 'beneficiary.neighborhood', 'beneficiary.ageGroup', 'decider', 'formVersion', 'registrable']);
    }

    protected function getHeaderActions(): array
    {
        return [
            RegistrationResource::changeStatusAction()->after(fn () => $this->redirect(RegistrationResource::getUrl('view', ['record' => $this->record]))),
            Action::make('notes')->label(__('admin.registrations.edit_notes'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->visible(fn () => auth()->user()->can('update', $this->record))
                ->fillForm(fn () => ['internal_notes' => $this->record->internal_notes])
                ->schema([Textarea::make('internal_notes')->label(__('admin.registrations.internal_notes'))->rows(5)->maxLength(5000)])
                ->action(function (array $data) {
                    abort_unless(auth()->user()->can('update', $this->record), 403);
                    $this->record->forceFill(['internal_notes' => $data['internal_notes']])->save();
                    Audit::log('registration.notes_updated', $this->record);
                    Notification::make()->title(__('admin.saved'))->success()->send();
                }),
        ];
    }
}
