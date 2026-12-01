<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Services\Settings;
use App\Support\Site;

class SeoController extends Controller
{
    private function noindex(): bool
    {
        return config('wisal.noindex') || app(Settings::class)->get('editorial.noindex');
    }

    public function robots()
    {
        $body = $this->noindex()
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow: /admin\nDisallow: /preview\nDisallow: /account\nDisallow: /ar/registration\nDisallow: /en/registration\n\nSitemap: " . route('sitemap') . "\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Only actually published, locale-available URLs, with hreflang alternates. */
    public function sitemap()
    {
        $entries = [];
        if (! $this->noindex()) {
            $add = function (array $urls, $updated) use (&$entries) {
                if ($urls === []) {
                    return;
                }
                foreach ($urls as $locale => $url) {
                    $entries[] = ['loc' => $url, 'lastmod' => $updated?->toAtomString(), 'alternates' => $urls];
                }
            };
            $locales = config('wisal.locales');
            foreach (Page::query()->published()->where('show_in_sitemap', true)->with('parent.parent')->get() as $page) {
                $urls = [];
                foreach ($locales as $l) {
                    if (Site::isPageVisible($page, $l)) {
                        $urls[$l] = $page->url($l);
                    }
                }
                $add($urls, $page->updated_at);
            }
            $programsOn = Site::isPageVisible(Page::system('programs'), 'ar');
            $eventsOn = Site::isPageVisible(Page::system('events'), 'ar');
            foreach ([[Program::class, 'programs.show', $programsOn], [Event::class, 'events.show', $eventsOn], [Post::class, 'news.show', Site::settings()->enabled('news')]] as [$class, $route, $enabled]) {
                if (! $enabled) {
                    continue;
                }
                foreach ($class::query()->published()->get() as $item) {
                    $urls = [];
                    foreach ($locales as $l) {
                        if ($item->isAvailableIn($l)) {
                            $urls[$l] = route($route, ['locale' => $l, 'slug' => $item->slug]);
                        }
                    }
                    $add($urls, $item->updated_at);
                }
            }
        }

        return response()->view('site.sitemap', ['entries' => $entries], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
