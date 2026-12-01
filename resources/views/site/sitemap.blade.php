{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $e)
    <url>
        <loc>{{ $e['loc'] }}</loc>
@if ($e['lastmod'])        <lastmod>{{ $e['lastmod'] }}</lastmod>
@endif
@if (count($e['alternates']) > 1)
@foreach ($e['alternates'] as $l => $u)
        <xhtml:link rel="alternate" hreflang="{{ $l }}" href="{{ $u }}"/>
@endforeach
@endif
    </url>
@endforeach
</urlset>
