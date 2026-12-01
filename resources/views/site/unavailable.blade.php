@extends('site.layout', ['seo' => ['title' => 'Not available in English', 'noindex' => true], 'alternateUrl' => $arabicUrl])
@section('content')
    <section class="container-site py-16">
        <div class="card mx-auto max-w-xl p-8 text-center">
            <h1 class="text-2xl">This page is not available in English yet</h1>
            <p class="mt-3 text-muted">It is currently published in Arabic only.</p>
            <a href="{{ $arabicUrl }}" lang="ar" dir="rtl" class="btn btn-primary mt-6">اقرأ الصفحة بالعربية: {{ $title }}</a>
        </div>
    </section>
@endsection
