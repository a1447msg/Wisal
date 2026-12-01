@php
    $d = $this->data['identity'] ?? [];
    $primary = $d['color_primary'] ?? '#0B5563';
    $secondary = $d['color_secondary'] ?? '#2F7FA3';
    $accent = $d['color_accent'] ?? '#B4501C';
    $surface = $d['color_surface'] ?? '#F6F3EC';
    $font = $d['font'] ?? 'IBM Plex Sans Arabic';
    $radius = config('wisal.radius_options')[$d['radius'] ?? 'medium'] ?? '12px';
    $name = $d['site_name']['ar'] ?? '';
    $short = $d['short_name']['ar'] ?? 'وصال';
    $fontQuery = config('wisal.fonts')[$font] ?? null;
    $contrast = function (string $hex): float {
        $c = sscanf(ltrim($hex, '#'), '%02x%02x%02x');
        $l = array_map(function ($v) { $v /= 255; return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4; }, $c ?: [0, 0, 0]);
        $lum = 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
        return round(1.05 / ($lum + 0.05), 2); // against white
    };
@endphp
@if ($fontQuery)
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ $fontQuery }}&display=swap">
@endif
<div dir="rtl" style="font-family: '{{ $font }}', sans-serif; background: {{ $surface }}; border-radius: {{ $radius }}; padding: 1rem; border: 1px solid #e5e7eb;">
    <div style="display:flex;align-items:center;gap:.5rem;color:{{ $primary }};font-weight:700;font-size:1.25rem;">
        @include('site.partials.mark', ['size' => 28, 'color' => $primary, 'color2' => $secondary])
        <span>{{ $short }}</span>
    </div>
    <p style="margin:.5rem 0 1rem;color:#1f2937;font-size:.9rem;">{{ $name }}</p>
    <div style="background:#fff;border-radius:{{ $radius }};padding:.75rem;margin-bottom:.75rem;">
        <div style="font-weight:600;color:{{ $primary }}">برنامج تجريبي للمعاينة</div>
        <div style="font-size:.8rem;color:#4b5563;margin:.25rem 0 .75rem">نص توضيحي قصير للمعاينة فقط.</div>
        <span style="display:inline-block;background:{{ $accent }};color:#fff;padding:.5rem 1rem;border-radius:{{ $radius }};font-weight:600;font-size:.85rem">سجّل الآن</span>
        <span style="display:inline-block;border:1px solid {{ $secondary }};color:{{ $secondary }};padding:.5rem 1rem;border-radius:{{ $radius }};font-size:.85rem;margin-inline-start:.25rem">التفاصيل</span>
    </div>
    <ul style="font-size:.75rem;color:#374151;list-style:none;padding:0;margin:0">
        @foreach (['color_primary' => $primary, 'color_accent' => $accent, 'color_secondary' => $secondary] as $k => $hex)
            @php($ratio = $contrast($hex))
            <li>{{ __('admin.settings.' . $k) }}: {{ $ratio }}:1 {{ $ratio >= 4.5 ? '✓ AA' : '⚠ ' . __('admin.settings.low_contrast') }}</li>
        @endforeach
    </ul>
</div>
