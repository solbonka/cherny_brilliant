<template>
    <DefaultLayout>
        <Head title="ЧЕРНЫЙ БРИЛЛИАНТ">
            <meta name="description" :content="siteDescription" />
            <link rel="canonical" :href="origin + '/'" />
            <meta property="og:title" content="ЧЕРНЫЙ БРИЛЛИАНТ — интернет-магазин одежды" />
            <meta property="og:description" :content="siteDescription" />
            <meta property="og:url" :content="origin + '/'" />
        </Head>

        <div class="black-diamond-site">

            <section v-if="posts.length" id="news" class="news-section news-section-top">
                <div class="news-carousel" @pointerdown="pauseNewsAutoplay" @pointerup="startNewsAutoplay" @pointercancel="startNewsAutoplay">
                    <div ref="newsTrack" class="news-track" role="region" aria-roledescription="карусель" aria-label="Новости и акции" @scroll.passive="handleNewsScroll" @wheel.passive="noteNewsInteraction">
                        <Link v-for="(post, index) in loopedPosts" :key="`${post.id}-${index}`" :href="`/news/${post.id}`" class="news-card" :class="{ 'is-active-mobile': index >= posts.length && index < posts.length * 2 && index % posts.length === activeNewsIndex }">
                            <img v-if="post.image_url" :src="post.image_url" :alt="post.title" class="news-image" />
                            <div v-else class="news-image news-image-empty">Нет фото</div>
                            <div class="news-overlay">
                                <span class="news-type" :class="post.type">{{ post.type === 'promotion' ? 'Акция' : 'Новость' }}</span>
                                <h3>{{ post.title }}</h3>
                                <span v-if="post.published_at" class="news-date">{{ formatNewsDate(post.published_at) }}</span>
                            </div>
                        </Link>
                    </div>
                    <div v-if="posts.length > 1" class="news-progress-control" :aria-label="`Новость ${activeNewsIndex + 1} из ${posts.length}`">
                        <div class="news-progress-track" role="tablist" aria-label="Страницы новостей">
                            <button
                                v-for="(_, index) in posts"
                                :key="index"
                                type="button"
                                class="news-progress-step"
                                role="tab"
                                :aria-selected="activeNewsIndex === index"
                                :aria-label="`Перейти к новости ${index + 1}`"
                                :class="{ active: activeNewsIndex === index }"
                                @click="goToNews(index)"
                            >
                                <span class="news-progress-number">{{ index + 1 }}.</span>
                                <span class="news-progress-line" aria-hidden="true">
                                    <span
                                        class="news-progress-fill"
                                        :style="{ width: activeNewsIndex === index ? `${newsProgress}%` : '0%' }"
                                    ></span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Categories Section -->
            <section v-if="categories.length" id="categories" class="categories">
                <div class="products-header">
                    <h2 class="section-title products-title">ВЕРХНЯЯ ОДЕЖДА</h2>
                    <div class="products-header-actions">
                        <div v-if="canScrollCategories" class="carousel-controls" aria-label="Управление каруселью категорий">
                            <button type="button" aria-label="Предыдущие категории" @click="scrollCategories(-1)">
                                <span aria-hidden="true">‹</span>
                            </button>
                            <button type="button" aria-label="Следующие категории" @click="scrollCategories(1)">
                                <span aria-hidden="true">›</span>
                            </button>
                        </div>
                        <Link href="/catalog" class="products-all">Все →</Link>
                    </div>
                </div>

                <div class="category-carousel">
                    <div ref="categoryTrack" class="category-track" role="region" aria-roledescription="карусель" aria-label="Категории товаров">
                        <Link v-for="category in categories" :key="category.id" :href="`/catalog?category_id=${category.id}`" class="category-card">
                            <div class="category-image">
                                <img v-if="category.image" :src="category.image" :alt="category.name" />
                                <span v-else class="category-no-image" aria-hidden="true">{{ categoryInitial(category.name) }}</span>
                            </div>
                            <div class="category-info">
                                <span class="category-name">{{ category.name }}</span>
                                <span class="category-footer">
                                    <span class="category-count">{{ category.products_count }} {{ modelsLabel(category.products_count) }}</span>
                                    <span class="category-arrow" aria-hidden="true">→</span>
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Products Section -->
            <section id="collection" class="products">
                <div class="products-header">
                    <h2 class="section-title products-title">РЕКОМЕНДУЕМЫЕ ПОДБОРКИ</h2>
                    <div class="products-header-actions">
                        <div v-if="canScrollProducts" class="carousel-controls" aria-label="Управление каруселью товаров">
                            <button type="button" aria-label="Предыдущие товары" @click="scrollProducts(-1)">
                                <span aria-hidden="true">‹</span>
                            </button>
                            <button type="button" aria-label="Следующие товары" @click="scrollProducts(1)">
                                <span aria-hidden="true">›</span>
                            </button>
                        </div>
                        <Link href="/catalog" class="products-all">Все →</Link>
                    </div>
                </div>

                <div v-if="products.length" class="product-carousel">
                    <div ref="productTrack" class="product-track" role="region" aria-roledescription="карусель" aria-label="Рекомендуемые подборки">
                        <HomeProductCard v-for="product in products" :key="product.id" :product="product" />
                    </div>
                </div>
                <p v-else class="products-empty">Скоро здесь появятся товары из каталога.</p>
            </section>

            <!-- Sale Section -->
            <section v-if="saleProducts.length" id="sale" class="products products-sale">
                <div class="products-header">
                    <h2 class="section-title products-title">РАСПРОДАЖА</h2>
                    <div class="products-header-actions">
                        <div v-if="canScrollSale" class="carousel-controls" aria-label="Управление каруселью распродажи">
                            <button type="button" aria-label="Предыдущие товары" @click="scrollSale(-1)">
                                <span aria-hidden="true">‹</span>
                            </button>
                            <button type="button" aria-label="Следующие товары" @click="scrollSale(1)">
                                <span aria-hidden="true">›</span>
                            </button>
                        </div>
                        <Link href="/catalog" class="products-all">Все →</Link>
                    </div>
                </div>

                <div class="product-carousel">
                    <div ref="saleTrack" class="product-track" role="region" aria-roledescription="карусель" aria-label="Товары по сниженной цене">
                        <HomeProductCard v-for="product in saleProducts" :key="product.id" :product="product" />
                    </div>
                </div>
            </section>

            <!-- Recently Viewed Section -->
            <section v-if="viewedProducts.length" id="recently-viewed" class="products products-viewed">
                <div class="products-header">
                    <h2 class="section-title products-title">ВЫ СМОТРЕЛИ</h2>
                    <div class="products-header-actions">
                        <div v-if="canScrollViewed" class="carousel-controls" aria-label="Управление каруселью просмотренных товаров">
                            <button type="button" aria-label="Предыдущие товары" @click="scrollViewed(-1)">
                                <span aria-hidden="true">‹</span>
                            </button>
                            <button type="button" aria-label="Следующие товары" @click="scrollViewed(1)">
                                <span aria-hidden="true">›</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="product-carousel">
                    <div ref="viewedTrack" class="product-track" role="region" aria-roledescription="карусель" aria-label="Недавно просмотренные товары">
                        <HomeProductCard v-for="product in viewedProducts" :key="product.id" :product="product" />
                    </div>
                </div>
            </section>

            <!-- Contact Section -->
            <Contact></Contact>

        </div>
    </DefaultLayout>
</template>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import Contact from "@/pages/main/Contact.vue";
import DefaultLayout from "@/pages/main/DefaultLayout.vue";
import HomeProductCard from "@/components/HomeProductCard.vue";
import { useRecentlyViewed } from '@/composables/useRecentlyViewed';

interface Product {
    id: number;
    title: string;
    price: number | string;
    old_price?: number | string | null;
    colors?: string[];
    images: { url: string; thumbnail_url?: string; is_main: boolean }[];
}

interface Category {
    id: number;
    name: string;
    products_count: number;
    image?: string | null;
}

interface SitePostPreview {
    id: number;
    type: 'news' | 'promotion';
    title: string;
    excerpt: string | null;
    image_url: string | null;
    published_at?: string | null;
}

const formatNewsDate = (value: string): string =>
    new Date(value).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });

const origin = window.location.origin;
const siteDescription = 'Интернет-магазин верхней одежды «ЧЕРНЫЙ БРИЛЛИАНТ»: куртки, пальто, плащи, шубы и дублёнки. Новинки, акции и бесплатная доставка от 20 000 ₽.';

const { products, saleProducts, categories, posts } = defineProps<{ products: Product[]; saleProducts: Product[]; categories: Category[]; posts: SitePostPreview[] }>();
const productTrack = ref<HTMLElement | null>(null);
const canScrollProducts = ref(false);
const saleTrack = ref<HTMLElement | null>(null);
const canScrollSale = ref(false);
const viewedTrack = ref<HTMLElement | null>(null);
const canScrollViewed = ref(false);
const categoryTrack = ref<HTMLElement | null>(null);
const canScrollCategories = ref(false);
const newsTrack = ref<HTMLElement | null>(null);
const activeNewsIndex = ref(0);
const newsAutoplayTimer = ref<ReturnType<typeof setInterval> | null>(null);
const lastNewsInteraction = ref(0);
const newsProgress = ref(0);
const newsAutoplayElapsedMs = ref(0);
const loopedPosts = [...posts, ...posts, ...posts];

