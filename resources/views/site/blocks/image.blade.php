@php($img = ($id = data_get($block->data, 'image_id')) ? \App\Models\Media::find($id) : null)
@if ($img && $img->isPublic() && $img->isImage())
<figure class="container-site py-8">
    @if ($h = $block->t('heading'))<h2 class="section-title mb-4">{{ $h }}</h2>@endif
    <img src="{{ $img->url() }}" alt="{{ $img->altText() }}" loading="lazy" class="w-full shadow-sm" style="border-radius: var(--radius-brand)" width="{{ $img->width }}" height="{{ $img->height }}">
    @if ($c = $block->t('caption'))<figcaption class="mt-2 text-sm text-muted">{{ $c }}</figcaption>@endif
</figure>
@endif
