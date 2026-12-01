<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\TracksAuthor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasTranslations, Publishable, SoftDeletes, TracksAuthor;

    /** System pages whose slug & key are fixed because routes depend on them. */
    public const SYSTEM_PAGES = ['home', 'about', 'programs', 'events', 'news', 'volunteer', 'partners', 'governance', 'faq', 'contact', 'privacy', 'terms'];

    protected array $translatable = ['title', 'excerpt', 'seo_title', 'seo_description'];

    protected $fillable = ['parent_id', 'system_key', 'slug', 'title', 'excerpt', 'seo_title', 'seo_description', 'og_image_id', 'status', 'published_at', 'en_enabled', 'show_in_sitemap', 'sort', 'created_by', 'updated_by'];

    protected $casts = ['show_in_sitemap' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class)->orderBy('sort');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->latest('created_at');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    public function isSystem(): bool
    {
        return $this->system_key !== null;
    }

    /** Hierarchical path, e.g. "about/board". Home has an empty path. */
    public function path(): string
    {
        if ($this->system_key === 'home') {
            return '';
        }
        $segments = [$this->slug];
        $parent = $this->parent;
        $guard = 0;
        while ($parent && $guard++ < 10) {
            if ($parent->system_key !== 'home') {
                array_unshift($segments, $parent->slug);
            }
            $parent = $parent->parent;
        }

        return implode('/', $segments);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = $this->path();

        return $path === '' ? route('home', ['locale' => $locale]) : route('page', ['locale' => $locale, 'path' => $path]);
    }

    public static function system(string $key): ?self
    {
        return static::query()->where('system_key', $key)->first();
    }

    /** Snapshot used by the revision history. */
    public function toSnapshot(): array
    {
        return [
            'page' => $this->only(['slug', 'title', 'excerpt', 'seo_title', 'seo_description', 'og_image_id', 'en_enabled', 'show_in_sitemap', 'parent_id']),
            'blocks' => $this->blocks()->get(['type', 'data', 'is_visible', 'sort'])->toArray(),
        ];
    }
}
