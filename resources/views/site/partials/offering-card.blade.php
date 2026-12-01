@php($locale = app()->getLocale())
@php($state = $item->registrationState())
<article class="card flex h-full flex-col overflow-hidden">
    @if ($item->image && $item->image->isPublic())
        <img src="{{ $item->image->url() }}" alt="{{ $item->image->altText() }}" loading="lazy" class="aspect-[16/9] w-full object-cover">
    @else
        <div class="wave-bg flex aspect-[16/9] w-full items-center justify-center bg-primary-soft" aria-hidden="true">@include('site.partials.mark', ['size' => 56])</div>
    @endif
    <div class="flex flex-1 flex-col p-5">
        <div class="mb-2 flex flex-wrap gap-2">
            @if ($item instanceof \App\Models\Event)
                <span class="chip">{{ \App\Support\Site::date($item->starts_at, $locale === 'ar' ? 'j F Y · g:i a' : 'j M Y · g:i A') }}</span>
            @elseif ($item->kind)
                <span class="chip">{{ __('site.programs.kind_' . $item->kind) }}</span>
            @endif
            @include('site.partials.registration-state', ['state' => $state, 'small' => true])
        </div>
        <h3 class="text-lg"><a href="{{ route($route, ['locale' => $locale, 'slug' => $item->slug]) }}" class="text-ink no-underline hover:text-primary">{{ $item->tr('title') }}</a></h3>
        @if ($sum = $item->tr('summary'))<p class="mt-2 line-clamp-3 flex-1 text-muted">{{ $sum }}</p>@endif
        @if ($item->audiences->isNotEmpty())
            <p class="mt-3 text-sm text-muted">{{ __('site.programs.for') }}: {{ $item->audiences->map(fn ($a) => $a->tr('name') ?? $a->tr('name', 'ar'))->implode('، ') }}</p>
        @endif
    </div>
</article>