const newsCardStep = (): number => {
    const track = newsTrack.value;
    const card = track?.querySelector('.news-card') as HTMLElement | null;
    if (!track || !card) return 0;

    const gapStyle = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap);
    const gap = Number.isNaN(gapStyle) ? 0 : gapStyle;
    return card.offsetWidth + gap;
};

const newsSetWidth = (): number => newsCardStep() * posts.length;

const handleNewsScroll = (): void => {
    const track = newsTrack.value;
    if (!track || !posts.length) return;

    const setWidth = newsSetWidth();
    if (!setWidth) return;

    const scrollLeft = track.scrollLeft;
    let target = scrollLeft;
    if (scrollLeft < setWidth) {
        target = scrollLeft + setWidth;
    } else if (scrollLeft >= setWidth * 2) {
        target = scrollLeft - setWidth;
    }
    if (target !== scrollLeft) {
        track.scrollTo({ left: target, behavior: 'instant' as ScrollBehavior });
    }

    const step = newsCardStep();
    if (step) {
        activeNewsIndex.value = ((Math.round(target / step) % posts.length) + posts.length) % posts.length;
    }
};

const goToNews = (index: number): void => {
    if (window.matchMedia('(max-width: 768px)').matches) {
        activeNewsIndex.value = index;
        startNewsAutoplay();
        return;
    }

    const track = newsTrack.value;
    const step = newsCardStep();
    const setWidth = newsSetWidth();
    if (!track || !step || !setWidth) return;

    track.scrollTo({ left: setWidth + index * step, behavior: 'smooth' });
    activeNewsIndex.value = index;
    startNewsAutoplay();
};

const NEWS_AUTOPLAY_MS = 5000;
const NEWS_AUTOPLAY_TICK_MS = 50;

