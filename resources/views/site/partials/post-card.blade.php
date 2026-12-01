<article class="card flex h-full flex-col overflow-hidden">
    @if ($post->image && $post->image->isPublic())
        <img src="{{ $post->image->url() }}" alt="{{ $post->image->altText() }}" loading="lazy" class="aspect-[16/9] w-full object-cover">
    @endif
    <div class="flex flex-1 flex-col p-5">
        <time class="text-sm text-muted" datetime="{{ $post->published_at?->toAtomString() }}">{{ \App\Support\Site::date($post->published_at ?? $post->created_at) }}</time>
        <h3 class="mt-1 text-lg"><a href="{{ $post->url() }}" class="text-ink no-underline hover:text-primary">{{ $post->tr('title') }}</a></h3>
        @if ($e = $post->tr('excerpt'))<p class="mt-2 line-clamp-3 text-muted">{{ $e }}</p>@endif
    </div>
</article>
