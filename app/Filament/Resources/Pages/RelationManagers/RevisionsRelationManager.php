<?php

namespace App\Filament\Resources\Pages\RelationManagers;

use App\Models\Page;
use App\Models\PageRevision;
use App\Services\Audit;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.pages.revisions');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.date'))->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('user.name')->label(__('admin.fields.user'))->placeholder('—'),
                TextColumn::make('snapshot.page.title.ar')->label(__('admin.fields.title')),
                TextColumn::make('blocks_count')->label(__('admin.pages.blocks'))->state(fn (PageRevision $r) => count($r->snapshot['blocks'] ?? [])),
                TextColumn::make('note')->label(__('admin.fields.note'))->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('restore')->label(__('admin.pages.restore_revision'))->icon('heroicon-o-arrow-uturn-left')
                    ->requiresConfirmation()->modalDescription(__('admin.pages.restore_help'))
                    ->visible(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->action(function (PageRevision $record) {
                        /** @var Page $page */
                        $page = $this->getOwnerRecord();
                        abort_unless(auth()->user()->can('update', $page), 403);
                        DB::transaction(function () use ($page, $record) {
                            $snap = $record->snapshot;
                            $pageData = collect($snap['page'] ?? [])->except($page->isSystem() ? ['slug', 'parent_id'] : [])->all();
                            if (! auth()->user()->can('pages.publish')) {
                                unset($pageData['en_enabled']);
                            }
                            $page->fill($pageData)->save();
                            $page->blocks()->delete();
                            foreach ($snap['blocks'] ?? [] as $block) {
                                $page->blocks()->create($block);
                            }
                            $page->revisions()->create(['user_id' => auth()->id(), 'snapshot' => $page->fresh()->toSnapshot(), 'note' => 'restored #' . $record->id]);
                        });
                        Audit::log('page.revision_restored', $page, ['revision' => $record->id]);
                        Notification::make()->title(__('admin.pages.restored'))->success()->send();
                        $this->redirect(\App\Filament\Resources\Pages\PageResource::getUrl('edit', ['record' => $page]));
                    }),
            ]);
    }
}
