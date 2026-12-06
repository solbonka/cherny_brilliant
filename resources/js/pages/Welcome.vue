<!-- App.vue -->
<template>
    <DefaultLayout>
        <Head title="ЧЕРНЫЙ БРИЛЛИАНТ"></Head>

        <div class="black-diamond-site">

            <!-- Hero Section -->
            <section id="home" class="hero">
                <div class="hero-content">
                    <h1 class="animate-fade-in-up">ЧЕРНЫЙ БРИЛЛИАНТ</h1>
                    <p class="subtitle animate-fade-in-up-delay-1">Верхняя одежда в Улан-Удэ</p>
                    <p class="description animate-fade-in-up-delay-2">
                        Посмотрите актуальные модели, цены и наличие в каталоге.
                        Для некоторых моделей доступны варианты размера и цвета.
                    </p>
                    <div class="cta-buttons animate-fade-in-up-delay-3">
                        <button class="btn btn-primary" @click="scrollToSection('collection')">Смотреть товары</button>
                        <button class="btn btn-secondary" @click="scrollToSection('contact')">Адрес и контакты</button>
                    </div>
                </div>
            </section>

            <!-- Shopping information -->
            <section class="experience">
                <h2>КАК ВЫБРАТЬ</h2>
                <div class="stats">
                    <div v-for="step in shoppingSteps" :key="step.title" class="stat-item">
                        <div class="stat-number">{{ step.title }}</div>
                        <div class="stat-label">{{ step.description }}</div>
                    </div>
                </div>
            </section>

            <!-- Products Section -->
            <section id="collection" class="products">
                <h2 class="section-title">ТОВАРЫ ИЗ КАТАЛОГА</h2>
                <p class="section-subtitle">Товары магазина с ценами и информацией о наличии.</p>

                <div v-if="products.length" class="product-carousel">
                    <div v-if="products.length > 1" class="carousel-controls" aria-label="Управление каруселью товаров">
                        <button type="button" aria-label="Предыдущие товары" @click="scrollProducts(-1)">
                            <span aria-hidden="true">‹</span>
                        </button>
                        <button type="button" aria-label="Следующие товары" @click="scrollProducts(1)">
                            <span aria-hidden="true">›</span>
                        </button>
                    </div>
                    <div ref="productTrack" class="product-track" role="region" aria-roledescription="карусель" aria-label="Товары из каталога">
                    <Link v-for="product in products" :key="product.id" :href="`/catalog/${product.id}`" class="product-card">
                        <div class="product-image">
                            <img v-if="product.images?.length" :src="product.images.find(image => image.is_main)?.thumbnail_url || product.images[0]?.thumbnail_url || product.images[0]?.url" :alt="product.title" />
                            <span v-else class="product-no-image">Фото пока нет</span>
                        </div>
                        <div class="product-info">
                            <div class="product-name">{{ product.title }}</div>
                            <div class="product-price">{{ formatPrice(product.price) }}</div>
                        </div>
                    </Link>
                    </div>
                </div>
                <p v-else class="products-empty">Скоро здесь появятся товары из каталога.</p>
                <div class="catalog-link-wrap"><Link href="/catalog" class="btn btn-primary">Перейти в каталог</Link></div>
            </section>

            <section v-if="posts.length" id="news" class="news-section">
                <h2 class="section-title">НОВОСТИ И АКЦИИ</h2>
                <p class="section-subtitle">Следите за новыми предложениями салона.</p>
                <div class="news-grid">
                    <Link v-for="post in posts" :key="post.id" :href="`/news/${post.id}`" class="news-card">
                        <img v-if="post.image_url" :src="post.image_url" :alt="post.title" class="news-image" />
                        <div class="news-content">
                            <span class="news-type" :class="post.type">{{ post.type === 'promotion' ? 'Акция' : 'Новость' }}</span>
                            <h3>{{ post.title }}</h3>
                            <p>{{ post.excerpt }}</p>
                            <span class="news-more">Подробнее →</span>
                        </div>
                    </Link>
                </div>
                <div class="catalog-link-wrap"><Link href="/news" class="btn btn-primary">Все новости и акции</Link></div>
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
import { ref } from 'vue';
import Contact from "@/pages/main/Contact.vue";
import DefaultLayout from "@/pages/main/DefaultLayout.vue";

