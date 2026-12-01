@php($locale = app()->getLocale())
@php($items = collect($block->items())->filter(fn ($i) => filled($i['title'][$locale] ?? null))->values())
@if ($items->isNotEmpty())
<section class="bg-white border-y border-line">
    <div class="container-site py-10">
        @if ($h = $block->t('heading'))<h2 class="section-title mb-6">{{ $h }}</h2>@endif
        <ol class="grid gap-6 md:grid-cols-{{ min(4, max(1, $items->count())) }}">
            @foreach ($items as $i => $item)
                <li class="flex gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-bold text-white" aria-hidden="true">{{ $i + 1 }}</span>
                    <div>
                        <h3 class="text-lg">{{ $item['title'][$locale] }}</h3>
                        @if ($t = $item['text'][$locale] ?? null)<p class="mt-1 text-muted">{{ $t }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif
