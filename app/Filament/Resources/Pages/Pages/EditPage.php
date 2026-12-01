<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\Publishing;
use App\Services\Audit;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\URL;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview_ar')->label(__('admin.preview') . ' (ع)')->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => URL::temporarySignedRoute('preview.page', now()->addMinutes(30), ['page' => $this->record->id, 'lang' => 'ar']), shouldOpenInNewTab: true),
            Action::make('preview_en')->label(__('admin.preview') . ' (EN)')->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => URL::temporarySignedRoute('preview.page', now()->addMinutes(30), ['page' => $this->record->id, 'lang' => 'en']), shouldOpenInNewTab: true),
            DeleteAction::make()->hidden(fn () => $this->record->isSystem() || $this->record->children()->exists()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Publishing::enforce($data, 'pages', $this->record);
    }

    protected function afterSave(): void
    {
        $this->record->refresh();
        $this->record->revisions()->create(['user_id' => auth()->id(), 'snapshot' => $this->record->toSnapshot()]);
        // keep the 30 most recent revisions
        $this->record->revisions()->skip(30)->take(PHP_INT_MAX)->get()->each->delete();
        Audit::log('page.updated', $this->record, ['status' => $this->record->status?->value]);
    }
}
