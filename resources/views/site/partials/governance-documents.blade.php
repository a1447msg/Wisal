@php($docs = \App\Models\Document::query()->visibleIn(app()->getLocale())->with('media')->orderByDesc('year')->orderBy('sort')->get())
<section class="container-site py-8">
    @if ($docs->isNotEmpty())
        @include('site.partials.document-list', ['docs' => $docs])
    @else
        <p class="card p-6 text-muted">{{ __('site.governance.empty') }}</p>
    @endif
</section>
