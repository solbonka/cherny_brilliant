<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import DefaultLayout from '@/pages/main/DefaultLayout.vue';

interface Post {
    id: number;
    type: 'news' | 'promotion';
    title: string;
    excerpt: string | null;
    body: string | null;
    image_url: string | null;
    video_embed_url: string | null;
    video_file_url: string | null;
    published_at: string | null;
    starts_at: string | null;
    ends_at: string | null;
}

const { post } = defineProps<{ post: Post }>();
const origin = window.location.origin;
const postUrl = `${origin}/news/${post.id}`;
const postDescription = post.excerpt
    ? post.excerpt.slice(0, 160)
    : `«${post.title}» — ${post.type === 'promotion' ? 'акция' : 'новость'} магазина «ЧЕРНЫЙ БРИЛЛИАНТ».`;
const formatDate = (value: string | null): string => value
    ? new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(value))
    : '';
</script>

<template>
    <DefaultLayout>
        <Head :title="`${post.title} — Чёрный бриллиант`">
            <meta name="description" :content="postDescription" />
            <link rel="canonical" :href="postUrl" />
            <meta property="og:title" :content="`${post.title} — ЧЕРНЫЙ БРИЛЛИАНТ`" />
            <meta property="og:description" :content="postDescription" />
            <meta property="og:url" :content="postUrl" />
            <meta v-if="post.image_url" property="og:image" :content="post.image_url.startsWith('http') ? post.image_url : origin + post.image_url" />
        </Head>
        <section class="post-page">
            <article class="post-content">
                <nav class="breadcrumbs" aria-label="Хлебные крошки">
                    <Link href="/" class="link">Главная</Link>
                    <span class="sep">/</span>
                    <Link href="/news" class="link">Новости и акции</Link>
                    <span class="sep">/</span>
                    <span class="current">{{ post.title }}</span>
                </nav>
                <span class="post-type">{{ post.type === 'promotion' ? 'Акция' : 'Новость' }}</span>
                <time v-if="post.published_at" class="post-date">{{ formatDate(post.published_at) }}</time>
                <h1>{{ post.title }}</h1>
                <p v-if="post.excerpt" class="excerpt">{{ post.excerpt }}</p>
                <p v-if="post.type === 'promotion' && post.ends_at" class="validity">
                    Акция действует до {{ formatDate(post.ends_at) }}
                </p>
                <img v-if="post.image_url" :src="post.image_url" :alt="post.title" class="post-image" />
                <div v-if="post.video_embed_url" class="video-frame">
                    <iframe
                        :src="post.video_embed_url"
                        :title="`Видео: ${post.title}`"
                        loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen
                    />
                </div>
                <video v-else-if="post.video_file_url" class="video-file" controls preload="metadata" playsinline>
                    <source :src="post.video_file_url" />
                    Ваш браузер не поддерживает воспроизведение видео.
                </video>
                <div v-if="post.body" class="post-body" v-html="post.body"></div>
                <Link href="/catalog" class="catalog-button">Перейти в каталог</Link>
            </article>
        </section>
    </DefaultLayout>
</template>

<style scoped>
.post-page { min-height: 70vh; padding: 160px 24px 90px; background: #f7f5f1; color: #111; }
.post-content { max-width: 900px; margin: 0 auto; padding: clamp(24px, 5vw, 56px); background: #fff; }
.breadcrumbs { margin-bottom: 24px; font-size: 14px; color: #888; display: flex; align-items: center; flex-wrap: wrap; }
.breadcrumbs .link { color: #555; text-decoration: none; transition: color 0.2s; }
.breadcrumbs .link:hover { color: #96713b; }
.breadcrumbs .sep { margin: 0 10px; color: #ccc; }
.breadcrumbs .current { font-weight: 600; color: #111111; }
.back-link { display: inline-block; margin-bottom: 32px; color: #555; text-decoration: none; }
.post-type { display: block; color: #9a753d; font-size: 13px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
.post-date { display: block; margin-top: 8px; color: #777; font-size: 14px; }
h1 { margin: 16px 0; font-size: clamp(24px, 7vw, 48px); line-height: 1.15; }
.excerpt { color: #555; font-size: 20px; line-height: 1.6; }
.validity { color: #775521; font-weight: 700; }
.post-image { display: block; width: 100%; max-height: 560px; margin: 30px 0; object-fit: contain; background: #f4f4f4; }
.video-frame { position: relative; width: 100%; margin: 30px 0; aspect-ratio: 16 / 9; background: #111; }
.video-frame iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.video-file { display: block; width: 100%; max-height: 560px; margin: 30px 0; background: #111; }
.post-body { color: #333; font-size: 17px; line-height: 1.8; overflow-wrap: anywhere; }
.post-body :deep(img) { max-width: 100%; height: auto; }
.post-body :deep(a) { color: #775521; text-decoration: underline; }
.catalog-button { display: inline-block; margin-top: 36px; padding: 14px 24px; background: #111; color: #fff; text-decoration: none; }
@media (max-width: 600px) {
    .post-page { padding: 112px 12px 124px; }
    .post-content { padding: 24px 18px; border-radius: 12px; }
    .breadcrumbs { gap: 2px; margin-bottom: 20px; font-size: 12px; }
    .breadcrumbs .sep { margin: 0 5px; }
    h1 { font-size: clamp(24px, 8vw, 34px); }
    .excerpt { font-size: 17px; }
    .post-body { font-size: 16px; }
}

:global(.dark) .post-content {
    border: 1px solid #39342d;
    background: #211e1a;
    color: #eee9e1;
}

:global(.dark) .post-content h1 {
    color: #eee9e1;
}

:global(.dark) .post-content .post-body {
    color: #c4bbad;
}

:global(.dark) .post-content .post-type {
    color: #d7bc8c;
}
</style>
