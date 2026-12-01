@extends('site.layout')
@section('content')
    <section class="container-site py-16">
        <div class="card mx-auto max-w-2xl p-8 text-center" role="status">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-3xl text-green-800" aria-hidden="true">✓</div>
            <h1 class="text-2xl sm:text-3xl">{{ __('site.registration.received_title') }}</h1>
            @if ($title)<p class="mt-2 text-muted">{{ $title }}</p>@endif
            <p class="mt-6 text-lg">{{ __('site.registration.reference') }}: <strong class="font-mono text-primary" dir="ltr">{{ $reference }}</strong></p>
            <p class="mt-6 rounded-lg bg-surface p-4 text-start">{{ $message }}</p>
            <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" class="btn btn-secondary mt-8">{{ __('site.back_home') }}</a>
        </div>
    </section>
@endsection
