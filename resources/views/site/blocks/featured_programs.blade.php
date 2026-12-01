@php
    $locale = app()->getLocale();
    $limit = max(1, min(12, (int) (data_get($block->data, 'limit') ?: 3)));
    $items = \App\Support\Site::isPageVisible(\App\Models\Page::system('programs'), $locale)
        ? \App\Models\Program::query()->visibleIn($locale)->with(['image', 'audiences'])->orderByDesc('is_featured')->orderBy('sort')->limit($limit)->get()
        : collect();
@endphp
@if ($items->isNotEmpty())
<section class="container-site py-10">
    <div class="mb-6 flex items-end justify-between gap-4">
        <h2 class="section-title">{{ $block->t('heading') ?? __('site.programs.featured') }}</h2>
        <a href="{{ route('programs.index', ['locale' => $locale]) }}" class="font-semibold text-primary">{{ __('site.view_all') }}</a>
    </div>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($items as $item)<li>@include('site.partials.offering-card', ['item' => $item, 'route' => 'programs.show'])</li>@endforeach
    </ul>
</section>
@endif
