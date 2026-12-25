{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ rtrim($site->publicUrl(), '/') }}/</loc>
        <lastmod>{{ $site->published_at?->toAtomString() }}</lastmod>
    </url>
</urlset>
