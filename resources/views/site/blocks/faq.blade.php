@php
    $locale = app()->getLocale();
    $group = $block ? data_get($block->data, 'group') : null;
    $faqs = \App\Support\Site::settings()->enabled('faq') || ($all ?? false)
        ? \App\Models\Faq::query()->visibleIn($locale)->when($group, fn ($q) => $q->where('group', $group))->get()
        : collect();
@endphp
@if ($faqs->isNotEmpty())
<section class="container-site py-8 sm:py-10">
    @if ($block && ($h = $block->t('heading')))<h2 class="section-title mb-6">{{ $h }}</h2>@endif
    <div class="max-w-3xl space-y-3">
        @foreach ($faqs as $faq)
            <details class="card group p-5">
                <summary class="flex min-h-8 cursor-pointer list-none items-center justify-between gap-4 font-semibold">
                    {{ $faq->tr('question') }}
                    <span class="text-primary transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <div class="prose-site mt-3">{!! \App\Services\Html::clean($faq->tr('answer')) !!}</div>
            </details>
        @endforeach
    </div>
</section>
@elseif ($all ?? false)
    <section class="container-site py-10"><p class="text-muted">{{ __('site.faq.empty') }}</p></section>
@endif