const startNewsAutoplay = (): void => {
    if (newsAutoplayTimer.value) {
        clearInterval(newsAutoplayTimer.value);
    }
    if (posts.length < 2) return;

    newsProgress.value = 0;
    newsAutoplayElapsedMs.value = 0;

    newsAutoplayTimer.value = setInterval(() => {
        if (document.hidden || Date.now() - lastNewsInteraction.value < 3000) return;

        newsAutoplayElapsedMs.value += NEWS_AUTOPLAY_TICK_MS;
        newsProgress.value = Math.min((newsAutoplayElapsedMs.value / NEWS_AUTOPLAY_MS) * 100, 100);
        if (newsAutoplayElapsedMs.value < NEWS_AUTOPLAY_MS) return;

        newsAutoplayElapsedMs.value = 0;
        newsProgress.value = 0;

        if (window.matchMedia('(max-width: 768px)').matches) {
            activeNewsIndex.value = (activeNewsIndex.value + 1) % posts.length;
            return;
        }

        const track = newsTrack.value;
        const step = newsCardStep();
        const setWidth = newsSetWidth();
        if (!track || !step || !setWidth) return;

        let left = track.scrollLeft;
        if (left >= setWidth * 2) {
            track.scrollTo({ left: left - setWidth, behavior: 'instant' as ScrollBehavior });
            left -= setWidth;
        }
        const maxLeft = track.scrollWidth - track.clientWidth;
        const next = Math.min(left + step, maxLeft);
        if (next > track.scrollLeft + 1) {
            track.scrollTo({ left: next, behavior: 'smooth' });
        }
    }, NEWS_AUTOPLAY_TICK_MS);
};

const pauseNewsAutoplay = (): void => {
    lastNewsInteraction.value = Date.now();
    if (newsAutoplayTimer.value) {
        clearInterval(newsAutoplayTimer.value);
        newsAutoplayTimer.value = null;
    }
};

const noteNewsInteraction = (): void => {
    lastNewsInteraction.value = Date.now();
    newsAutoplayElapsedMs.value = 0;
    newsProgress.value = 0;
};

onMounted(() => {
    nextTick(() => {
        const track = newsTrack.value;
        if (track && posts.length && !window.matchMedia('(max-width: 768px)').matches) {
            track.scrollTo({ left: newsSetWidth(), behavior: 'instant' as ScrollBehavior });
        }
        recentlyViewed.load();
        nextTick(updateScrollStates);
        startNewsAutoplay();
    });
    window.addEventListener('resize', updateScrollStates);
});

onUnmounted(() => {
    window.removeEventListener('resize', updateScrollStates);
    pauseNewsAutoplay();
});
const scrollProducts = (direction: -1 | 1): void => {
    const track = productTrack.value;
    if (!track) return;

    track.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: 'smooth' });
};

const scrollSale = (direction: -1 | 1): void => {
    const track = saleTrack.value;
    if (!track) return;

    track.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: 'smooth' });
};

const scrollViewed = (direction: -1 | 1): void => {
    const track = viewedTrack.value;
    if (!track) return;

    track.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: 'smooth' });
};

const scrollCategories = (direction: -1 | 1): void => {
    const track = categoryTrack.value;
    if (!track) return;

    track.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: 'smooth' });
};

const updateScrollStates = (): void => {
    const tracks: [HTMLElement | null, typeof canScrollProducts][] = [
        [productTrack.value, canScrollProducts],
        [saleTrack.value, canScrollSale],
        [viewedTrack.value, canScrollViewed],
        [categoryTrack.value, canScrollCategories],
    ];

    for (const [track, state] of tracks) {
        state.value = !!track && track.scrollWidth > track.clientWidth + 4;
    }
};

const recentlyViewed = useRecentlyViewed();

const viewedProducts = computed(() =>
    recentlyViewed.items.value.map((item) => ({
        id: item.id,
        title: item.title,
        price: item.price,
        old_price: item.old_price ?? null,
        colors: [],
        images: item.image ? [{ url: item.image, thumbnail_url: item.image, is_main: true }] : [],
    }))
);

const categoryInitial = (name: string): string => name.trim().charAt(0).toUpperCase();

const modelsLabel = (count: number): string => {
    const mod10 = count % 10;
    const mod100 = count % 100;
    if (mod10 === 1 && mod100 !== 11) return 'модель';
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return 'модели';
    return 'моделей';
};

