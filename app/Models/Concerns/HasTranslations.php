<?php

namespace App\Models\Concerns;

/**
 * Lightweight bilingual attributes stored as JSON {"ar": "...", "en": "..."}.
 * Never falls back silently from English to Arabic: callers decide what to do
 * when a translation is missing (see hasTranslation()).
 *
 * @property array<int,string> $translatable
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->translatable ?? [] as $attr) {
            $this->casts[$attr] = 'array';
        }
    }

    public function tr(string $attribute, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->getAttribute($attribute);
        if (! is_array($value)) {
            return null;
        }
        $text = $value[$locale] ?? null;

        return filled($text) ? (string) $text : null;
    }

    public function hasTranslation(string $locale, ?array $attributes = null): bool
    {
        foreach ($attributes ?? $this->requiredTranslatable() as $attr) {
            if ($this->tr($attr, $locale) === null) {
                return false;
            }
        }

        return true;
    }

    /** Attributes that must be filled for a locale to be considered complete. */
    public function requiredTranslatable(): array
    {
        return property_exists($this, 'requiredTranslatable') ? $this->requiredTranslatable : [($this->translatable ?? ['title'])[0]];
    }

    /** Percentage of translatable attributes filled for a locale (where Arabic is filled). */
    public function translationCompleteness(string $locale = 'en'): int
    {
        $total = 0;
        $done = 0;
        foreach ($this->translatable ?? [] as $attr) {
            if ($this->tr($attr, 'ar') === null) {
                continue;
            }
            $total++;
            if ($this->tr($attr, $locale) !== null) {
                $done++;
            }
        }

        return $total === 0 ? 0 : (int) round($done * 100 / $total);
    }
}
