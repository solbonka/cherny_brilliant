<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import DefaultLayout from '@/pages/main/DefaultLayout.vue';

interface Post {
    id: number;
    type: 'news' | 'promotion';
    title: string;
    excerpt: string | null;
    image_url: string | null;
    published_at: string | null;
    ends_at: string | null;
}

interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

const { posts, filters } = defineProps<{
    posts: { data: Post[]; links: PageLink[] };
    filters: { type?: string };
}>();

const formatDate = (value: string | null): string => value
    ? new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(value))
    : '';

const origin = window.location.origin;
const newsDescription = 'Новости и акции магазина «ЧЕРНЫЙ БРИЛЛИАНТ»: скидки на верхнюю одежду, новинки и специальные предложения.';
</script>

<template>
    <DefaultLayout>
        <Head title="Новости и акции — Чёрный бриллиант">
            <meta name="description" :content="newsDescription" />
            <link rel="canonical" :href="origin + '/news'" />
            <meta property="og:title" content="Новости и акции — ЧЕРНЫЙ БРИЛЛИАНТ" />
            <meta property="og:description" :content="newsDescription" />
            <meta property="og:url" :content="origin + '/news'" />
        </Head>
        <section class="news-page">
            <div class="news-container">
                <nav class="breadcrumbs" aria-label="Хлебные крошки">
                    <Link href="/" class="link">Главная</Link>
                    <span class="sep">/</span>
                    <span class="current">Новости и акции</span>
                </nav>
                <h1>Новости и акции</h1>
                <nav class="filters" aria-label="Тип публикаций">
                    <Link href="/news" :class="{ active: !filters.type }">Все</Link>
                    <Link href="/news?type=promotion" :class="{ active: filters.type === 'promotion' }">Акции</Link>
                    <Link href="/news?type=news" :class="{ active: filters.type === 'news' }">Новости</Link>
                </nav>

                <div v-if="posts.data.length" class="posts-grid">
                    <Link v-for="post in posts.data" :key="post.id" :href="`/news/${post.id}`" class="post-card">
                        <img v-if="post.image_url" :src="post.image_url" :alt="post.title" />
                        <div class="post-card-content">
                            <span class="post-type">{{ post.type === 'promotion' ? 'Акция' : 'Новость' }}</span>
                            <span class="post-date">{{ formatDate(post.published_at) }}</span>
                            <h2>{{ post.title }}</h2>
                            <p>{{ post.excerpt }}</p>
                            <span v-if="post.type === 'promotion' && post.ends_at" class="post-end">Действует до {{ formatDate(post.ends_at) }}</span>
                            <span class="read-more">Подробнее →</span>
                        </div>
                    </Link>
                </div>
                <p v-else class="empty-state">Пока публикаций нет. Загляните сюда позже.</p>

                <nav v-if="posts.links.length > 3" class="pagination" aria-label="Страницы">
                    <template v-for="link in posts.links" :key="link.label">
                        <Link v-if="link.url" :href="link.url" :class="{ active: link.active }" v-html="link.label" />
                        <span v-else v-html="link.label" />
                    </template>
                </nav>
            </div>
        </section>
    </DefaultLayout>
</template>

<style scoped>
.news-page { min-height: 70vh; padding: 160px 24px 90px; background: #f7f5f1; color: #111; }
.news-container { max-width: 1200px; margin: 0 auto; }
.breadcrumbs { margin-bottom: 24px; font-size: 14px; color: #888; display: flex; align-items: center; }
.breadcrumbs .link { color: #555; text-decoration: none; transition: color 0.2s; }
.breadcrumbs .link:hover { color: #96713b; }
.breadcrumbs .sep { margin: 0 10px; color: #ccc; }
.breadcrumbs .current { font-weight: 600; color: #111111; }
.back-link { color: #555; text-decoration: none; }
h1 { margin: 20px 0 28px; font-size: clamp(24px, 7vw, 48px); }
.filters { display: flex; gap: 12px; margin-bottom: 32px; }
.filters a { padding: 10px 18px; border: 1px solid #ccc; color: #222; text-decoration: none; }
.filters a.active { color: #fff; background: #111; border-color: #111; }
.posts-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; }
.post-card { display: flex; flex-direction: column; color: inherit; background: #fff; text-decoration: none; border: 1px solid #e3e3e3; }
.post-card > img { width: 100%; height: 240px; object-fit: cover; background: #eee; }
.post-card-content { display: flex; flex: 1; flex-direction: column; align-items: flex-start; padding: 24px; }
.post-type { color: #9a753d; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
.post-date { margin-top: 6px; color: #777; font-size: 13px; }
.post-card h2 { margin: 14px 0 8px; font-size: 22px; }
.post-card p { color: #555; line-height: 1.6; }
.post-end { margin-top: 14px; color: #775521; font-size: 14px; }
.read-more { margin-top: auto; padding-top: 20px; font-weight: 700; }
.empty-state { margin: 0; padding: 24px; border: 1px dashed #d2d2d2; text-align: center; color: #666; }
.pagination { display: flex; justify-content: center; gap: 8px; margin-top: 40px; }
.pagination a, .pagination span { padding: 8px 12px; background: #fff; color: #222; text-decoration: none; }
.pagination a.active { background: #111; color: #fff; }

:global(html.dark .black-diamond-site .news-page .filters a) {
    border-color: #76664a;
    background: #24211d;
    color: #eee9e1;
}

:global(html.dark .black-diamond-site .news-page .filters a.active) {
    border-color: #d7bc8c;
    background: #d7bc8c;
    color: #211d19;
}

:global(html.dark .black-diamond-site .news-page .filters a:hover:not(.active)) {
    border-color: #d7bc8c;
    background: #302a21;
    color: #fff;
}

@media (max-width: 600px) {
    .news-page { padding: 112px 14px 124px; }
    .news-page h1 { margin: 14px 0 20px; font-size: 30px; line-height: 1.15; }
    .filters { gap: 6px; margin-bottom: 20px; overflow-x: auto; scrollbar-width: none; }
    .filters::-webkit-scrollbar { display: none; }
    .filters a { flex: 0 0 auto; padding: 9px 12px; border-radius: 999px; font-size: 13px; }
    .posts-grid { grid-template-columns: minmax(0, 1fr); gap: 16px; }
    .post-card { overflow: hidden; border-radius: 12px; }
    .post-card > img { height: 190px; }
    .post-card-content { padding: 18px; }
    .post-card h2 { margin: 12px 0 7px; font-size: 19px; line-height: 1.35; }
    .post-card p { font-size: 14px; }
    .pagination { flex-wrap: wrap; margin-top: 24px; }
}

:global(.dark) .post-card {
    border-color: #39342d;
    background: #211e1a;
    color: #eee9e1;
}

:global(.dark) .post-card h2 {
    color: #eee9e1;
}

:global(.dark) .post-card p {
    color: #c4bbad;
}

:global(.dark) .post-card .post-date {
    color: #aaa195;
}
</style>