</script>

<style scoped>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.black-diamond-site {
    font-family: 'Montserrat', 'Segoe UI', sans-serif;
    background: #ffffff;
    color: #000000;
    overflow-x: hidden;
    line-height: 1.5;
}

/* Scroll offset for fixed header */
section {
    scroll-margin-top: 110px;
}

/* ---------- Общие секции ---------- */
.products,
.categories {
    padding: 56px 48px;
    background: #ffffff;
}

.categories,
.products-sale {
    background: #faf9f6;
}

.products-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    max-width: 1280px;
    margin: 0 auto 20px;
}

.section-title {
    font-size: 26px;
    font-weight: 700;
    letter-spacing: 1.5px;
    line-height: 1.25;
}

.products-title {
    text-align: left;
    margin: 0;
}

.products-header-actions {
    display: flex;
    align-items: center;
    gap: 14px;
}

.products-all {
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.4px;
    color: #111111;
    text-decoration: none;
    white-space: nowrap;
    transition: color 0.2s;
}

.products-all:hover {
    color: #96713b;
}

.products-empty {
    max-width: 1280px;
    margin: 0 auto;
    color: #666;
    font-size: 14px;
    text-align: center;
}

/* ---------- Кнопки каруселей ---------- */
.carousel-controls {
    display: flex;
    gap: 8px;
}

.carousel-controls button {
    display: grid;
    width: 34px;
    height: 34px;
    place-items: center;
    border: 1px solid #bbb;
    border-radius: 50%;
    background: #fff;
    color: #111;
    cursor: pointer;
    transition: background .2s ease, color .2s ease, border-color .2s ease;
}

.carousel-controls button:hover {
    border-color: #111;
    background: #111;
    color: #fff;
}

.carousel-controls button span {
    font-size: 22px;
    line-height: 1;
}

/* ---------- Категории ---------- */
.category-carousel,
.product-carousel {
    max-width: 1280px;
    margin: 0 auto;
}

.category-track,
.product-track {
    display: flex;
    gap: 16px;
    overflow-x: auto;
    padding: 4px 4px 14px;
    scroll-behavior: smooth;
    overscroll-behavior-x: contain;
}

.category-track {
    scroll-snap-type: x proximity;
    scrollbar-width: none;
}

.category-track::-webkit-scrollbar {
    display: none;
}

.category-card {
    flex: 0 0 calc((100% - 64px) / 5);
    min-width: 180px;
    background: #ffffff;
    color: #111111;
    border: 1px solid #e9e3da;
    border-radius: 10px;
    overflow: hidden;
    text-decoration: none;
    scroll-snap-align: start;
    transition: transform 0.25s, box-shadow 0.25s, border-color 0.25s;
}

.category-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.09);
    border-color: #d5c9b5;
}