interface Product {
    id: number;
    title: string;
    price: number | string;
    images: { url: string; thumbnail_url?: string; is_main: boolean }[];
}

interface ShoppingStep {
    title: string;
    description: string;
}

interface SitePostPreview {
    id: number;
    type: 'news' | 'promotion';
    title: string;
    excerpt: string | null;
    image_url: string | null;
}

const { products, posts } = defineProps<{ products: Product[]; posts: SitePostPreview[] }>();
const productTrack = ref<HTMLElement | null>(null);
const shoppingSteps: ShoppingStep[] = [
    { title: 'Выберите модель', description: 'Изучите товары, цены и характеристики в каталоге.' },
    { title: 'Найдите свой вариант', description: 'У некоторых моделей доступны размеры и цвета на выбор.' },
    { title: 'Загляните в салон', description: 'Улан-Удэ, ул. Балтахинова, 36 · ежедневно 10:00–20:00.' },
];

const features: string[] = [
    'Салон меха и верхней одежды в центре Улан-Удэ.',
    'Адрес: ул. Балтахинова, 36, рядом с остановкой «Центральный рынок».',
    'Открыты ежедневно с 10:00 до 20:00.',
    'Перед поездкой можно уточнить наличие модели по телефону.',
];

const formatPrice = (price: number | string): string => `${new Intl.NumberFormat('ru-RU').format(Number(price))} ₽`;

const scrollProducts = (direction: -1 | 1): void => {
    const track = productTrack.value;
    if (!track) return;

    track.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: 'smooth' });
};

const scrollToSection = (id: string): void => {
    const el = document.getElementById(id);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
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

/* Hero Section */
.hero {
    min-height: 100vh;
    background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)),
    linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #000000 100%);
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    padding-top: 120px;
}

.hero-content {
    text-align: center;
    color: #ffffff;
    max-width: 900px;
    padding: 20px;
}

.hero h1 {
    font-size: 64px;
    font-weight: 700;
    margin-bottom: 20px;
    letter-spacing: 4px;
    text-transform: uppercase;
}

.hero .subtitle {
    font-size: 24px;
    margin-bottom: 15px;
    font-weight: 300;
    letter-spacing: 2px;
}

.hero .description {
    font-size: 18px;
    margin-bottom: 40px;
    line-height: 1.8;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in-up {
    animation: fadeInUp 1s ease;
}

.animate-fade-in-up-delay-1 {
    animation: fadeInUp 1.2s ease;
}

.animate-fade-in-up-delay-2 {
    animation: fadeInUp 1.4s ease;
}

.animate-fade-in-up-delay-3 {
    animation: fadeInUp 1.6s ease;
}

.cta-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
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
    background: #ffffff;
    color: #000000;
    border-color: #ffffff;
}

.btn-primary:hover {
    background: transparent;
    color: #ffffff;
}

.btn-secondary {
    background: transparent;
    color: #ffffff;
    border-color: #ffffff;
}

.btn-secondary:hover {
    background: #ffffff;
    color: #000000;
}

/* Experience Section */
.experience {
    background: #000000;
    color: #ffffff;
    padding: 80px 80px;
    text-align: center;
}

.experience h2 {
    font-size: 48px;
    margin-bottom: 60px;
    font-weight: 700;
    letter-spacing: 3px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 60px;
    max-width: 1200px;
    margin: 0 auto;
}

.stat-item {
    padding: 40px 20px;
    border: 2px solid #ffffff;
    transition: all 0.3s;
}

.stat-item:hover {
    background: #ffffff;
    color: #000000;
    transform: translateY(-10px);
}

.stat-number {
    font-size: clamp(24px, 3vw, 36px);
    font-weight: 700;
    margin-bottom: 15px;
    line-height: 1.2;
}

.stat-label {
    font-size: 18px;
    letter-spacing: 1px;
    font-weight: 300;
}

/* Products Section */
.products {
    padding: 100px 80px;
    background: #ffffff;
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

.product-card {
    flex: 0 0 calc((100% - 72px) / 4);
    min-width: 230px;
    background: #000000;
    color: #ffffff;
    overflow: hidden;
    transition: all 0.3s;
    cursor: pointer;
    text-decoration: none;
    scroll-snap-align: start;
}

.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
}

