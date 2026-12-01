@php
    $s = \App\Support\Site::settings();
    $locale = app()->getLocale();
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
    $siteName = $s->text('identity.site_name', $locale, true);
    $shortName = $s->text('identity.short_name', $locale, true);
    $seo = $seo ?? [];
    $pageTitle = (blank($seo['title'] ?? null) || ($seo['title'] ?? null) === $siteName) ? $siteName : $seo['title'] . ' | ' . $siteName;
    $noindex = ($seo['noindex'] ?? false) || ($preview ?? false) || config('wisal.noindex') || $s->get('editorial.noindex');
    $header = \App\Support\Site::menu('header', $locale);
    $footer = \App\Support\Site::menu('footer', $locale);
    $other = $locale === 'ar' ? 'en' : 'ar';
    $switchUrl = $alternateUrl ?? route('home', ['locale' => $other]);
    $tokens = \App\Support\Site::tokens();
    $logo = $s->get('identity.logo');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @if (! empty($seo['description']))<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seo['description']), 160) }}">@endif
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        @if (! empty($seo['canonical']))<link rel="canonical" href="{{ $seo['canonical'] }}">@endif
        @foreach ($seo['alternates'] ?? [] as $l => $u)
            <link rel="alternate" hreflang="{{ $l }}" href="{{ $u }}">
        @endforeach
        @if (isset($seo['alternates']['ar']))<link rel="alternate" hreflang="x-default" href="{{ $seo['alternates']['ar'] }}">@endif
    @endif
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $seo['title'] ?? $siteName }}">
    <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta property="og:locale" content="{{ $locale === 'ar' ? 'ar_SA' : 'en_US' }}">
    @if (! empty($seo['canonical']))<meta property="og:url" content="{{ $seo['canonical'] }}">@endif
    @if (! empty($seo['description']))<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seo['description']), 200) }}">@endif
    @if (! empty($seo['image']))<meta property="og:image" content="{{ $seo['image'] }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    @if ($fav = $s->get('identity.favicon'))<link rel="icon" href="{{ \App\Support\Site::storageUrl($fav) }}">@else<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Site::fontUrl() }}">
    <style>:root{--color-primary-runtime:{{ $tokens['--color-primary'] }};--color-secondary-runtime:{{ $tokens['--color-secondary'] }};--color-accent-runtime:{{ $tokens['--color-accent'] }};--color-surface-runtime:{{ $tokens['--color-surface'] }};--font-sans-runtime:{!! e($tokens['--font-sans']) !!};--radius-runtime:{{ $tokens['--radius'] }};}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:start-2 focus:z-50 btn btn-primary">{{ __('site.skip_to_content') }}</a>

@if ($preview ?? false)
    <div class="bg-amber-100 text-amber-900 text-center text-sm font-semibold py-2 px-4" role="status">{{ __('site.preview_banner') }}</div>
@endif