.category-image {
    position: relative;
    width: 100%;
    height: 140px;
    background: linear-gradient(135deg, #f3ede1 0%, #e8dfcd 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.category-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.category-card:hover .category-image img {
    transform: scale(1.04);
}

.category-no-image {
    font-size: 44px;
    font-weight: 300;
    color: rgba(139, 107, 53, 0.35);
    line-height: 1;
}

.category-info {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px 14px 14px;
}

.category-name {
    font-size: 14px;
    font-weight: 600;
    line-height: 1.35;
}

.category-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.category-count {
    font-size: 11px;
    color: #96713b;
    font-weight: 600;
    letter-spacing: 0.4px;
    text-transform: uppercase;
}

.category-arrow {
    font-size: 16px;
    color: #111111;
    transition: transform 0.25s;
}

.category-card:hover .category-arrow {
    transform: translateX(3px);
}

/* ---------- Товары ---------- */
.product-track {
    scroll-snap-type: x mandatory;
    scrollbar-width: thin;
    scrollbar-color: #aaa transparent;
}

.product-track > * {
    flex: 0 0 calc((100% - 64px) / 5);
    min-width: 180px;
    scroll-snap-align: start;
}

/* ---------- Новости ---------- */
.news-section {
    padding: 0;
    background: #f3f0e9;
}

.news-section-top {
    padding-top: 120px;
}

.news-carousel {
    position: relative;
    width: 100%;
}

.news-track {
    display: flex;
    gap: 0;
    overflow-x: auto;
    padding: 0;
    scroll-behavior: smooth;
    scroll-snap-type: x proximity;
    scrollbar-width: none;
    overscroll-behavior-x: contain;
}

.news-track::-webkit-scrollbar {
    display: none;
}

.news-card {
    position: relative;
    flex: 0 0 100%;
    min-width: 0;
    aspect-ratio: 24 / 9;
    max-height: 400px;
    display: block;
    overflow: hidden;
    background: #111;
    color: #fff;
    text-decoration: none;
    scroll-snap-align: start;
}

.news-card:hover .news-image {
    transform: scale(1.03);
}

.news-image {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: #2a2a2a;
    transition: transform .5s ease;
}

.news-image-empty {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #777;
    font-size: 13px;
    letter-spacing: 1px;
}

.news-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 24px 48px 52px;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.7) 0%, rgba(0, 0, 0, 0.22) 45%, transparent 75%);
}

.news-type {
    align-self: flex-start;
    margin-bottom: 8px;
    padding: 4px 10px;
    background: #96713b;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.news-overlay h3 {
    margin-bottom: 6px;
    max-width: 800px;
    font-size: 22px;
    font-weight: 700;
    line-height: 1.25;
    color: #fff;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.news-date {
    font-size: 12px;
    color: rgba(255, 255, 255, 0.75);
    letter-spacing: 0.4px;
}

.news-progress-control {
    position: absolute;
    left: 50%;
    bottom: 14px;
    transform: translateX(-50%);
    z-index: 5;
    width: min(320px, calc(100% - 64px));
}

.news-progress-track {
    display: flex;
    align-items: flex-start;
    justify-content: center;
    gap: 10px;
    min-width: 0;
}

.news-progress-number {
    color: rgba(255, 255, 255, 0.62);
    font-size: 12px;
    font-weight: 600;
    line-height: 1;
    transition: color 0.2s ease;
}

.news-progress-line {
    display: block;
    width: 100%;
    height: 3px;
    overflow: hidden;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.38);
}

.news-progress-fill {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: #e0c58e;
    box-shadow: 0 0 8px rgba(224, 197, 142, 0.45);
    transition: width 0.08s linear;
}

.news-progress-step {
    display: flex;
    flex: 1 1 0;
    flex-direction: column;
    align-items: stretch;
    gap: 6px;
    min-width: 0;
    padding: 2px 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}

.news-progress-step.active .news-progress-number {
    color: #e0c58e;
}

.news-progress-step:focus-visible {
    border-radius: 5px;
    outline: 1px solid #e0c58e;
    outline-offset: -2px;
}

.news-dot {
    position: relative;
    overflow: hidden;
    min-width: 26px;
    height: 26px;
    padding: 0 6px;
    border: none;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.18);
    backdrop-filter: blur(6px);
    color: rgba(255, 255, 255, 0.85);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background .2s ease, color .2s ease, transform .2s ease;
}

