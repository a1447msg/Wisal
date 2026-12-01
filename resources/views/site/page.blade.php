@extends('site.layout')

@section('content')
    @php
        $locale = app()->getLocale();
        $firstIsHero = optional($page->blocks->first())->type === \App\Enums\BlockType::Hero;
    @endphp

    @unless ($firstIsHero)
        <section class="wave-bg border-b border-line">
            <div class="container-site py-10 sm:py-14">
                <h1 class="text-3xl sm:text-4xl">{{ $page->tr('title') }}</h1>
                @if ($excerpt = $page->tr('excerpt'))<p class="mt-3 max-w-3xl text-lg text-muted">{{ $excerpt }}</p>@endif
            </div>
        </section>
    @endunless

    @foreach ($page->blocks as $block)
        @includeIf('site.blocks.' . $block->type->value, ['block' => $block])
    @endforeach

    @switch($page->system_key)
        @case('contact') @include('site.partials.contact-section') @break
        @case('volunteer') @include('site.partials.interest-form', ['type' => 'volunteer']) @break
        @case('partners') @include('site.partials.interest-form', ['type' => 'partnership']) @break
        @case('governance') @include('site.partials.governance-documents') @break
        @case('faq') @include('site.blocks.faq', ['block' => null, 'all' => true]) @break
    @endswitch

    @if ($children->isNotEmpty())
        <section class="container-site py-10">
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($children as $child)
                    <li class="card p-5">
                        <h2 class="text-lg"><a href="{{ $child->url() }}" class="text-primary no-underline hover:underline">{{ $child->tr('title') }}</a></h2>
                        @if ($e = $child->tr('excerpt'))<p class="mt-2 text-muted">{{ $e }}</p>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
