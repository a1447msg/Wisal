<?php

namespace App\Models\Concerns;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Draft / published / archived workflow with optional scheduled publishing
 * (published_at in the future = scheduled). English is published separately
 * through the en_enabled flag AND a filled English title.
 */
trait Publishable
{
    public function initializePublishable(): void
    {
        $this->casts['status'] = ContentStatus::class;
        $this->casts['published_at'] = 'datetime';
        $this->casts['en_enabled'] = 'boolean';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($this->getTable() . '.status', ContentStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull($this->getTable() . '.published_at')
                ->orWhere($this->getTable() . '.published_at', '<=', now()));
    }

    /** Published and available in the given locale. */
    public function scopeVisibleIn(Builder $query, string $locale): Builder
    {
        $query->published();
        if ($locale !== 'ar') {
            $query->where($this->getTable() . '.en_enabled', true)
                ->whereNotNull($this->getTable() . '.title->' . $locale)
                ->where($this->getTable() . '.title->' . $locale, '!=', '');
        }

        return $query;
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function isAvailableIn(string $locale): bool
    {
        if (! $this->isPublished()) {
            return false;
        }
        if ($locale === 'ar') {
            return true;
        }

        return (bool) $this->en_enabled && $this->tr('title', $locale) !== null;
    }
}
