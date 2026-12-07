<template>
    <DefaultLayout>
        <Head title="ЧЕРНЫЙ БРИЛЛИАНТ"></Head>

        <div class="black-diamond-site">

            <section v-if="posts.length" id="news" class="news-section news-section-top">
                <div class="news-carousel" @pointerdown="pauseNewsAutoplay" @pointerup="startNewsAutoplay" @pointercancel="startNewsAutoplay">
                    <div ref="newsTrack" class="news-track" role="region" aria-roledescription="карусель" aria-label="Новости и акции" @scroll.passive="handleNewsScroll" @wheel.passive="noteNewsInteraction">
                        <Link v-for="(post, index) in loopedPosts" :key="`${post.id}-${index}`" :href="`/news/${post.id}`" class="news-card">
                            <img v-if="post.image_url" :src="post.image_url" :alt="post.title" class="news-image" />
                            <div v-else class="news-image news-image-empty">Нет фото</div>
                            <div class="news-overlay">
                                <span class="news-type" :class="post.type">{{ post.type === 'promotion' ? 'Акция' : 'Новость' }}</span>
                                <h3>{{ post.title }}</h3>
                                <span v-if="post.published_at" class="news-date">{{ formatNewsDate(post.published_at) }}</span>
                            </div>
                        </Link>
                    </div>
                    <div v-if="posts.length > 1" ref="newsDots" class="news-dots" role="tablist" aria-label="Страницы новостей">
                        <button
                            v-for="(_, index) in posts"
                            :key="index"
                            type="button"
                            class="news-dot"
                            :class="{ active: activeNewsIndex === index }"
                            :aria-label="`Новость ${index + 1}`"
                            @click="goToNews(index)"
                        >{{ index + 1 }}</button>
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

            <!-- About Section -->
            <section id="about" class="about">
                <div class="about-content">
                    <div class="about-text">
                        <h2>О МАГАЗИНЕ</h2>
                        <p>
                            «Чёрный бриллиант» — салон верхней одежды в Улан-Удэ. В каталоге представлены товары магазина,
                            цена и наличие указаны в карточках товаров.
                        </p>
                        <p>
                            Выберите интересующие модели онлайн, а перед поездкой в салон уточните наличие и детали по телефону
                            или в мессенджере.
                        </p>

                        <ul class="about-features">
                            <li v-for="feature in features" :key="feature">{{ feature }}</li>
                        </ul>
                    </div>
                    <div class="about-image">
                        <img src="black_diamond.jpg" alt="лого">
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
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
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
const newsDots = ref<HTMLElement | null>(null);
const activeNewsIndex = ref(0);
const newsAutoplayTimer = ref<ReturnType<typeof setInterval> | null>(null);
const lastNewsInteraction = ref(0);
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
    const track = newsTrack.value;
    const step = newsCardStep();
    const setWidth = newsSetWidth();
    if (!track || !step || !setWidth) return;

    track.scrollTo({ left: setWidth + index * step, behavior: 'smooth' });
    activeNewsIndex.value = index;
    startNewsAutoplay();
};

const NEWS_AUTOPLAY_MS = 5000;

const startNewsAutoplay = (): void => {
    if (newsAutoplayTimer.value) {
        clearInterval(newsAutoplayTimer.value);
    }
    if (posts.length < 2) return;

    newsAutoplayTimer.value = setInterval(() => {
        const track = newsTrack.value;
        const step = newsCardStep();
        const setWidth = newsSetWidth();
        if (!track || !step || !setWidth || document.hidden) return;
        if (Date.now() - lastNewsInteraction.value < 3000) return;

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
    }, NEWS_AUTOPLAY_MS);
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
};

watch(activeNewsIndex, async () => {
    await nextTick();
    newsDots.value?.querySelector('.news-dot.active')?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
});

