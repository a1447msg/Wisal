<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Page;
use App\Services\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Public-site helpers: navigation, feature visibility of system pages, design tokens.
 */
class Site
{
    /** System pages controlled by a feature toggle. */
    public const FEATURE_PAGES = ['news' => 'news', 'volunteer' => 'volunteer', 'partners' => 'partners', 'governance' => 'governance', 'faq' => 'faq'];

    public static function settings(): Settings
    {
        return app(Settings::class);
    }

    public static function pageEnabled(Page $page): bool
    {
        $feature = self::FEATURE_PAGES[$page->system_key] ?? null;

        return $feature === null || self::settings()->enabled($feature);
    }

    public static function isPageVisible(?Page $page, string $locale): bool
    {
        return $page && $page->isAvailableIn($locale) && self::pageEnabled($page)
            && (! $page->parent || self::isPageVisible($page->parent, $locale));
    }

    /** @return Collection<int, array{label:string,url:string,new_tab:bool,active:bool,children:array}> */
    public static function menu(string $location, string $locale): Collection
    {
        $items = MenuItem::query()->where('location', $location)->whereNull('parent_id')->where('is_visible', true)
            ->with(['page.parent.parent', 'children' => fn ($q) => $q->where('is_visible', true)->with('page.parent.parent')])
            ->orderBy('sort')->get();

        return $items->map(fn (MenuItem $item) => self::menuEntry($item, $locale))->filter()->values();
    }

    private static function menuEntry(MenuItem $item, string $locale): ?array
    {
        $label = $item->tr('label', $locale);
        if (! $label) {
            return null; // no translation → hide rather than show Arabic in the English menu
        }
        $url = null;
        if ($item->link_type === 'page') {
            if (! self::isPageVisible($item->page, $locale)) {
                $url = null;
            } else {
                $url = $item->page->url($locale);
            }
        } else {
            $url = $item->url ? (str_starts_with($item->url, '/') ? url($item->url) : $item->url) : null;
        }
        $children = $item->relationLoaded('children') ? $item->children->map(fn ($c) => self::menuEntry($c, $locale))->filter()->values()->all() : [];
        if (! $url && $children === []) {
            return null;
        }
        $current = url()->current();

        return [
            'label' => $label,
            'url' => $url,
            'new_tab' => $item->open_in_new_tab,
            'active' => $url && ($current === $url || ($url !== route('home', ['locale' => $locale]) && str_starts_with($current, $url))),
            'children' => $children,
        ];
    }

    /** CSS custom properties generated from identity settings (design tokens). */
    public static function tokens(): array
    {
        $s = self::settings();
        $hex = fn ($k, $d) => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $s->get($k)) ? $s->get($k) : $d;

        return [
            '--color-primary' => $hex('identity.color_primary', '#0B5563'),
            '--color-secondary' => $hex('identity.color_secondary', '#2F7FA3'),
            '--color-accent' => $hex('identity.color_accent', '#B4501C'),
            '--color-surface' => $hex('identity.color_surface', '#F6F3EC'),
            '--font-sans' => "'" . (array_key_exists($s->get('identity.font'), config('wisal.fonts')) ? $s->get('identity.font') : 'IBM Plex Sans Arabic') . "', 'Segoe UI', Tahoma, sans-serif",
            '--radius' => config('wisal.radius_options')[$s->get('identity.radius')] ?? '12px',
        ];
    }

    public static function fontUrl(): string
    {
        $font = self::settings()->get('identity.font');
        $q = config('wisal.fonts')[$font] ?? config('wisal.fonts')['IBM Plex Sans Arabic'];

        return 'https://fonts.googleapis.com/css2?family=' . $q . '&display=swap';
    }

    public static function date(?\DateTimeInterface $date, string $format = 'j F Y'): string
    {
        if (! $date) {
            return '';
        }

        return \Illuminate\Support\Carbon::instance($date)->timezone(config('wisal.display_timezone'))->locale(app()->getLocale())->translatedFormat($format);
    }

    public static function storageUrl(?string $path): ?string
    {
        return $path ? asset('storage/' . ltrim($path, '/')) : null;
    }

    public static function flushCaches(): void
    {
        Cache::forget('wisal.settings.v1');
    }
}
