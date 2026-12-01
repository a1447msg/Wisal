@php($locale = app()->getLocale())
@php($docs = \App\Models\Document::query()->visibleIn($locale)->whereIn('id', (array) data_get($block->data, 'document_ids', []))->with('media')->orderBy('sort')->get())
@if ($docs->isNotEmpty())
<section class="container-site py-8">
    @if ($h = $block->t('heading'))<h2 class="section-title mb-4">{{ $h }}</h2>@endif
    @include('site.partials.document-list', ['docs' => $docs])
</section>
@endif
