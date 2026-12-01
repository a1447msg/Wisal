{{-- Provisional text-logo mark: two waves meeting (sea + connection). Trusted inline SVG from code, not user upload. --}}
@php($c1 = $color ?? 'var(--color-primary)')
@php($c2 = $color2 ?? 'var(--color-secondary)')
<svg width="{{ $size ?? 36 }}" height="{{ $size ?? 36 }}" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
    <circle cx="24" cy="24" r="22" fill="none" stroke="{{ $c1 }}" stroke-width="3"/>
    <path d="M9 27c4-5 8-5 12 0s8 5 12 0 6-4 6-4" fill="none" stroke="{{ $c2 }}" stroke-width="3.2" stroke-linecap="round"/>
    <path d="M11 20c3.5-4 7-4 10.5 0" fill="none" stroke="{{ $c1 }}" stroke-width="3.2" stroke-linecap="round"/>
    <circle cx="30" cy="17" r="3" fill="{{ $c1 }}"/>
</svg>