.news-dot::before {
    position: absolute;
    inset: 0 auto 0 0;
    width: var(--news-progress, 0%);
    border-radius: inherit;
    background: linear-gradient(110deg, #b9975d, #e0c58e);
    content: '';
    transition: width 0.08s linear;
}

.news-dot.active {
    min-width: 40px;
    border-radius: 999px;
    background: rgba(32, 27, 21, 0.72);
    color: #fff;
    transform: none;
}

.news-dot > span {
    position: relative;
    z-index: 1;
}

.news-dot:hover {
    background: rgba(255, 255, 255, 0.35);
    color: #fff;
}

/* ---------- Планшет ---------- */
@media (max-width: 1024px) {
    .products,
    .categories {
        padding: 44px 28px;
    }

    .category-card,
    .product-track > * {
        flex-basis: calc((100% - 32px) / 3);
    }

    .news-overlay {
        padding: 20px 28px 48px;
    }
}

/* ---------- Мобильные ---------- */
@media (max-width: 768px) {
    .black-diamond-site {
        width: 100%;
        max-width: 100%;
        overflow-x: clip;
    }

    section {
        scroll-margin-top: 100px;
    }

    .products,
    .categories {
        padding: 32px 16px;
    }

    .products-header {
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .section-title,
    .products-title {
        flex: 1 1 100%;
        font-size: 18px;
        letter-spacing: 0.8px;
    }

    .products-header-actions {
        width: 100%;
        justify-content: space-between;
        gap: 10px;
    }

    .products-all {
        font-size: 13px;
    }

    .carousel-controls {
        gap: 6px;
    }

    .carousel-controls button {
        width: 30px;
        height: 30px;
    }

    .carousel-controls button span {
        font-size: 20px;
    }

    /* Новости */
    .news-section-top {
        padding-top: 112px;
    }

    .news-track {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        overflow: hidden;
    }

    .news-card {
        grid-area: 1 / 1;
        width: 100%;
        min-width: 0;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.35s ease;
    }

    .news-card.is-active-mobile {
        opacity: 1;
        pointer-events: auto;
    }

    .news-card {
        aspect-ratio: 4 / 3;
        max-height: 340px;
    }

    .news-image {
        object-fit: contain;
        object-position: center;
        transform: none;
    }

    .news-card:hover .news-image {
        transform: none;
    }

    .news-overlay {
        padding: 16px 16px 44px;
    }

    .news-overlay h3 {
        font-size: 16px;
        line-height: 1.3;
    }

    .news-type {
        font-size: 10px;
        padding: 3px 8px;
        margin-bottom: 6px;
    }

    .news-date {
        font-size: 11px;
    }

    .news-progress-control {
        bottom: 10px;
        width: min(190px, calc(100% - 32px));
    }

    .news-progress-track {
        gap: 6px;
    }

    /* Карусели */
    .category-track,
    .product-track {
        gap: 10px;
        margin-right: -16px;
        padding: 4px 16px 12px 2px;
        scroll-snap-type: x mandatory;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }

    .category-track::-webkit-scrollbar,
    .product-track::-webkit-scrollbar {
        display: none;
    }

    .product-track > * {
        flex: 0 0 min(52vw, 210px);
        max-width: min(52vw, 210px);
        min-width: 0;
    }

    .category-card {
        flex: 0 0 min(46vw, 180px);
        min-width: 0;
        border-radius: 8px;
    }

    .category-image {
        height: 110px;
    }

    .category-info {
        padding: 10px 12px 12px;
        gap: 6px;
    }

    .category-name {
        font-size: 13px;
    }

    .category-count {
        font-size: 10px;
    }

    .category-no-image {
        font-size: 36px;
    }
}

/* ---------- Маленькие смартфоны ---------- */
@media (max-width: 480px) {
    .products,
    .categories {
        padding: 28px 12px;
    }

    .section-title,
    .products-title {
        font-size: 16px;
    }

    .news-section-top {
        padding-top: 112px;
    }

    .news-card {
        aspect-ratio: 1 / 1;
        max-height: 300px;
    }

    .category-track,
    .product-track {
        margin-right: -12px;
        padding-right: 12px;
    }
}

/* ---------- Очень узкие экраны ---------- */
@media (max-width: 360px) {
    .section-title,
    .products-title {
        font-size: 15px;
        letter-spacing: 0.5px;
    }

    .news-overlay {
        padding-left: 12px;
        padding-right: 12px;
    }

    .product-track > * {
        flex-basis: 60vw;
        max-width: 60vw;
    }

    .category-card {
        flex-basis: 56vw;
    }
}
</style>
