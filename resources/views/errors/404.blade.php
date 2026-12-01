@php
    $seg = request()->segment(1);
    if (in_array($seg, ['ar', 'en'], true)) { app()->setLocale($seg); \Illuminate\Support\Facades\URL::defaults(['locale' => $seg]); }
@endphp
@extends('site.layout', ['seo' => ['title' => __('site.not_found_title'), 'noindex' => true]])
@section('content')
    <section class="container-site py-20 text-center">
        <p class="text-6xl font-bold text-primary">404</p>
        <h1 class="mt-4 text-2xl">{{ __('site.not_found_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('site.not_found_text') }}</p>
        <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" class="btn btn-primary mt-8">{{ __('site.back_home') }}</a>
    </section>
@endsection
