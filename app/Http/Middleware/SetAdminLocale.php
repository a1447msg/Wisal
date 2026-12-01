<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin panel language follows the user's preference (RTL for Arabic, LTR for English). */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('admin_locale', config('wisal.default_locale'));
        if (! in_array($locale, config('wisal.locales'), true)) {
            $locale = config('wisal.default_locale');
        }
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
