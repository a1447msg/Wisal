<?php

namespace App\Models;

use App\Enums\BlockType;
use Illuminate\Database\Eloquent\Model;

class PageBlock extends Model
{
    protected $fillable = ['page_id', 'type', 'data', 'is_visible', 'sort'];

    protected $casts = ['data' => 'array', 'is_visible' => 'boolean', 'type' => BlockType::class];

    protected static function booted(): void
    {
        static::saving(function (PageBlock $block) {
            $data = $block->data ?? [];
            foreach (['body'] as $key) {
                if (isset($data[$key]) && is_array($data[$key])) {
                    $data[$key] = \App\Services\Html::cleanBilingual($data[$key]);
                }
            }
            $block->data = $data;
        });
    }

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    /** Localized string inside data, e.g. t('heading'). No silent fallback to Arabic. */
    public function t(string $key, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = data_get($this->data, $key . '.' . $locale);

        return filled($value) ? (string) $value : null;
    }

    public function items(): array
    {
        return array_values(array_filter((array) data_get($this->data, 'items', []), 'is_array'));
    }
}