onMounted(() => {
    nextTick(() => {
        const track = newsTrack.value;
        if (track && posts.length) {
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
const features: string[] = [
    'Салон меха и верхней одежды в центре Улан-Удэ.',
    'Адрес: ул. Балтахинова, 36, рядом с остановкой «Центральный рынок».',
    'Открыты ежедневно с 10:00 до 20:00.',
    'Перед поездкой можно уточнить наличие модели по телефону.',
];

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
    line-height: 1.6;
}

/* Scroll offset for fixed header */
section {
    scroll-margin-top: 120px;
}

.btn {
    padding: 18px 45px;
    text-decoration: none;
    font-size: 16px;
    font-weight: 600;
    border: 2px solid;
    transition: all 0.3s;
    letter-spacing: 1px;
    cursor: pointer;
    background: none;
}

.btn-primary {
    background: #111111;
    color: #ffffff;
    border-color: #111111;
}

.btn-primary:hover {
    background: transparent;
    color: #111111;
}

/* Categories Section */
.categories {
    padding: 100px 80px;
    background: #f8f8f8;
}

.categories .products-header {
    margin-bottom: 30px;
}

.category-carousel {
    max-width: 1400px;
    margin: 0 auto;
}

.category-track {
    display: flex;
    gap: 24px;
    overflow-x: auto;
    padding: 4px 4px 18px;
    scroll-behavior: smooth;
    scroll-snap-type: x proximity;
    scrollbar-width: none;
    overscroll-behavior-x: contain;
}

.category-track::-webkit-scrollbar {
    display: none;
}

.category-card {
    flex: 0 0 calc((100% - 72px) / 4);
    min-width: 240px;
    background: #ffffff;
    color: #111111;
    border: 1px solid #ececec;
    border-radius: 14px;
    overflow: hidden;
    text-decoration: none;
    scroll-snap-align: start;
    transition: transform 0.3s, box-shadow 0.3s, border-color 0.3s;
}

.category-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.1);
    border-color: #d5c9b5;
}

.category-image {
    position: relative;
    width: 100%;
    height: 200px;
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
    font-size: 64px;
    font-weight: 300;
    color: rgba(139, 107, 53, 0.35);
    line-height: 1;
}

.category-info {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 20px 22px 22px;
}

.category-name {
    font-size: 17px;
    font-weight: 600;
    line-height: 1.4;
    letter-spacing: 0.3px;
}

.category-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.category-count {
    font-size: 13px;
    color: #8b6b35;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.category-arrow {
    font-size: 20px;
    color: #111111;
    transition: transform 0.3s;
}

.category-card:hover .category-arrow {
    transform: translateX(4px);
}

/* Products Section */
.products {
    padding: 100px 80px;
    background: #ffffff;
}

.products-sale {
    background: #f8f8f8;
}

.products-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    max-width: 1400px;
    margin: 0 auto 30px;
}

.products-title {
    text-align: left;
    margin-bottom: 0;
}

.products-header-actions {
    display: flex;
    align-items: center;
    gap: 20px;
}

.products-header-actions .carousel-controls {
    margin-bottom: 0;
}

.products-all {
    font-size: 16px;
    font-weight: 600;
    letter-spacing: 0.5px;
    color: #111111;
    text-decoration: none;
    white-space: nowrap;
    transition: color 0.2s;
}

.products-all:hover {
    color: #8b6b35;
}

.section-title {
    text-align: center;
    font-size: 48px;
    font-weight: 700;
    margin-bottom: 20px;
    letter-spacing: 3px;
}

.section-subtitle {
    text-align: center;
    font-size: 18px;
    color: #666666;
    margin-bottom: 60px;
    max-width: 800px;
    margin-left: auto;
    margin-right: auto;
}

.product-carousel {
    max-width: 1400px;
    margin: 0 auto;
}

.carousel-controls {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-bottom: 16px;
}

.carousel-controls button {
    display: grid;
    width: 42px;
    height: 42px;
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

.carousel-controls button span { font-size: 28px; line-height: 1; }

.product-track {
    display: flex;
    gap: 24px;
    overflow-x: auto;
    padding: 4px 4px 18px;
    scroll-behavior: smooth;
    scroll-snap-type: x mandatory;
    scrollbar-width: thin;
    scrollbar-color: #aaa transparent;
    overscroll-behavior-x: contain;
}

.products-empty { max-width: 1400px; margin: 0 auto; color: #666; text-align: center; }

.news-section {
    padding: 90px 0;
    background: #f5f5f5;
}

.news-carousel {
    position: relative;
    width: 100%;
}

.news-dots {
    position: absolute;
    left: 50%;
    bottom: 28px;
    transform: translateX(-50%);
    z-index: 5;
    display: flex;
    align-items: center;
    gap: 10px;
}

.news-dot {
    min-width: 34px;
    height: 34px;
    padding: 0 8px;
    border: none;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.18);
    backdrop-filter: blur(6px);
    color: rgba(255, 255, 255, 0.85);
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background .2s ease, color .2s ease, transform .2s ease;
}

.news-dot:hover {
    background: rgba(255, 255, 255, 0.35);
    color: #fff;
}

.news-dot.active {
    background: #fff;
    color: #111;
    transform: scale(1.1);
}

.news-track {
    display: flex;
    gap: 0;
    overflow-x: auto;
    padding: 4px 0 18px;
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
    aspect-ratio: 21 / 9;
    max-height: 560px;
    display: block;
    overflow: hidden;
    background: #111;
    color: #fff;
    text-decoration: none;
    scroll-snap-align: start;
}

.news-card:hover .news-image {
    transform: scale(1.04);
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
    font-size: 14px;
    letter-spacing: 1px;
}

.news-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 36px 32px 30px;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.72) 0%, rgba(0, 0, 0, 0.25) 45%, transparent 75%);
}

