<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Audience;
use App\Models\Category;
use App\Models\Event;
use App\Models\Neighborhood;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Services\RegistrationFormSchema;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    private function systemPage(string $key): Page
    {
        $page = Page::system($key);
        abort_unless($page && Site::pageEnabled($page) && $page->isPublished(), 404);
        if (! Site::isPageVisible($page, app()->getLocale())) {
            abort(response()->view('site.unavailable', ['arabicUrl' => route($key === 'news' ? 'news.index' : $key . '.index', ['locale' => 'ar']), 'title' => $page->tr('title', 'ar')], 404));
        }
        $page->load(['blocks' => fn ($q) => $q->where('is_visible', true)]);

        return $page;
    }

    private function applyFilters(Builder $q, Request $request): array
    {
        $locale = app()->getLocale();
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q')), 0, 80),
            'category' => $request->query('category'),
            'audience' => $request->query('audience'),
            'neighborhood' => $request->query('neighborhood'),
            'kind' => in_array($request->query('kind'), ['program', 'service'], true) ? $request->query('kind') : null,
        ];
        $q->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where("title->$locale", 'like', '%' . $filters['q'] . '%')->orWhere("summary->$locale", 'like', '%' . $filters['q'] . '%')))
            ->when($filters['category'], fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->when($filters['audience'], fn ($q, $v) => $q->whereHas('audiences', fn ($c) => $c->where('slug', $v)))
            ->when($filters['neighborhood'], fn ($q, $v) => $q->whereHas('neighborhoods', fn ($c) => $c->where('slug', $v)));

        return $filters;
    }

    private function filterOptions(): array
    {
        $locale = app()->getLocale();
        $label = fn ($m) => [$m->slug => $m->tr('name', $locale) ?? $m->tr('name', 'ar')];

        return [
            'categories' => Category::query()->active()->where('scope', 'program')->get()->mapWithKeys($label)->all(),
            'audiences' => Audience::query()->active()->get()->mapWithKeys($label)->all(),
            'neighborhoods' => Neighborhood::query()->active()->get()->mapWithKeys($label)->all(),
        ];
    }

    private function seo(Page $page, string $routeName): array
    {
        $locale = app()->getLocale();

        return [
            'title' => $page->tr('seo_title', $locale) ?? $page->tr('title', $locale),
            'description' => $page->tr('seo_description', $locale) ?? $page->tr('excerpt', $locale),
            'canonical' => route($routeName, ['locale' => $locale]),
            'alternates' => collect(config('wisal.locales'))->filter(fn ($l) => $page->isAvailableIn($l))->mapWithKeys(fn ($l) => [$l => route($routeName, ['locale' => $l])])->all(),
        ];
    }

    public function programs(Request $request)
    {
        $locale = app()->getLocale();
        $page = $this->systemPage('programs');
        $query = Program::query()->visibleIn($locale)->with(['image', 'category', 'audiences'])->orderByDesc('is_featured')->orderBy('sort')->orderByDesc('id');
        $filters = $this->applyFilters($query, $request);
        if ($filters['kind']) {
            $query->where('kind', $filters['kind']);
        }

        return view('site.programs.index', [
            'page' => $page,
            'items' => $query->paginate(12)->withQueryString(),
            'filters' => $filters,
            'options' => $this->filterOptions(),
            'seo' => $this->seo($page, 'programs.index'),
            'alternateUrl' => route('programs.index', ['locale' => $locale === 'ar' ? 'en' : 'ar']),
        ]);
    }

    public function events(Request $request)
    {
        $locale = app()->getLocale();
        $page = $this->systemPage('events');
        $when = $request->query('when') === 'past' ? 'past' : 'upcoming';
        $query = Event::query()->visibleIn($locale)->with(['image', 'audiences'])->{$when}();
        $filters = $this->applyFilters($query, $request);

        return view('site.events.index', [
            'page' => $page,
            'items' => $query->paginate(12)->withQueryString(),
            'filters' => $filters + ['when' => $when],
            'options' => $this->filterOptions(),
            'seo' => $this->seo($page, 'events.index'),
            'alternateUrl' => route('events.index', ['locale' => $locale === 'ar' ? 'en' : 'ar']),
        ]);
    }

    public function news()
    {
        abort_unless(Site::settings()->enabled('news'), 404);
        $locale = app()->getLocale();
        $page = $this->systemPage('news');

        return view('site.news.index', [
            'page' => $page,
            'items' => Post::query()->visibleIn($locale)->with('image')->orderByDesc('published_at')->orderByDesc('id')->paginate(9),
            'seo' => $this->seo($page, 'news.index'),
            'alternateUrl' => route('news.index', ['locale' => $locale === 'ar' ? 'en' : 'ar']),
        ]);
    }

    public function program(string $slug)
    {
        $item = Program::query()->where('slug', $slug)->with(['image', 'category', 'audiences', 'neighborhoods', 'events' => fn ($q) => $q->published()->upcoming()])->firstOrFail();

        return $this->detail($item, 'site.programs.show', 'programs.show', 'programs.register');
    }

    public function event(string $slug)
    {
        $item = Event::query()->where('slug', $slug)->with(['image', 'category', 'audiences', 'neighborhoods', 'program'])->firstOrFail();

        return $this->detail($item, 'site.events.show', 'events.show', 'events.register');
    }

    public function post(string $slug)
    {
        abort_unless(Site::settings()->enabled('news'), 404);
        $item = Post::query()->where('slug', $slug)->with('image')->firstOrFail();

        return $this->detail($item, 'site.news.show', 'news.show', null);
    }

    public function detail(Model $item, string $view, string $route, ?string $registerRoute, bool $preview = false)
    {
        $locale = app()->getLocale();
        if (! $preview && ! $item->isAvailableIn($locale)) {
            abort_unless($item->isAvailableIn('ar'), 404);

            return response()->view('site.unavailable', ['arabicUrl' => route($route, ['locale' => 'ar', 'slug' => $item->slug]), 'title' => $item->tr('title', 'ar')], 404);
        }
        $other = $locale === 'ar' ? 'en' : 'ar';

        return view($view, [
            'item' => $item,
            'preview' => $preview,
            'schema' => $registerRoute ? new RegistrationFormSchema($item) : null,
            'registerUrl' => $registerRoute ? route($registerRoute, ['locale' => $locale, 'slug' => $item->slug]) : null,
            'seo' => [
                'title' => $item->tr('title', $locale),
                'description' => $item->tr('seo_description', $locale) ?? $item->tr('summary', $locale) ?? $item->tr('excerpt', $locale),
                'image' => $item->image?->url(),
                'canonical' => route($route, ['locale' => $locale, 'slug' => $item->slug]),
                'alternates' => collect(config('wisal.locales'))->filter(fn ($l) => $item->isAvailableIn($l))->mapWithKeys(fn ($l) => [$l => route($route, ['locale' => $l, 'slug' => $item->slug])])->all(),
                'type' => 'article',
            ],
            'alternateUrl' => $item->isAvailableIn($other) ? route($route, ['locale' => $other, 'slug' => $item->slug]) : null,
        ]);
    }
}
