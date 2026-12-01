<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Site;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home()
    {
        $page = Page::system('home');
        abort_unless($page && $page->isPublished(), 404);

        return $this->render($page, app()->getLocale());
    }

    public function show(string $path)
    {
        $locale = app()->getLocale();
        $page = $this->resolve($path);
        abort_unless($page && $page->isPublished() && Site::pageEnabled($page), 404);

        return $this->render($page, $locale);
    }

    /** Walks the hierarchy segment by segment ("about/board"). */
    public function resolve(string $path): ?Page
    {
        $parent = null;
        $page = null;
        foreach (explode('/', trim($path, '/')) as $segment) {
            $page = Page::query()->where('slug', $segment)
                ->where(fn ($q) => $parent ? $q->where('parent_id', $parent->id) : $q->whereNull('parent_id')->orWhereHas('parent', fn ($p) => $p->where('system_key', 'home')))
                ->first();
            if (! $page) {
                return null;
            }
            $parent = $page;
        }

        return $page && $page->path() === trim($path, '/') ? $page : null;
    }

    public function render(Page $page, string $locale, bool $preview = false)
    {
        if (! $preview && ! Site::isPageVisible($page, $locale)) {
            if ($locale !== 'ar' && Site::isPageVisible($page, 'ar')) {
                return response()->view('site.unavailable', ['arabicUrl' => $page->url('ar'), 'title' => $page->tr('title', 'ar')], 404);
            }
            abort(404);
        }
        $page->load(['blocks' => fn ($q) => $q->where('is_visible', true), 'ogImage', 'children' => fn ($q) => $q->orderBy('sort')]);
        $other = $locale === 'ar' ? 'en' : 'ar';

        return view('site.page', [
            'page' => $page,
            'preview' => $preview,
            'seo' => [
                'title' => $page->tr('seo_title', $locale) ?? $page->tr('title', $locale),
                'description' => $page->tr('seo_description', $locale) ?? $page->tr('excerpt', $locale),
                'image' => $page->ogImage?->url(),
                'canonical' => $page->url($locale),
                'alternates' => collect(config('wisal.locales'))->filter(fn ($l) => $page->isAvailableIn($l))->mapWithKeys(fn ($l) => [$l => $page->url($l)])->all(),
            ],
            'alternateUrl' => $page->isAvailableIn($other) ? $page->url($other) : null,
            'children' => $page->children->filter(fn (Page $c) => Site::isPageVisible($c, $locale)),
        ]);
    }
}
