@php
    $locale = app()->getLocale();
    $state = $item->registrationState();
    $isEvent = $item instanceof \App\Models\Event;
    $remaining = $item->remainingSeats();
@endphp
<section class="wave-bg border-b border-line">
    <div class="container-site py-10 sm:py-14">
        <nav aria-label="{{ __('site.breadcrumb') }}" class="mb-4 text-sm text-muted">
            <a href="{{ route($isEvent ? 'events.index' : 'programs.index', ['locale' => $locale]) }}" class="text-primary">{{ $isEvent ? __('site.events.title') : __('site.programs.title') }}</a>
        </nav>
        <div class="flex flex-wrap gap-2">
            @if (! $isEvent && $item->kind)<span class="chip">{{ __('site.programs.kind_' . $item->kind) }}</span>@endif
            @if ($item->category && ($c = $item->category->tr('name')))<span class="chip">{{ $c }}</span>@endif
            @include('site.partials.registration-state', ['state' => $state])
        </div>
        <h1 class="mt-3 text-3xl sm:text-4xl">{{ $item->tr('title') }}</h1>
        @if ($sum = $item->tr('summary'))<p class="mt-3 max-w-3xl text-lg text-muted">{{ $sum }}</p>@endif
        @if ($item->acceptsSubmissions() && ! ($preview ?? false))
            <a href="#register" class="btn btn-primary mt-6">{{ $state === 'waitlist' ? __('site.registration.join_waitlist') : __('site.registration.register_now') }}</a>
        @endif
    </div>
</section>

<div class="container-site grid gap-8 py-10 lg:grid-cols-3">
    <div class="space-y-8 lg:col-span-2">
        @if ($item->image && $item->image->isPublic())
            <img src="{{ $item->image->url() }}" alt="{{ $item->image->altText() }}" class="w-full shadow-sm" style="border-radius: var(--radius-brand)" width="{{ $item->image->width }}" height="{{ $item->image->height }}">
        @endif
        @if ($d = $item->tr('description'))
            <div class="prose-site">{!! \App\Services\Html::clean($d) !!}</div>
        @endif
        @if ($c = $item->tr('conditions'))
            <section><h2 class="section-title mb-3">{{ __('site.programs.conditions') }}</h2><div class="prose-site">{!! \App\Services\Html::clean($c) !!}</div></section>
        @endif
        @if (! $isEvent && $item->relationLoaded('events') && $item->events->isNotEmpty())
            <section>
                <h2 class="section-title mb-4">{{ __('site.programs.related_events') }}</h2>
                <ul class="grid gap-4 sm:grid-cols-2">@foreach ($item->events->filter(fn ($e) => $e->isAvailableIn($locale)) as $ev)<li>@include('site.partials.offering-card', ['item' => $ev->load('audiences', 'image'), 'route' => 'events.show'])</li>@endforeach</ul>
            </section>
        @endif

        @if ($item->acceptsSubmissions())
            @if ($preview ?? false)
                <p class="card p-4 text-muted">{{ __('site.preview_form_hidden') }}</p>
            @else
                @include('site.partials.registration-form', ['schema' => $schema, 'registerUrl' => $registerUrl, 'state' => $state])
            @endif
        @elseif ($state !== 'disabled')
            <p class="card p-5 font-semibold">{{ __('site.registration_state_long.' . $state) }}
                @if ($state === 'upcoming' && $item->registration_opens_at) {{ \App\Support\Site::date($item->registration_opens_at, 'j F Y g:i a') }} @endif
            </p>
        @endif
    </div>

    <aside class="space-y-4">
        <div class="card p-5">
            <h2 class="mb-3 text-lg">{{ __('site.programs.details') }}</h2>
            <dl class="space-y-3 text-sm">
                @if ($isEvent)
                    <div><dt class="font-semibold">{{ __('site.events.when') }}</dt><dd>{{ \App\Support\Site::date($item->starts_at, 'l j F Y · g:i a') }}@if ($item->ends_at) — {{ \App\Support\Site::date($item->ends_at, $item->ends_at->isSameDay($item->starts_at) ? 'g:i a' : 'j F Y · g:i a') }}@endif</dd></div>
                @elseif ($item->starts_on || $item->ends_on)
                    <div><dt class="font-semibold">{{ __('site.programs.period') }}</dt><dd>{{ \App\Support\Site::date($item->starts_on) }}@if ($item->ends_on) — {{ \App\Support\Site::date($item->ends_on) }}@endif</dd></div>
                @endif
                @if ($sch = $item->tr('schedule_text'))<div><dt class="font-semibold">{{ __('site.programs.schedule') }}</dt><dd>{{ $sch }}</dd></div>@endif
                @if ($loc = $item->tr('location_name'))
                    <div><dt class="font-semibold">{{ __('site.programs.location') }}</dt><dd>{{ $loc }} @if($item->location_url)<a href="{{ $item->location_url }}" target="_blank" rel="noopener" class="text-primary">({{ __('site.contact.map') }})</a>@endif</dd></div>
                @endif
                @if ($item->audiences->isNotEmpty())
                    <div><dt class="font-semibold">{{ __('site.programs.audience') }}</dt><dd>{{ $item->audiences->map(fn ($a) => $a->tr('name') ?? $a->tr('name', 'ar'))->implode('، ') }}</dd></div>
                @endif
                @if ($item->neighborhoods->isNotEmpty())
                    <div><dt class="font-semibold">{{ __('site.programs.neighborhoods') }}</dt><dd>{{ $item->neighborhoods->map(fn ($a) => $a->tr('name') ?? $a->tr('name', 'ar'))->implode('، ') }}</dd></div>
                @endif
                @if ($state !== 'disabled' && $item->capacity)
                    <div><dt class="font-semibold">{{ __('site.programs.capacity') }}</dt><dd>{{ $item->capacity }} @if (in_array($state, ['open'], true)) ({{ __('site.programs.remaining', ['n' => $remaining]) }}) @endif</dd></div>
                @endif
                @if ($state !== 'disabled' && $item->registration_closes_at)
                    <div><dt class="font-semibold">{{ __('site.programs.closes') }}</dt><dd>{{ \App\Support\Site::date($item->registration_closes_at, 'j F Y g:i a') }}</dd></div>
                @endif
            </dl>
        </div>
    </aside>
</div>