.news-type {
    align-self: flex-start;
    margin-bottom: 12px;
    padding: 6px 14px;
    background: #8b6b35;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.news-overlay h3 {
    margin-bottom: 10px;
    font-size: 28px;
    font-weight: 700;
    line-height: 1.25;
    color: #fff;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.news-date {
    font-size: 14px;
    color: rgba(255, 255, 255, 0.75);
    letter-spacing: 0.5px;
}

/* About Section */
.about {
    background: #f8f8f8;
    padding: 100px 80px;
}

.about-content {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 80px;
    align-items: center;
}

.about-text h2 {
    font-size: 48px;
    font-weight: 700;
    margin-bottom: 30px;
    letter-spacing: 2px;
}

.about-text p {
    font-size: 17px;
    line-height: 1.8;
    color: #333333;
    margin-bottom: 20px;
}

.about-features {
    list-style: none;
    margin-top: 30px;
}

.about-features li {
    font-size: 16px;
    padding: 15px 0;
    border-bottom: 1px solid #dddddd;
    display: flex;
    align-items: center;
    gap: 15px;
}

.about-features li::before {
    content: '◆';
    font-size: 20px;
}

.about-image {
    height: 500px;
    background: linear-gradient(135deg, #000000, #2a2a2a);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 120px;
    color: #ffffff;
}

.about-image img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* заполняет контейнер, обрезая лишнее */
    display: block;
}

/* Tablet Styles */
@media (max-width: 1024px) {
    .products, .about, .categories {
        padding: 80px 40px;
    }

    .news-section {
        padding: 80px 0;
    }

    .about-content {
        gap: 50px;
    }
}

