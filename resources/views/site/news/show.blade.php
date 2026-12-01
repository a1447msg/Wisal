@extends('site.layout')
@section('content')
    <article>
        <header class="wave-bg border-b border-line">
            <div class="container-site py-10 sm:py-14">
                <a href="{{ route('news.index', ['locale' => app()->getLocale()]) }}" class="text-sm text-primary">{{ __('site.news.title') }}</a>
                <h1 class="mt-3 max-w-4xl text-3xl sm:text-4xl">{{ $item->tr('title') }}</h1>
                <time class="mt-3 block text-muted" datetime="{{ $item->published_at?->toAtomString() }}">{{ \App\Support\Site::date($item->published_at ?? $item->created_at) }}</time>
            </div>
        </header>
        <div class="container-site max-w-3xl py-10">
            @if ($item->image && $item->image->isPublic())
                <img src="{{ $item->image->url() }}" alt="{{ $item->image->altText() }}" class="mb-8 w-full" style="border-radius: var(--radius-brand)">
            @endif
            @if ($e = $item->tr('excerpt'))<p class="mb-6 text-lg font-medium">{{ $e }}</p>@endif
            <div class="prose-site">{!! \App\Services\Html::clean($item->tr('body')) !!}</div>
        </div>
    </article>
@endsection
