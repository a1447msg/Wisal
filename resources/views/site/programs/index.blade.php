@extends('site.layout')
@section('content')
    <section class="wave-bg border-b border-line">
        <div class="container-site py-10 sm:py-14">
            <h1 class="text-3xl sm:text-4xl">{{ $page->tr('title') }}</h1>
            @if ($e = $page->tr('excerpt'))<p class="mt-3 max-w-3xl text-lg text-muted">{{ $e }}</p>@endif
        </div>
    </section>
    @foreach ($page->blocks as $block)@includeIf('site.blocks.' . $block->type->value, ['block' => $block])@endforeach
    <div class="container-site py-10">
        @include('site.partials.filters', ['kinds' => true])
        @if ($items->isEmpty())
            <p class="card p-8 text-center text-muted">{{ collect($filters)->except('kind')->filter()->isNotEmpty() || $filters['kind'] ? __('site.filters.no_results') : __('site.programs.empty') }}</p>
        @else
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)<li>@include('site.partials.offering-card', ['item' => $item, 'route' => 'programs.show'])</li>@endforeach
            </ul>
            <div class="mt-8">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
