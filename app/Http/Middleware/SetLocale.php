<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');
        if (! in_array($locale, config('wisal.locales'), true)) {
            abort(404);
        }
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        URL::defaults(['locale' => $locale]);
        $request->route()->forgetParameter('locale');

        $response = $next($request);
        // Remember the visitor's choice for the language-neutral entry "/".
        $response->headers->setCookie(cookie('wisal_locale', $locale, 60 * 24 * 365, null, null, null, false, false, 'lax'));

        return $response;
    }
}
