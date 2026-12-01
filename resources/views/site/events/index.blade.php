@extends('site.layout')
@section('content')
    @php($locale = app()->getLocale())
    <section class="wave-bg border-b border-line">
        <div class="container-site py-10 sm:py-14">
            <h1 class="text-3xl sm:text-4xl">{{ $page->tr('title') }}</h1>
            @if ($e = $page->tr('excerpt'))<p class="mt-3 max-w-3xl text-lg text-muted">{{ $e }}</p>@endif
        </div>
    </section>
    @foreach ($page->blocks as $block)@includeIf('site.blocks.' . $block->type->value, ['block' => $block])@endforeach
    <div class="container-site py-10">
        <div class="mb-6 flex gap-2" role="tablist">
            @foreach (['upcoming', 'past'] as $w)
                <a role="tab" aria-selected="{{ $filters['when'] === $w ? 'true' : 'false' }}" href="{{ route('events.index', ['locale' => $locale, 'when' => $w]) }}" @class(['btn min-h-11 py-2', 'btn-primary' => $filters['when'] === $w, 'btn-secondary' => $filters['when'] !== $w])>{{ __('site.events.' . $w) }}</a>
            @endforeach
        </div>
        @include('site.partials.filters')
        @if ($items->isEmpty())
            <p class="card p-8 text-center text-muted">{{ __('site.events.empty_' . $filters['when']) }}</p>
        @else
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)<li>@include('site.partials.offering-card', ['item' => $item, 'route' => 'events.show'])</li>@endforeach
            </ul>
            <div class="mt-8">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
