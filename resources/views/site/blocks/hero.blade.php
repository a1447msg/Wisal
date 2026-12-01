@php($img = ($id = data_get($block->data, 'image_id')) ? \App\Models\Media::find($id) : null)
@if ($block->t('heading') || $block->t('text'))
<section class="wave-bg border-b border-line">
    <div class="container-site grid items-center gap-8 py-12 sm:py-16 lg:grid-cols-2">
        <div>
            @if ($h = $block->t('heading'))<h1 class="text-3xl sm:text-5xl leading-tight text-primary">{{ $h }}</h1>@endif
            @if ($t = $block->t('text'))<p class="mt-4 text-lg text-muted">{{ $t }}</p>@endif
            @if (($l = $block->t('button_label')) && ($u = data_get($block->data, 'button_url')))
                <a href="{{ str_starts_with($u, '/') ? url(app()->getLocale() . $u) : $u }}" class="btn btn-primary mt-6">{{ $l }}</a>
            @endif
        </div>
        @if ($img && $img->isPublic())
            <img src="{{ $img->url() }}" alt="{{ $img->altText() }}" class="w-full object-cover shadow-sm" style="border-radius: var(--radius-brand); aspect-ratio: 4/3;" width="{{ $img->width }}" height="{{ $img->height }}">
        @endif
    </div>
</section>
@endif