/* Mobile Styles */
@media (max-width: 768px) {
    section {
        scroll-margin-top: 130px;
    }

    .btn {
        padding: 12px 24px;
        font-size: 13px;
    }

    .products, .about, .categories {
        padding: 60px 20px;
    }

    .news-section {
        padding: 60px 0;
    }

    .section-title, .about h2 {
        font-size: 22px;
    }

    .section-subtitle {
        font-size: 14px;
    }

    .product-track {
        gap: 16px;
        margin-right: -20px;
        padding-right: 20px;
    }

    .category-track {
        gap: 16px;
        margin-right: -20px;
        padding-right: 20px;
    }

    .category-card {
        flex-basis: min(78vw, 300px);
        min-width: 0;
        min-height: 150px;
    }

    .news-card {
        height: 70vh;
        min-height: 340px;
        aspect-ratio: auto;
    }

    .news-overlay {
        padding: 24px 20px 22px;
    }

    .news-overlay h3 {
        font-size: 18px;
    }

    .news-dots {
        gap: 8px;
        max-width: calc(100% - 32px);
        overflow-x: auto;
        scrollbar-width: none;
        padding: 8px 4px;
        bottom: 16px;
    }

    .news-dots::-webkit-scrollbar {
        display: none;
    }

    .news-dot {
        flex: 0 0 auto;
        min-width: 30px;
        height: 30px;
        padding: 0 6px;
        font-size: 12px;
    }

    .about-content {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    .about-image {
        height: 350px;
        font-size: 80px;
    }

    footer {
        padding: 30px 20px;
    }
}

/* Small Mobile */
@media (max-width: 480px) {
    .section-title, .about h2 {
        font-size: 20px;
    }
}

/* Extra Small Mobile */
@media (max-width: 448px) {
    section {
        scroll-margin-top: 150px;
    }
}
/* Ultra Small Mobile */
@media (max-width: 268px) {
    section {
        scroll-margin-top: 170px;
    }
}

/* First section sits under the fixed header */
.news-section-top {
    padding-top: 150px;
}

@media (max-width: 768px) {
    .news-section-top {
        padding-top: 130px;
    }
}


/* =========================================
   MOBILE RESPONSIVE — BLACK DIAMOND
   Дополнительные переопределения мобильной версии
========================================= */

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
    .categories,
    .about {
        padding: 44px 16px;
    }

    /* Новости */
    .news-section {
        padding: 0;
    }

    .news-section-top {
        padding-top: 110px;
    }

    .news-card {
        height: auto;
        min-height: 0;
        aspect-ratio: 4 / 5;
        max-height: 520px;
    }

    .news-overlay {
        padding: 24px 18px 48px;
    }

    .news-overlay h3 {
        font-size: clamp(18px, 5vw, 24px);
        line-height: 1.3;
    }

    .news-type {
        font-size: 11px;
        padding: 5px 10px;
        margin-bottom: 8px;
    }

    .news-date {
        font-size: 12px;
    }

    .news-dots {
        bottom: 12px;
        gap: 6px;
    }

    /* Заголовки секций */
    .products-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
    }

    .products-title {
        flex: 1 1 100%;
        font-size: 21px;
        line-height: 1.25;
        letter-spacing: 1px;
        text-align: left;
        margin: 0;
    }

    .products-header-actions {
        width: 100%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .products-all {
        font-size: 14px;
    }

    .carousel-controls {
        gap: 6px;
    }

    .carousel-controls button {
        width: 34px;
        height: 34px;
    }

    .carousel-controls button span {
        font-size: 22px;
    }

    /* Карусели товаров и категорий */
    .product-carousel,
    .category-carousel {
        width: 100%;
        max-width: 100%;
        overflow: visible;
    }

    .product-track,
    .category-track {
        display: flex;
        gap: 12px;
        width: 100%;
        margin-right: -16px;
        padding: 4px 16px 16px 2px;
        overflow-x: auto;
        overflow-y: hidden;
        scroll-snap-type: x mandatory;
        scroll-behavior: smooth;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }

    .product-track::-webkit-scrollbar,
    .category-track::-webkit-scrollbar {
        display: none;
    }

    .product-track > * {
        flex: 0 0 min(78vw, 290px);
        max-width: min(78vw, 290px);
        min-width: 0;
        scroll-snap-align: start;
    }

    /* Категории */
    .category-card {
        flex: 0 0 min(76vw, 280px);
        min-width: 0;
        border-radius: 12px;
    }

    .category-image {
        height: 180px;
    }

    .category-info {
        padding: 14px;
        gap: 10px;
    }

    .category-name {
        font-size: 15px;
    }

    .category-count {
        font-size: 11px;
    }

    .category-no-image {
        font-size: 48px;
    }

    /* О магазине */
    .about-content {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    .about-text {
        width: 100%;
    }

    .about-text h2 {
        font-size: 24px;
        letter-spacing: 1px;
        margin-bottom: 18px;
    }

    .about-text p {
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 14px;
    }

    .about-features {
        margin-top: 20px;
    }

    .about-features li {
        font-size: 13px;
        padding: 12px 0;
        gap: 10px;
        align-items: flex-start;
    }

    .about-features li::before {
        font-size: 14px;
        flex-shrink: 0;
    }

    .about-image {
        width: 100%;
        height: auto;
        aspect-ratio: 4 / 3;
        font-size: 60px;
        overflow: hidden;
    }

    .about-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
}

/* Небольшие смартфоны */
@media (max-width: 480px) {
    .products,
    .categories,
    .about {
        padding: 36px 14px;
    }

    .news-section-top {
        padding-top: 100px;
    }

    .products-title {
        font-size: 19px;
    }

    .news-card {
        aspect-ratio: 3 / 4;
    }

    .category-image {
        height: 160px;
    }

    .product-track,
    .category-track {
        margin-right: -14px;
        padding-right: 14px;
    }
}

/* Очень узкие экраны */
@media (max-width: 360px) {
    .products-title {
        font-size: 17px;
        letter-spacing: 0.5px;
    }

    .products,
    .categories,
    .about {
        padding-left: 12px;
        padding-right: 12px;
    }

    .news-overlay {
        padding-left: 14px;
        padding-right: 14px;
    }

    .product-track > * {
        flex-basis: 82vw;
        max-width: 82vw;
    }

    .category-card {
        flex-basis: 82vw;
    }
}

</style>
