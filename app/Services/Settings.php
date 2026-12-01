<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Editorial settings stored in the database (cached). Never store secrets here.
 */
class Settings
{
    private const CACHE_KEY = 'wisal.settings.v1';

    private ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }
        $stored = [];
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (\Throwable) {
            // database not migrated yet – fall back to defaults
        }

        return $this->loaded = array_merge(config('wisal.defaults', []), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return $value ?? $default;
    }

    /** Localized setting value (array {ar,en}). No silent cross-language fallback unless asked. */
    public function text(string $key, ?string $locale = null, bool $fallbackToArabic = false): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->get($key);
        if (! is_array($value)) {
            return filled($value) ? (string) $value : null;
        }
        $text = $value[$locale] ?? null;
        if (blank($text) && $fallbackToArabic) {
            $text = $value['ar'] ?? null;
        }

        return filled($text) ? (string) $text : null;
    }

    public function enabled(string $feature): bool
    {
        return (bool) $this->get('features.' . $feature, false);
    }

    public function set(array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['group' => explode('.', $key)[0], 'value' => $value, 'updated_by' => $userId],
            );
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }
}
