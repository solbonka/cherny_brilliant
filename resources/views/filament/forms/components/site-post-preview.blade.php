<div class="site-post-preview">
    <div class="preview-grid">
        <section class="preview-panel">
            <h3>Карточка на главной</h3>
            <div class="home-card">
                @if ($preview['image_url'])
                    <img class="home-card-image" src="{{ $preview['image_url'] }}" alt="" />
                @else
                    <div class="home-card-placeholder">Изображение публикации</div>
                @endif
                <div class="home-card-content">
                    <span class="type-label">{{ $preview['type'] === 'promotion' ? 'Акция' : 'Новость' }}</span>
                    <h4>{{ $preview['title'] }}</h4>
                    <p>{{ $preview['excerpt'] }}</p>
                    <span class="more-link">Подробнее →</span>
                </div>
            </div>
        </section>

        <section class="preview-panel">
            <h3>Отдельная страница</h3>
            <article class="detail-card">
                <span class="type-label">{{ $preview['type'] === 'promotion' ? 'Акция' : 'Новость' }}</span>
                @if ($preview['published_at'])
                    <time class="date-label">{{ \Illuminate\Support\Carbon::parse($preview['published_at'])->translatedFormat('j F Y') }}</time>
                @endif
                <h4>{{ $preview['title'] }}</h4>
                <p class="detail-excerpt">{{ $preview['excerpt'] }}</p>
                @if ($preview['type'] === 'promotion' && $preview['ends_at'])
                    <p class="validity-label">Акция действует до {{ \Illuminate\Support\Carbon::parse($preview['ends_at'])->translatedFormat('j F Y') }}</p>
                @endif
                @if ($preview['image_url'])
                    <img class="detail-image" src="{{ $preview['image_url'] }}" alt="" />
                @endif
                @if ($preview['video_embed_url'])
                    <div class="video-frame"><iframe src="{{ $preview['video_embed_url'] }}" title="Видео: {{ $preview['title'] }}" allowfullscreen></iframe></div>
                @elseif ($preview['video_file_url'])
                    <video class="video-file" controls playsinline preload="metadata">
                        <source src="{{ $preview['video_file_url'] }}" />
                    </video>
                @endif
                @if ($preview['body'])
                    <div class="detail-body">{!! $preview['body'] !!}</div>
                @else
                    <p class="body-placeholder">Полный текст публикации появится здесь.</p>
                @endif
                <span class="catalog-button">Перейти в каталог</span>
            </article>
        </section>
    </div>
</div>

<style>
    .site-post-preview { color: #171717; font-family: inherit; }
    .site-post-preview .preview-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 20px; }
    .site-post-preview .preview-panel h3 { margin: 0 0 12px; font-size: 14px; font-weight: 600; }
    .site-post-preview .home-card, .site-post-preview .detail-card { overflow: hidden; border: 1px solid #e5e5e5; background: #fff; }
    .site-post-preview .home-card-image { display: block; width: 100%; height: 190px; object-fit: cover; background: #eee; }
    .site-post-preview .home-card-placeholder { display: grid; height: 150px; place-items: center; background: #f2f2f2; color: #888; font-size: 13px; }
    .site-post-preview .home-card-content { display: flex; min-height: 170px; flex-direction: column; align-items: flex-start; padding: 18px; }
    .site-post-preview .type-label { display: block; color: #8b6b35; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .site-post-preview h4 { margin: 10px 0 6px; font-size: 19px; line-height: 1.3; }
    .site-post-preview .home-card p, .site-post-preview .detail-excerpt { margin: 0; color: #555; font-size: 14px; line-height: 1.55; }
    .site-post-preview .more-link { margin-top: auto; padding-top: 16px; font-size: 13px; font-weight: 700; }
    .site-post-preview .detail-card { max-height: 670px; overflow: auto; padding: 24px; }
    .site-post-preview .date-label { display: block; margin-top: 6px; color: #777; font-size: 12px; }
    .site-post-preview .detail-card h4 { font-size: 25px; }
    .site-post-preview .detail-excerpt { font-size: 15px; }
    .site-post-preview .validity-label { color: #775521; font-size: 13px; font-weight: 600; }
    .site-post-preview .detail-image { display: block; width: 100%; max-height: 300px; margin: 18px 0; object-fit: contain; background: #f4f4f4; }
    .site-post-preview .video-frame { position: relative; width: 100%; margin: 18px 0; aspect-ratio: 16 / 9; background: #111; }
    .site-post-preview .video-frame iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    .site-post-preview .video-file { display: block; width: 100%; max-height: 300px; margin: 18px 0; background: #111; }
    .site-post-preview .detail-body { color: #333; font-size: 14px; line-height: 1.7; overflow-wrap: anywhere; }
    .site-post-preview .detail-body img { max-width: 100%; height: auto; }
    .site-post-preview .body-placeholder { color: #888; font-size: 13px; font-style: italic; }
    .site-post-preview .catalog-button { display: inline-block; margin-top: 22px; padding: 10px 16px; background: #111; color: #fff; font-size: 12px; }
    @media (max-width: 900px) { .site-post-preview .preview-grid { grid-template-columns: 1fr; } }
</style>
