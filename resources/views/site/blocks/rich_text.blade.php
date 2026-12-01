@if ($body = $block->t('body'))
<section class="container-site py-8 sm:py-10">
    <div class="max-w-3xl">
        @if ($h = $block->t('heading'))<h2 class="section-title mb-4">{{ $h }}</h2>@endif
        <div class="prose-site">{!! \App\Services\Html::clean($body) !!}</div>
    </div>
</section>
@endif
