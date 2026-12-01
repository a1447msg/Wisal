<ul class="divide-y divide-line card">
    @foreach ($docs as $doc)
        @if ($doc->media && $doc->media->isPublic())
            <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-semibold">{{ $doc->tr('title') }}</p>
                    <p class="text-sm text-muted">{{ collect([$doc->doc_type, $doc->year])->filter()->implode(' · ') }} @if($doc->tr('description')) — {{ $doc->tr('description') }} @endif</p>
                </div>
                <a href="{{ $doc->media->url() }}" class="btn btn-secondary min-h-11 py-2" target="_blank" rel="noopener" download>
                    {{ __('site.download') }} <span class="text-xs">({{ strtoupper(pathinfo($doc->media->path, PATHINFO_EXTENSION)) }}, {{ \Illuminate\Support\Number::fileSize($doc->media->size, 0) }})</span>
                </a>
            </li>
        @endif
    @endforeach
</ul>
