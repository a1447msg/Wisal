@php($u = data_get($block->data, 'button_url'))
@if ($block->t('heading'))
<section class="container-site py-8">
    <div class="flex flex-col items-start justify-between gap-6 bg-primary p-8 text-white sm:flex-row sm:items-center" style="border-radius: var(--radius-brand)">
        <div>
            <h2 class="text-2xl font-bold text-white">{{ $block->t('heading') }}</h2>
            @if ($t = $block->t('text'))<p class="mt-2 text-white/85">{{ $t }}</p>@endif
        </div>
        @if (($l = $block->t('button_label')) && $u)
            <a href="{{ str_starts_with($u, '/') ? url(app()->getLocale() . $u) : $u }}" class="btn bg-white text-primary hover:bg-surface">{{ $l }}</a>
        @endif
    </div>
</section>
@endif
