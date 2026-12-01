<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Private preview of unpublished content: requires a valid signed URL AND an
 * authenticated user allowed to view the record. Never indexed or cached.
 */
class PreviewController extends Controller
{
    private function useLocale(Request $request): string
    {
        $locale = in_array($request->query('lang'), config('wisal.locales'), true) ? $request->query('lang') : 'ar';
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return $locale;
    }

    public function page(Request $request, Page $page)
    {
        abort_unless($request->user()->can('view', $page), 403);
        $locale = $this->useLocale($request);

        return app(PageController::class)->render($page, $locale, true)
            ->with('previewBanner', true);
    }

    public function offering(Request $request, string $type, int $id)
    {
        $class = ['program' => Program::class, 'event' => Event::class, 'post' => Post::class][$type];
        $item = $class::withTrashed()->with('image')->findOrFail($id);
        abort_unless($request->user()->can('view', $item), 403);
        $this->useLocale($request);
        [$view, $route, $register] = match ($type) {
            'program' => ['site.programs.show', 'programs.show', 'programs.register'],
            'event' => ['site.events.show', 'events.show', 'events.register'],
            'post' => ['site.news.show', 'news.show', null],
        };

        return app(ListingController::class)->detail($item, $view, $route, $register, true);
    }
}
