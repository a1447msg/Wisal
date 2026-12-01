{{-- Only figures entered (and approved) by the association are shown; nothing is invented. --}}
@php($locale = app()->getLocale())
@php($items = collect($block->items())->filter(fn ($i) => filled($i['value'] ?? null) && filled($i['label'][$locale] ?? null)))
@if ($items->isNotEmpty())
<section class="container-site py-8">
    @if ($h = $block->t('heading'))<h2 class="section-title mb-6">{{ $h }}</h2>@endif
    <dl class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @foreach ($items as $item)
            <div class="card p-5 text-center">
                <dt class="text-muted">{{ $item['label'][$locale] }}</dt>
                <dd class="mt-1 text-3xl font-bold text-primary">{{ $item['value'] }}</dd>
            </div>
        @endforeach
    </dl>
</section>
@endif
