<?php

namespace App\Filament\Support;

use App\Enums\BlockType;
use App\Models\Document;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Form schema for page blocks: a type selector and type-specific fields,
 * all bilingual. Stored in page_blocks.data (JSON per block type).
 */
class BlockSchema
{
    public static function fields(): array
    {
        $is = fn (BlockType ...$types) => fn (Get $get) => in_array($get('type') instanceof BlockType ? $get('type') : BlockType::tryFrom((string) $get('type')), $types, true);

        $items = fn (bool $withUrl = false, bool $stats = false) => Repeater::make('data.items')
            ->label(__('admin.blocks.items'))
            ->schema(array_filter([
                $stats ? TextInput::make('value')->label(__('admin.blocks.stat_value'))->required()->maxLength(30) : null,
                Bilingual::text($stats ? 'label' : 'title', $stats ? __('admin.blocks.stat_label') : __('admin.blocks.item_title'), true, 120),
                $stats ? null : Bilingual::textarea('text', __('admin.blocks.item_text'), false, 2),
                $withUrl ? TextInput::make('url')->label(__('admin.blocks.link'))->maxLength(500)->rule('regex:/^(https?:\/\/|\/|mailto:|tel:)/i') : null,
            ]))
            ->reorderable()->collapsible()->defaultItems(1)->maxItems(12)
            ->itemLabel(fn (array $state) => $state[$stats ? 'label' : 'title']['ar'] ?? null);

        return [
            Grid::make(3)->schema([
                Select::make('type')->label(__('admin.blocks.type'))->options(BlockType::class)->required()->live()->columnSpan(2),
                Toggle::make('is_visible')->label(__('admin.blocks.visible'))->default(true)->inline(false),
            ]),
            Bilingual::text('data.heading', __('admin.blocks.heading'), false, 150),

            Group::make([
                Bilingual::textarea('data.text', __('admin.blocks.text')),
                Grid::make(2)->schema([
                    Bilingual::text('data.button_label', __('admin.blocks.button_label'), false, 60),
                    TextInput::make('data.button_url')->label(__('admin.blocks.link'))->maxLength(500)->rule('regex:/^(https?:\/\/|\/|mailto:|tel:)/i'),
                ]),
            ])->visible($is(BlockType::Hero, BlockType::Cta)),
            Group::make([MediaPicker::make('data.image_id', __('admin.blocks.image'))])->visible($is(BlockType::Hero, BlockType::Image)),
            Group::make([Bilingual::text('data.caption', __('admin.blocks.caption'))])->visible($is(BlockType::Image)),
            Group::make([Bilingual::rich('data.body', __('admin.blocks.body'))])->visible($is(BlockType::RichText)),
            Group::make([$items(true)])->visible($is(BlockType::Cards)),
            Group::make([$items(false)])->visible($is(BlockType::Steps)),
            Group::make([
                Text::make(__('admin.blocks.stats_warning'))->color('warning'),
                $items(false, true),
            ])->visible($is(BlockType::Stats)),
            Group::make([
                TextInput::make('data.group')->label(__('admin.blocks.faq_group'))->helperText(__('admin.blocks.faq_group_help'))->maxLength(50),
            ])->visible($is(BlockType::Faq)),
            Group::make([
                Select::make('data.document_ids')->label(__('admin.blocks.documents'))->multiple()->searchable()
                    ->options(fn () => Document::query()->latest()->limit(200)->get()->mapWithKeys(fn ($d) => [$d->id => $d->tr('title', 'ar')])),
            ])->visible($is(BlockType::Files)),
            Group::make([
                TextInput::make('data.limit')->label(__('admin.blocks.limit'))->numeric()->minValue(1)->maxValue(12)->default(3),
                Text::make(__('admin.blocks.dynamic_help'))->color('gray'),
            ])->visible($is(BlockType::FeaturedPrograms, BlockType::UpcomingEvents, BlockType::LatestNews)),
            Group::make([Text::make(__('admin.blocks.contact_help'))->color('gray')])->visible($is(BlockType::ContactInfo)),
        ];
    }
}
