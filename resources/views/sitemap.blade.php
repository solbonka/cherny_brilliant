<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($staticPages as $page)
    <url>
        <loc>{{ $page['loc'] }}</loc>
        <changefreq>{{ $page['changefreq'] }}</changefreq>
        <priority>{{ $page['priority'] }}</priority>
    </url>
@endforeach
@foreach ($categories as $category)
    <url>
        <loc>{{ $baseUrl }}/catalog?category_id={{ $category->id }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
@endforeach
@foreach ($products as $product)
    <url>
        <loc>{{ $baseUrl }}/catalog/{{ $product->id }}</loc>
        @if ($product->updated_at)
        <lastmod>{{ $product->updated_at->toDateString() }}</lastmod>
        @endif
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
@endforeach
@foreach ($posts as $post)
    <url>
        <loc>{{ $baseUrl }}/news/{{ $post->id }}</loc>
        @if ($post->updated_at)
        <lastmod>{{ $post->updated_at->toDateString() }}</lastmod>
        @endif
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>
@endforeach
</urlset>