<header class="bg-white/95 backdrop-blur border-b border-line sticky top-0 z-40" x-data="{ open: false }">
    <div class="container-site flex items-center justify-between gap-4 py-3">
        <a href="{{ route('home', ['locale' => $locale]) }}" class="flex items-center gap-2 text-primary no-underline" aria-label="{{ $siteName }}">
            @if ($logo)
                <img src="{{ \App\Support\Site::storageUrl($logo) }}" alt="{{ $siteName }}" class="h-10 w-auto">
            @else
                @include('site.partials.mark', ['size' => 40])
                <span class="flex flex-col leading-tight">
                    <span class="text-2xl font-bold">{{ $shortName }}</span>
                    <span class="hidden text-xs text-muted sm:block">{{ $siteName }}</span>
                </span>
            @endif
        </a>

        <nav class="hidden lg:block" aria-label="{{ __('site.main_nav') }}">
            <ul class="flex items-center gap-1">
                @foreach ($header as $item)
                    <li class="relative" @if ($item['children']) x-data="{ sub: false }" @mouseenter="sub = true" @mouseleave="sub = false" @endif>
                        @if ($item['children'])
                            <button type="button" class="btn btn-ghost min-h-11 px-3 py-2 font-medium" @click="sub = !sub" :aria-expanded="sub.toString()" aria-haspopup="true">
                                {{ $item['label'] }} <span aria-hidden="true">▾</span>
                            </button>
                            <ul x-cloak x-show="sub" @keydown.escape.window="sub = false" class="card absolute top-full start-0 z-50 min-w-56 p-2">
                                @if ($item['url'])<li><a class="block rounded px-3 py-2 hover:bg-primary-soft no-underline" href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>@endif
                                @foreach ($item['children'] as $child)
                                    <li><a class="block rounded px-3 py-2 hover:bg-primary-soft no-underline" href="{{ $child['url'] }}" @if($child['new_tab']) target="_blank" rel="noopener" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @else
                            <a href="{{ $item['url'] }}" @if($item['new_tab']) target="_blank" rel="noopener" @endif @class(['btn btn-ghost min-h-11 px-3 py-2 font-medium', 'bg-primary-soft' => $item['active']]) @if($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}" class="btn btn-ghost min-h-11 px-3 py-2 text-sm">{{ $other === 'en' ? 'English' : 'العربية' }}</a>
            <button type="button" class="btn btn-ghost min-h-11 px-3 lg:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav">
                <span class="sr-only">{{ __('site.menu') }}</span>
                <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>
    <nav id="mobile-nav" x-cloak x-show="open" class="border-t border-line bg-white lg:hidden" aria-label="{{ __('site.main_nav') }}">
        <ul class="container-site flex flex-col py-2">
            @foreach ($header as $item)
                @if ($item['url'])<li><a href="{{ $item['url'] }}" class="block min-h-12 py-3 font-medium no-underline">{{ $item['label'] }}</a></li>@endif
                @foreach ($item['children'] as $child)
                    <li><a href="{{ $child['url'] }}" class="block min-h-12 py-3 ps-4 text-muted no-underline">{{ $child['label'] }}</a></li>
                @endforeach
            @endforeach
        </ul>
    </nav>
</header>

<main id="main" class="flex-1" tabindex="-1">
    @yield('content')
</main>

@php
    $phone = $s->get('contact.phone'); $email = $s->get('contact.email'); $address = $s->text('contact.address', $locale);
    $socials = collect(['x', 'instagram', 'snapchat', 'tiktok', 'youtube', 'linkedin'])->mapWithKeys(fn ($k) => [$k => $s->get('social.' . $k)])->filter();
@endphp
<footer class="mt-16 bg-primary text-white">
    <div class="container-site grid gap-8 py-10 md:grid-cols-3">
        <div>
            <div class="flex items-center gap-2 text-xl font-bold">@include('site.partials.mark', ['size' => 32, 'color' => '#fff', 'color2' => '#BFE3EE']) {{ $siteName }}</div>
            @if ($tag = $s->text('identity.tagline', $locale))<p class="mt-2 text-white/80">{{ $tag }}</p>@endif
        </div>
        @if ($footer->isNotEmpty())
            <nav aria-label="{{ __('site.footer_nav') }}">
                <ul class="grid grid-cols-2 gap-2">
                    @foreach ($footer as $item)
                        @if ($item['url'])<li><a href="{{ $item['url'] }}" class="text-white/90 hover:text-white">{{ $item['label'] }}</a></li>@endif
                    @endforeach
                </ul>
            </nav>
        @endif
        @if ($phone || $email || $address || $socials->isNotEmpty())
            <div class="space-y-1 text-white/90">
                @if ($phone)<p>{{ __('site.contact.phone') }}: <a class="text-white" href="tel:{{ preg_replace('/\s+/', '', $phone) }}" dir="ltr">{{ $phone }}</a></p>@endif
                @if ($email)<p>{{ __('site.contact.email') }}: <a class="text-white" href="mailto:{{ $email }}">{{ $email }}</a></p>@endif
                @if ($address)<p>{{ $address }}</p>@endif
                @if ($socials->isNotEmpty())
                    <ul class="flex flex-wrap gap-3 pt-2">
                        @foreach ($socials as $k => $url)<li><a href="{{ $url }}" target="_blank" rel="noopener" class="text-white underline">{{ __('admin.settings.social_' . $k) }}</a></li>@endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>
    <div class="border-t border-white/15 py-4 text-center text-sm text-white/70">© {{ now()->year }} {{ $siteName }}</div>
</footer>
</body>
</html>
