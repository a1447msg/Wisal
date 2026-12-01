@php($locale = app()->getLocale())
@php($items = collect($block->items())->filter(fn ($i) => filled($i['title'][$locale] ?? null)))
@if ($items->isNotEmpty())
<section class="container-site py-8 sm:py-10">
    @if ($h = $block->t('heading'))<h2 class="section-title mb-6">{{ $h }}</h2>@endif
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($items as $item)
            <li class="card flex flex-col p-6">
                <h3 class="text-lg text-primary">{{ $item['title'][$locale] }}</h3>
                @if ($t = $item['text'][$locale] ?? null)<p class="mt-2 flex-1 text-muted">{{ $t }}</p>@endif
                @if ($u = $item['url'] ?? null)<a href="{{ str_starts_with($u, '/') ? url($locale . $u) : $u }}" class="mt-4 font-semibold text-primary">{{ __('site.more') }} <span aria-hidden="true">{{ $locale === 'ar' ? '←' : '→' }}</span></a>@endif
            </li>
        @endforeach
    </ul>
</section>
@endif