.product-image {
    width: 100%;
    height: 350px;
    background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 64px;
    transition: all 0.3s;
    position: relative;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.product-no-image {
    color: #cccccc;
    font-size: 16px;
    letter-spacing: 1px;
}

.favorite-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(255, 255, 255, 0.9);
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
    z-index: 10;
}

.favorite-btn:hover {
    transform: scale(1.15);
    background: rgba(255, 255, 255, 1);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
}

.favorite-btn.active {
    animation: heartbeat 0.3s ease;
}

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.2); }
}

.product-card:hover .product-image {
    background: linear-gradient(135deg, #2a2a2a, #3a3a3a);
}

.product-info {
    padding: 30px;
}

.product-name {
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 10px;
    letter-spacing: 1px;
}

.product-description {
    font-size: 15px;
    color: #cccccc;
    line-height: 1.6;
}

.product-price {
    font-size: 20px;
    font-weight: 700;
    margin-top: 14px;
}

.products-empty { max-width: 1400px; margin: 0 auto; color: #666; text-align: center; }

.catalog-link-wrap {
    display: flex;
    justify-content: center;
    margin-top: 50px;
}

.news-section {
    padding: 90px 80px;
    background: #f5f5f5;
}

.news-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 28px;
    max-width: 1400px;
    margin: 0 auto;
}

.news-card {
    display: flex;
    flex-direction: column;
    background: #fff;
    color: #111;
    text-decoration: none;
    border: 1px solid #ddd;
    transition: transform .2s ease, box-shadow .2s ease;
}

.news-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, .12);
}

.news-image {
    width: 100%;
    height: 220px;
    object-fit: cover;
    background: #eee;
}

.news-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    align-items: flex-start;
    padding: 26px;
}

.news-type {
    margin-bottom: 12px;
    color: #8b6b35;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.news-content h3 {
    margin-bottom: 10px;
    font-size: 22px;
    line-height: 1.3;
}

.news-content p {
    color: #555;
    line-height: 1.6;
}

.news-more {
    margin-top: auto;
    padding-top: 20px;
    font-weight: 700;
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
    .hero h1 {
        font-size: 48px;
    }

    .hero .subtitle {
        font-size: 20px;
    }

    .products, .about, .experience, .news-section {
        padding: 80px 40px;
    }

    .stats {
        gap: 40px;
    }

    .about-content {
        gap: 50px;
    }
}

/* Mobile Styles */
@media (max-width: 768px) {
    section {
        scroll-margin-top: 80px;
    }

    .hero {
        min-height: 100vh;
        background-attachment: scroll;
        padding-top: 100px;
    }

    .hero h1 {
        font-size: 36px;
        letter-spacing: 2px;
    }

    .hero .subtitle {
        font-size: 18px;
    }

    .hero .description {
        font-size: 16px;
    }

    .cta-buttons {
        flex-direction: column;
        align-items: stretch;
        padding: 0 20px;
    }

    .btn {
        padding: 15px 30px;
        font-size: 15px;
    }

    .experience, .products, .about, .news-section {
        padding: 60px 20px;
    }

    .section-title, .about h2, .experience h2 {
        font-size: 32px;
    }

    .section-subtitle {
        font-size: 16px;
    }

    .stats {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .stat-number {
        font-size: 28px;
    }

    .product-track {
        gap: 16px;
        margin-right: -20px;
        padding-right: 20px;
    }

    .product-card {
        flex-basis: min(82vw, 340px);
    }

    .product-image {
        height: 300px;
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
    .hero h1 {
        font-size: 28px;
    }

    .hero .subtitle {
        font-size: 16px;
    }

    .section-title, .about h2, .experience h2 {
        font-size: 28px;
    }

    .stat-item {
        padding: 30px 15px;
    }

    .product-info {
        padding: 20px;
    }

    .product-name {
        font-size: 20px;
    }
}

/* Extra Small Mobile */
@media (max-width: 448px) {
    section {
        scroll-margin-top: 150px;
    }

    .hero {
        padding-top: 150px;
    }
}
/* Ultra Small Mobile */
@media (max-width: 268px) {
    section {
        scroll-margin-top: 170px;
    }

    .hero {
        padding-top: 170px;
    }
}
</style>
