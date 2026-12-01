@php($s = app(\App\Services\Settings::class))
@if ($logo = $s->get('identity.logo'))
    <img src="{{ asset('storage/' . $logo) }}" alt="{{ $s->text('identity.site_name', null, true) }}" style="height: 2.25rem; width: auto;">
@else
    <span style="display:inline-flex;align-items:center;gap:.5rem;font-weight:700;font-size:1.25rem;color:{{ $s->get('identity.color_primary') }}">
        @include('site.partials.mark', ['size' => 28])
        {{ $s->text('identity.short_name', null, true) }}
    </span>
@endif
