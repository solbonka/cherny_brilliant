<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount, computed, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DefaultLayout from '@/pages/main/DefaultLayout.vue';
import HomeProductCard from '@/components/HomeProductCard.vue';
import { useFavoritesStore } from '@/stores/favorites';
import { useCartStore } from '@/stores/cart';
import { useRecentlyViewed } from '@/composables/useRecentlyViewed';

const props = defineProps<{
    product: {
        id: number;
        title: string;
        description: string | null;
        shop_description?: string | null;
        price: number;
        old_price?: number | null;
        stock?: number | null;
        size?: string | null;
        color?: string | null;
        material?: string | null;
        composition?: string | null;
        model_measurements?: string | null;
        product_measurements?: string | null;
        images: {
            id: number;
            url: string;
            thumbnail_url?: string;
            is_main: boolean;
            sort_order: number;
        }[];
        variants?: { id: number; name: string | null; size: string | null; color: string | null; price: number; stock: number | null }[];
        category?: { id: number; name: string } | null;
    };
    relatedProducts?: {
        id: number;
        title: string;
        price: number;
        old_price?: number | null;
        images?: { id: number; url: string; thumbnail_url?: string; is_main: boolean }[];
    }[];
}>();

const favoritesStore = useFavoritesStore();
const cartStore = useCartStore();
const origin = window.location.origin;

const seoDescription = computed(() => {
    const text = (props.product.shop_description || props.product.description || props.product.title)
        .replace(/<[^>]*>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    return text.length > 160 ? `${text.slice(0, 157)}…` : text;
});

const productUrl = computed(() => `${origin}/catalog/${props.product.id}`);

const ogImage = computed(() => {
    const image = props.product.images.find((img) => img.is_main) ?? props.product.images[0];
    if (!image?.url) return `${origin}/app/logo.png`;
    return image.url.startsWith('http') ? image.url : origin + image.url;
});

const productJsonLd = computed(() => JSON.stringify({
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: props.product.title,
    description: seoDescription.value,
    image: ogImage.value,
    url: productUrl.value,
    offers: {
        '@type': 'Offer',
        price: currentPrice(),
        priceCurrency: 'RUB',
        availability: availableStock() > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    },
}));
const currentImage = ref<string>('');
const imageLoadFailed = ref(false);
const addedToCart = ref(false);
const quantity = ref(1);
const catalogUrl = ref('/catalog');
const jsonLdScript = ref<HTMLScriptElement | null>(null);

const norm = (value?: string | null): string => (value ?? '').trim();

const variantStock = (variant?: { stock?: number | string | null } | null): number => {
    if (variant?.stock === null || variant?.stock === undefined) return Infinity;
    return Math.floor(Number(variant.stock));
};

const uniqueValues = (key: 'size' | 'color'): string[] => {
    const values = new Set<string>();
    for (const variant of props.product.variants || []) {
        const value = norm(variant[key]);
        if (value) values.add(value);
    }
    const list = [...values];
    if (key === 'size' && list.every(v => /^\d+(\.\d+)?$/.test(v))) {
        list.sort((a, b) => parseFloat(a) - parseFloat(b));
    } else {
        list.sort((a, b) => a.localeCompare(b, 'ru'));
    }
    return list;
};

const sizes = computed(() => uniqueValues('size'));
const colors = computed(() => uniqueValues('color'));

const selectedSize = ref<string | null>(null);
const selectedColor = ref<string | null>(null);

const selectedVariant = computed(() => {
    const list = props.product.variants || [];
    if (!list.length) return null;

    const size = selectedSize.value ?? '';
    const color = selectedColor.value ?? '';

    return list.find(v => norm(v.size) === size && norm(v.color) === color)
        ?? list.find(v => norm(v.size) === size)
        ?? list.find(v => norm(v.color) === color)
        ?? list.find(v => variantStock(v) > 0)
        ?? list[0];
});

const isSizeAvailable = (size: string): boolean =>
    (props.product.variants || []).some(v => norm(v.size) === size && variantStock(v) > 0);

const isColorAvailable = (color: string): boolean =>
    (props.product.variants || []).some(v => norm(v.color) === color && variantStock(v) > 0);

const selectSize = (size: string): void => {
    selectedSize.value = selectedSize.value === size ? null : size;
};

const selectColor = (color: string): void => {
    selectedColor.value = selectedColor.value === color ? null : color;
};

const availableStock = () => {
    const productStock = props.product.stock;
    if (productStock === null || productStock === undefined) {
        const stock = variantStock(selectedVariant.value);
        return stock === Infinity ? Infinity : stock;
    }
    const variant = selectedVariant.value;
    return Math.floor(Number(variant?.stock ?? productStock));
};
const currentPrice = () => Number(selectedVariant.value?.price ?? props.product.price);

const increaseQuantity = () => {
    quantity.value = Math.min(quantity.value + 1, availableStock());
};

const decreaseQuantity = () => {
    if (quantity.value > 1) {
        quantity.value--;
    }
};

// ✅ ИСПРАВИТЬ: Функцию setQuantity с правильной типизацией
const handleQuantityInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = parseInt(target.value) || 1;
    if (value >= 1) {
        quantity.value = Math.max(1, Math.min(value, availableStock()));
    } else {
        quantity.value = 1;
    }
};

onMounted(() => {
    const savedCatalogUrl = sessionStorage.getItem('catalog-return-url');
    if (savedCatalogUrl?.startsWith('/catalog')) {
        catalogUrl.value = savedCatalogUrl;
    }

    favoritesStore.load();
    cartStore.load();
    recentlyViewed.load();
    window.addEventListener('resize', onResize);
    setTimeout(updateScrollStates, 50);
    const initial = props.product.variants?.find(v => Number(v.stock ?? 0) > 0) ?? props.product.variants?.[0];
    selectedSize.value = norm(initial?.size) || null;
    selectedColor.value = norm(initial?.color) || null;

    const mainImg = props.product.images.find(img => img.is_main) || props.product.images[0];
    currentImage.value = mainImg?.url || '';

    useRecentlyViewed().remember({
        id: props.product.id,
        title: props.product.title,
        price: props.product.price,
        old_price: props.product.old_price ?? null,
        image: mainImg?.thumbnail_url || mainImg?.url || null,
    });

    jsonLdScript.value = document.createElement('script');
    jsonLdScript.value.type = 'application/ld+json';
    jsonLdScript.value.textContent = productJsonLd.value;
    document.head.appendChild(jsonLdScript.value);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
    jsonLdScript.value?.remove();
});

const changeImage = (url: string) => {
    currentImage.value = url;
    imageLoadFailed.value = false;
};

const toggleFavorite = () => favoritesStore.toggle(props.product.id);
const isFavorite = () => favoritesStore.items.includes(props.product.id);

const accordionSections = computed(() =>
    [
        { key: 'description', title: 'Описание', text: props.product.shop_description || props.product.description },
        { key: 'composition', title: 'Состав', text: props.product.composition },
        { key: 'model_measurements', title: 'Обмеры модели', text: props.product.model_measurements },
        { key: 'product_measurements', title: 'Обмеры изделия', text: props.product.product_measurements },
    ].filter((section) => !!section.text?.trim())
);

const openSections = ref<Record<string, boolean>>({ description: true });
const toggleSection = (key: string) => {
    openSections.value[key] = !openSections.value[key];
};

const relatedProducts = computed(() => props.relatedProducts || []);

const viewedTrack = ref<HTMLElement | null>(null);
const relatedTrack = ref<HTMLElement | null>(null);
const canScrollViewed = ref(false);
const canScrollRelated = ref(false);

const recentlyViewed = useRecentlyViewed();

const viewedProducts = computed(() =>
    recentlyViewed.items.value
        .filter((item) => item.id !== props.product.id)
        .map((item) => ({
            id: item.id,
            title: item.title,
            price: item.price,
            old_price: item.old_price ?? null,
            colors: [],
            images: item.image ? [{ url: item.image, thumbnail_url: item.image, is_main: true }] : [],
        }))
);

const scrollTrack = (track: HTMLElement | null, direction: -1 | 1): void => {
    track?.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: 'smooth' });
};

const updateScrollStates = (): void => {
    canScrollViewed.value = !!viewedTrack.value && viewedTrack.value.scrollWidth > viewedTrack.value.clientWidth + 4;
    canScrollRelated.value = !!relatedTrack.value && relatedTrack.value.scrollWidth > relatedTrack.value.clientWidth + 4;
};

watch(selectedVariant, () => {
    quantity.value = Math.min(quantity.value, availableStock() === Infinity ? quantity.value : Math.max(1, availableStock()));
});

const onResize = (): void => updateScrollStates();

const COLOR_HEX_MAP: Record<string, string> = {
    'бежевый': '#d9c7a7',
    'беж': '#d9c7a7',
    'песочный': '#d6c29a',
    'кремовый': '#ead9b8',
    'молочный': '#f0e6d2',
    'коричневый': '#6b4a2f',
    'шоколадный': '#4a2f1d',
    'черный': '#1a1a1a',
    'чёрный': '#1a1a1a',
    'графит': '#3c3c3c',
    'серый': '#9a9a9a',
    'серебристый': '#b8b8b8',
    'белый': '#f3f0e9',
    'синий': '#2b4c7e',
    'голубой': '#9fc3e0',
    'зеленый': '#3f5d45',
    'хаки': '#6f7355',
    'оливковый': '#6b6b3f',
    'красный': '#8e2f2f',
    'бордовый': '#5e1f24',
    'розовый': '#d8a7b1',
    'бежевый меланж': '#cbb89c',
    'антрацит': '#4a4a4a',
    'бежевый/коричневый': '#a98d68',
    'мультиколор': '#c9b8a3',
    'разноцветный': '#c9b8a3',
};

const colorHex = (name: string): string =>
    COLOR_HEX_MAP[name.trim().toLowerCase()] ?? '#cccccc';

const addToCart = () => {
    for (let i = 0; i < Math.min(quantity.value, availableStock()); i++) {
        const variant = selectedVariant.value;
        cartStore.add({ ...props.product, variantId: variant?.id ?? null, variantName: variant?.name, size: variant?.size, color: variant?.color, price: currentPrice(), stock: variant?.stock ?? props.product.stock });
    }

    addedToCart.value = true;
    setTimeout(() => addedToCart.value = false, 2000);

    quantity.value = 1;
};

const isQuestionModalOpen = ref(false);
const questionStatus = ref<'idle' | 'sending' | 'success' | 'error'>('idle');
const questionErrorText = ref('');
const questionErrors = ref<Record<string, string>>({});
const questionForm = ref({ name: '', phone: '', message: '' });

const questionDetails = (): string => {
    const details = [
        selectedSize.value ? `размер ${selectedSize.value}` : null,
        selectedColor.value ? `цвет: ${selectedColor.value}` : null,
    ].filter(Boolean).join(', ');
    return details;
};

const openQuestionModal = (): void => {
    questionStatus.value = 'idle';
    questionErrorText.value = '';
    questionErrors.value = {};
    isQuestionModalOpen.value = true;
};

const closeQuestionModal = (): void => {
    isQuestionModalOpen.value = false;
    questionForm.value = { name: '', phone: '', message: '' };
    questionErrors.value = {};
    questionErrorText.value = '';
    questionStatus.value = 'idle';
};

const submitQuestion = async (): Promise<void> => {
    questionStatus.value = 'sending';
    questionErrorText.value = '';
    questionErrors.value = {};

    try {
        const response = await fetch('/product-questions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                product_id: props.product.id,
                name: questionForm.value.name || null,
                phone: questionForm.value.phone || null,
                message: questionForm.value.message,
                details: questionDetails() || null,
            }),
        });

        const data = await response.json().catch(() => ({}));

        if (response.status === 422 && data.errors) {
            questionErrors.value = Object.fromEntries(
                Object.entries(data.errors).map(([key, value]) => [key, Array.isArray(value) ? value[0] : String(value)])
            );
            questionStatus.value = 'error';
            questionErrorText.value = 'Проверьте поля формы.';
            return;
        }

        if (!response.ok) {
            questionStatus.value = 'error';
            questionErrorText.value = data.message || 'Не удалось отправить вопрос. Попробуйте позже.';
            return;
        }

        questionStatus.value = 'success';
    } catch {
        questionStatus.value = 'error';
        questionErrorText.value = 'Не удалось отправить вопрос. Проверьте соединение и попробуйте ещё раз.';
    }
};
</script>

<template>
    <DefaultLayout>
        <Head :title="product.title + ' — ЧЕРНЫЙ БРИЛЛИАНТ'">
            <meta name="description" :content="seoDescription" />
            <link rel="canonical" :href="productUrl" />
            <meta property="og:title" :content="product.title + ' — ЧЕРНЫЙ БРИЛЛИАНТ'" />
            <meta property="og:description" :content="seoDescription" />
            <meta property="og:image" :content="ogImage" />
            <meta property="og:url" :content="productUrl" />
            <meta property="og:type" content="product" />
        </Head>

        <div class="product-show-page">
            <div class="container">
                <nav class="breadcrumbs">
                    <Link href="/" class="link">Главная</Link>
                    <span class="sep">/</span>
                    <Link :href="catalogUrl" class="link">Каталог</Link>
                    <template v-if="product.category">
                        <span class="sep">/</span>
                        <Link :href="`/catalog?category_id=${product.category.id}`" class="link">{{ product.category.name }}</Link>
                    </template>
                    <span class="sep">/</span>
                    <span class="current">{{ product.title }}</span>
                </nav>

                <div class="product-grid">
                    <div class="gallery">
                        <div class="main-photo">
                            <img v-if="currentImage && !imageLoadFailed" :src="currentImage" :alt="product.title" @error="imageLoadFailed = true" />
                            <div v-else class="product-photo-empty" role="img" :aria-label="`Фото товара ${product.title} пока нет`">
                                <span aria-hidden="true">◇</span>
                                <span>Фото пока нет</span>
                            </div>
                            <button @click.prevent="toggleFavorite" class="fav-big" :class="{ active: isFavorite() }" :aria-label="isFavorite() ? 'Удалить из избранного' : 'В избранное'">
                                {{ isFavorite() ? '❤️' : '🤍' }}
                            </button>
                        </div>

                        <div v-if="product.images.length > 1" class="thumbs">
                            <img
                                v-for="img in product.images"
                                :key="img.id"
                                :src="img.thumbnail_url || img.url"
                                :class="{ active: currentImage === img.url }"
                                @click="changeImage(img.url)"
                                loading="lazy"
                            />
                        </div>
                    </div>

                    <div class="info">
                        <h1 class="title">{{ product.title }}</h1>

                        <div v-if="colors.length || sizes.length" class="variant-groups">
                            <div v-if="colors.length" class="variant-group">
                                <span class="variant-label">Цвет</span>
                                <div class="variant-chips color-chips">
                                    <button
                                        v-for="color in colors"
                                        :key="color"
                                        type="button"
                                        class="color-chip"
                                        :class="{ active: selectedColor === color, unavailable: !isColorAvailable(color) }"
                                        :style="{ backgroundColor: colorHex(color) }"
                                        :title="color + (!isColorAvailable(color) ? ' — нет в наличии' : '')"
                                        :aria-label="'Цвет: ' + color"
                                        @click="selectColor(color)"
                                    ></button>
                                </div>
                            </div>
                            <div v-if="sizes.length" class="variant-group">
                                <span class="variant-label">Размер</span>
                                <div class="variant-chips">
                                    <button
                                        v-for="size in sizes"
                                        :key="size"
                                        type="button"
                                        class="variant-chip"
                                        :class="{ active: selectedSize === size }"
                                        :disabled="!isSizeAvailable(size)"
                                        @click="selectSize(size)"
                                    >
                                        {{ size }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="accordionSections.length" class="accordion">
                            <div v-for="section in accordionSections" :key="section.key" class="accordion-item">
                                <button type="button" class="accordion-header" @click="toggleSection(section.key)">
                                    <span>{{ section.title }}</span>
                                    <span class="accordion-icon" :class="{ open: openSections[section.key] }">+</span>
                                </button>
                                <div v-show="openSections[section.key]" class="accordion-body">
                                    <p class="accordion-text">{{ section.text }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="price-block">
                            <div class="price">{{ currentPrice().toLocaleString() }} ₽</div>
                            <div v-if="product.old_price" class="old-price">
                                {{ product.old_price.toLocaleString() }} ₽
                            </div>
                        </div>

                        <div v-if="product.stock !== null && product.stock !== undefined" class="stock-status">
                            {{ Number(product.stock) > 0 ? `В наличии: ${Math.floor(Number(product.stock))}` : 'Нет в наличии' }}
                        </div>

                        <div v-if="product.size || product.color || product.material" class="params">
                            <div v-if="product.size"><strong>Размер:</strong> {{ product.size }}</div>
                            <div v-if="product.color"><strong>Цвет:</strong> {{ product.color }}</div>
                            <div v-if="product.material"><strong>Материал:</strong> {{ product.material }}</div>
                        </div>

                        <div class="quantity-block">
                            <label class="quantity-label">Количество:</label>
                            <div class="quantity-selector">
                                <button
                                    class="quantity-btn"
                                    @click="decreaseQuantity"
                                    :disabled="quantity <= 1"
                                    aria-label="Уменьшить количество"
                                >
                                    −
                                </button>
                                <input
                                    type="number"
                                    class="quantity-input"
                                    :value="quantity"
                                    @input="handleQuantityInput"
                                    min="1"
                                    :max="availableStock() === Infinity ? undefined : availableStock()"
                                />
                                <button
                                    class="quantity-btn"
                                    @click="increaseQuantity"
                                    aria-label="Увеличить количество"
                                >
                                    +
                                </button>
                            </div>
                        </div>

                        <button @click="addToCart" class="add-btn" :class="{ added: addedToCart }" :disabled="availableStock() < 1">
                            {{ addedToCart ? '✓ Добавлено в корзину' : 'В корзину' }}
                        </button>

                        <button type="button" @click="openQuestionModal" class="ask-btn">
                            Задать вопрос о товаре
                        </button>
                    </div>
                </div>

                <div class="mobile-buy-bar">
                    <div class="mobile-buy-price">
                        <span>Цена</span>
                        <strong>{{ currentPrice().toLocaleString() }} ₽</strong>
                    </div>
                    <button type="button" class="mobile-buy-button" :disabled="availableStock() < 1" @click="addToCart">
                        {{ addedToCart ? 'В корзине' : 'В корзину' }}
                    </button>
                </div>

                <section v-if="viewedProducts.length" class="related">
                    <div class="related-header">
                        <h2 class="related-title">Вы смотрели</h2>
                        <div v-if="canScrollViewed" class="carousel-controls" aria-label="Управление каруселью просмотренных товаров">
                            <button type="button" aria-label="Предыдущие товары" @click="scrollTrack(viewedTrack, -1)"><span aria-hidden="true">‹</span></button>
                            <button type="button" aria-label="Следующие товары" @click="scrollTrack(viewedTrack, 1)"><span aria-hidden="true">›</span></button>
                        </div>
                    </div>
                    <div class="product-track-wrap">
                        <div ref="viewedTrack" class="product-track" role="region" aria-roledescription="карусель" aria-label="Недавно просмотренные товары">
                            <HomeProductCard v-for="product in viewedProducts" :key="product.id" :product="product" />
                        </div>
                    </div>
                </section>

                <section v-if="relatedProducts.length" class="related">
                    <div class="related-header">
                        <h2 class="related-title">Вам может понравиться</h2>
                        <div v-if="canScrollRelated" class="carousel-controls" aria-label="Управление каруселью рекомендаций">
                            <button type="button" aria-label="Предыдущие товары" @click="scrollTrack(relatedTrack, -1)"><span aria-hidden="true">‹</span></button>
                            <button type="button" aria-label="Следующие товары" @click="scrollTrack(relatedTrack, 1)"><span aria-hidden="true">›</span></button>
                        </div>
                    </div>
                    <div class="product-track-wrap">
                        <div ref="relatedTrack" class="product-track" role="region" aria-roledescription="карусель" aria-label="Похожие товары">
                            <HomeProductCard v-for="product in relatedProducts" :key="product.id" :product="product" />
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div v-if="isQuestionModalOpen" class="question-modal" @click.self="closeQuestionModal">
            <div class="question-modal-content">
                <button type="button" class="question-modal-close" @click="closeQuestionModal" aria-label="Закрыть">×</button>

                <template v-if="questionStatus !== 'success'">
                    <h3 class="question-modal-title">Вопрос о товаре</h3>
                    <p class="question-modal-subtitle">{{ product.title }}</p>

                    <form class="question-form" @submit.prevent="submitQuestion">
                        <label class="question-field">
                            <span>Ваше имя</span>
                            <input v-model="questionForm.name" type="text" maxlength="255" autocomplete="name" />
                        </label>
                        <label class="question-field">
                            <span>Телефон</span>
                            <input v-model="questionForm.phone" type="tel" maxlength="32" autocomplete="tel" placeholder="+7 ..." />
                        </label>
                        <label class="question-field">
                            <span>Сообщение <em>*</em></span>
                            <textarea v-model="questionForm.message" rows="4" maxlength="2000" required placeholder="Ваш вопрос..."></textarea>
                            <small v-if="questionErrors.message" class="question-error">{{ questionErrors.message }}</small>
                        </label>

                        <p v-if="questionStatus === 'error'" class="question-error">{{ questionErrorText }}</p>

                        <button type="submit" class="question-submit" :disabled="questionStatus === 'sending'">
                            {{ questionStatus === 'sending' ? 'Отправка...' : 'Отправить' }}
                        </button>
                    </form>
                </template>

                <div v-else class="question-success">
                    <p class="question-success-title">Спасибо!</p>
                    <p class="question-success-text">Ваш вопрос отправлен. Мы ответим вам в ближайшее время.</p>
                    <button type="button" class="question-submit" @click="closeQuestionModal">Закрыть</button>
                </div>
            </div>
        </div>
    </DefaultLayout>
</template>

<style scoped>
.product-show-page { padding: 120px 0 100px; background: #faf9f6; min-height: 100vh; }
.container { max-width: 1400px; margin: 0 auto; padding: 0 40px; }

.breadcrumbs { margin-bottom: 28px; font-size: 14px; color: #888; display: flex; align-items: center; flex-wrap: wrap; }
.breadcrumbs .link { color: #555; text-decoration: none; transition: color 0.2s; }
.breadcrumbs .link:hover { color: #96713b; }
.breadcrumbs .sep { margin: 0 10px; color: #ccc; }
.breadcrumbs .current { font-weight: 600; color: #111111; }

.product-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 64px; align-items: start; }

.gallery { display: flex; flex-direction: column; gap: 16px; position: sticky; top: 140px; }
.main-photo {
    position: relative;
    aspect-ratio: 4 / 5;
    overflow: hidden;
    border-radius: 14px;
    border: 1px solid #e9e3da;
    background: #f6f6f6;
    display: flex;
    align-items: center;
    justify-content: center;
}
.main-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    transition: transform 0.4s ease;
}
.main-photo:hover img { transform: scale(1.03); }

.fav-big {
    position: absolute;
    top: 16px;
    right: 16px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid #e9e3da;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
    transition: transform 0.2s;
    z-index: 10;
}
.fav-big:hover { transform: scale(1.1); }
.fav-big.active { animation: heartbeat 0.7s ease; }

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.25); }
}

.thumbs { display: flex; gap: 10px; flex-wrap: wrap; }
.thumbs img {
    width: 84px;
    height: 84px;
    object-fit: cover;
    object-position: center;
    border-radius: 10px;
    cursor: pointer;
    border: 2px solid transparent;
    background: #f6f6f6;
    transition: border-color 0.2s;
}
.thumbs img:hover { border-color: #d0d0d0; }
.thumbs img.active { border-color: #111111; }

.info .title { font-size: 32px; font-weight: 700; line-height: 1.25; margin-bottom: 20px; color: #111111; }
.price-block { display: flex; align-items: baseline; gap: 14px; margin-bottom: 28px; }
.price { font-size: 34px; font-weight: 800; color: #111111; }
.old-price { font-size: 20px; color: #999; text-decoration: line-through; }

.params { margin: 24px 0; font-size: 16px; color: #444; line-height: 1.9; }
.params div { margin-bottom: 6px; }
.params strong { color: #111111; font-weight: 600; }

.variant-groups { margin: 24px 0; display: flex; flex-direction: column; gap: 20px; }
.variant-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #888;
    margin-bottom: 10px;
}
.variant-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.variant-chip {
    min-width: 48px;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 600;
    font-family: inherit;
    color: #111111;
    background: #ffffff;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    cursor: pointer;
    transition: border-color 0.15s, background 0.15s, color 0.15s;
}
.variant-chip:hover:not(:disabled):not(.active) { border-color: #111111; }
.variant-chip.active {
    background: #111111;
    border-color: #111111;
    color: #ffffff;
}
.variant-chip:disabled {
    opacity: 0.35;
    cursor: not-allowed;
    text-decoration: line-through;
}

.color-chips { gap: 12px; }
.color-chip {
    width: 36px;
    height: 36px;
    min-width: 0;
    padding: 0;
    border-radius: 50%;
    border: 2px solid #e0e0e0;
    cursor: pointer;
    transition: border-color 0.15s, transform 0.15s, box-shadow 0.15s;
}
.color-chip:hover:not(.unavailable) { transform: scale(1.1); }
.color-chip.active {
    border-color: #111111;
    box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px #111111;
}
.color-chip.unavailable {
    opacity: 0.35;
    cursor: not-allowed;
}

.stock-status { font-size: 14px; color: #666; margin-bottom: 8px; }
.stock-status::before {
    content: '';
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #2e7d32;
    margin-right: 8px;
}

.quantity-block {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin: 32px 0;
    padding: 14px 18px;
    background: #ffffff;
    border: 1px solid #e9e3da;
    border-radius: 12px;
}
.quantity-label { font-size: 14px; font-weight: 600; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
.quantity-selector {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    background: #f6f6f6;
    border-radius: 10px;
    padding: 4px;
}
.quantity-btn {
    width: 40px;
    height: 40px;
    border: none;
    background: transparent;
    color: #111111;
    font-size: 20px;
    font-weight: 600;
    cursor: pointer;
    border-radius: 8px;
    transition: background 0.15s;
}
.quantity-btn:hover:not(:disabled) { background: #ffffff; }
.quantity-btn:disabled { opacity: 0.3; cursor: not-allowed; }
.quantity-input {
    width: 56px;
    height: 40px;
    border: none;
    background: transparent;
    text-align: center;
    font-size: 16px;
    font-weight: 700;
    color: #111111;
    outline: none;
}
.quantity-input::-webkit-inner-spin-button,
.quantity-input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
.quantity-input[type="number"] { -moz-appearance: textfield; }

.add-btn {
    width: 100%;
    padding: 18px 32px;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0.5px;
    background: #111111;
    color: #ffffff;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.2s, transform 0.15s;
}
.add-btn:hover:not(:disabled) { background: #96713b; }
.add-btn:active:not(:disabled) { transform: scale(0.99); }
.add-btn:disabled { background: #cccccc; cursor: not-allowed; }
.add-btn.added { background: #2e7d32; }

.ask-btn {
    display: block;
    margin-top: 14px;
    padding: 14px 32px;
    font-size: 15px;
    font-weight: 600;
    text-align: center;
    color: #111111;
    background: transparent;
    border: 1px solid #111111;
    border-radius: 12px;
    text-decoration: none;
    transition: background 0.2s, color 0.2s;
}
.ask-btn:hover { background: #111111; color: #ffffff; }

.accordion { margin-top: 24px; border-top: 1px solid #e9e3da; }
.accordion-item { border-bottom: 1px solid #e9e3da; }
.accordion-header {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 0;
    border: none;
    background: transparent;
    font-size: 16px;
    font-weight: 700;
    color: #111111;
    cursor: pointer;
    font-family: inherit;
    text-align: left;
}
.accordion-header:hover { color: #96713b; }
.accordion-icon {
    font-size: 22px;
    font-weight: 400;
    color: #999;
    transition: transform 0.25s;
    line-height: 1;
}
.accordion-icon.open { transform: rotate(45deg); }
.accordion-body { padding: 4px 0 18px; }
.accordion-text { font-size: 15px; line-height: 1.7; color: #555; white-space: pre-line; }

.related { margin-top: 64px; }
.related + .related { margin-top: 56px; }
.related-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}
.related-title { font-size: 24px; font-weight: 700; color: #111111; }

.carousel-controls { display: flex; gap: 10px; }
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
    transition: background 0.2s, color 0.2s, border-color 0.2s;
}
.carousel-controls button:hover { border-color: #111; background: #111; color: #fff; }
.carousel-controls button span { font-size: 26px; line-height: 1; }

.product-track-wrap { overflow: hidden; }
.product-track {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    padding: 4px 4px 16px;
    scroll-behavior: smooth;
    scroll-snap-type: x proximity;
    scrollbar-width: none;
    overscroll-behavior-x: contain;
}
.product-track::-webkit-scrollbar { display: none; }
.product-track :deep(.product-item) { flex: 0 0 calc((100% - 60px) / 4); min-width: 220px; }
.product-track :deep(.product-image) { height: 320px; }

.question-modal {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    overflow-y: auto;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
}
.question-modal-content {
    position: relative;
    width: 100%;
    max-width: 440px;
    margin: auto;
    background: #ffffff;
    border-radius: 16px;
    padding: 32px 28px 28px;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.25);
}
.question-modal-close {
    position: absolute;
    top: 12px;
    right: 16px;
    border: none;
    background: transparent;
    font-size: 28px;
    line-height: 1;
    color: #999;
    cursor: pointer;
    transition: color 0.2s;
}
.question-modal-close:hover { color: #111111; }
.question-modal-title {
    font-size: 22px;
    font-weight: 700;
    color: #111111;
    margin-bottom: 4px;
}
.question-modal-subtitle {
    font-size: 14px;
    color: #888;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e9e3da;
}
.question-form { display: flex; flex-direction: column; gap: 14px; }
.question-field { display: flex; flex-direction: column; gap: 6px; font-size: 14px; font-weight: 600; color: #444; }
.question-field em { color: #c0392b; font-style: normal; }
.question-field input,
.question-field textarea {
    font-family: inherit;
    font-size: 15px;
    font-weight: 400;
    color: #111111;
    padding: 12px 14px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    background: #fafafa;
    outline: none;
    transition: border-color 0.2s, background 0.2s;
    resize: vertical;
}
.question-field input:focus,
.question-field textarea:focus { border-color: #111111; background: #ffffff; }
.question-error { color: #c0392b; font-size: 13px; }
.question-submit {
    margin-top: 6px;
    padding: 14px 24px;
    font-size: 15px;
    font-weight: 700;
    color: #ffffff;
    background: #111111;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.2s;
}
.question-submit:hover:not(:disabled) { background: #96713b; }
.question-submit:disabled { background: #cccccc; cursor: not-allowed; }
.question-success { text-align: center; padding: 12px 0 4px; }
.question-success-title { font-size: 24px; font-weight: 700; color: #111111; margin-bottom: 8px; }
.question-success-text { font-size: 15px; color: #555; margin-bottom: 20px; }

.product-photo-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    height: 100%;
    min-height: 280px;
    color: #aaa195;
    font-size: 13px;
    letter-spacing: 0.04em;
}

.product-photo-empty span:first-child {
    color: #c3ad85;
    font-size: 42px;
}

.mobile-buy-bar { display: none; }

@media (max-width: 1024px) {
    .product-grid { grid-template-columns: 1fr; gap: 40px; }
    .gallery { position: static; }
    .info .title { font-size: 28px; }
    .price { font-size: 28px; }
    .product-track :deep(.product-item) { flex-basis: min(70vw, 280px); min-width: 0; }
    .product-track :deep(.product-image) { height: 260px; }
}

@media (max-width: 640px) {
    .container { padding: 0 20px; }
    .info .title { font-size: 18px; }
    .price { font-size: 18px; }
    .thumbs img { width: 64px; height: 64px; }
    .quantity-block { flex-direction: column; align-items: stretch; }
    .quantity-selector { justify-content: center; }
    .related-title { font-size: 16px; }
    .product-track :deep(.product-item) { flex-basis: min(78vw, 300px); }

    .product-show-page {
        padding-bottom: calc(160px + env(safe-area-inset-bottom));
    }

    .thumbs {
        flex-wrap: nowrap;
        overflow-x: auto;
        padding: 2px 2px 8px;
        scrollbar-width: thin;
    }

    .thumbs img { flex: 0 0 64px; }

    .mobile-buy-bar {
        position: fixed;
        right: 0;
        bottom: calc(66px + env(safe-area-inset-bottom));
        left: 0;
        z-index: 1200;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 16px calc(10px + env(safe-area-inset-bottom));
        border-top: 1px solid rgba(183, 160, 119, 0.28);
        background: rgba(31, 28, 24, 0.97);
        box-shadow: 0 -8px 26px rgba(0, 0, 0, 0.14);
        backdrop-filter: blur(12px);
    }

    .mobile-buy-price {
        display: flex;
        flex-direction: column;
        gap: 2px;
        color: #c3b9ab;
        font-size: 10px;
    }

    .mobile-buy-price strong {
        color: #f7f2e9;
        font-size: 15px;
    }

    .mobile-buy-button {
        min-width: 132px;
        min-height: 42px;
        padding: 0 18px;
        border: 0;
        border-radius: 8px;
        background: #c2a16a;
        color: #211b12;
        font: inherit;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        cursor: pointer;
    }

    .mobile-buy-button:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
}

/* Product detail visual refinement */
.product-show-page {
    padding-top: 132px;
    padding-bottom: 88px;
}

.container {
    max-width: 1320px;
    padding-right: clamp(20px, 4vw, 52px);
    padding-left: clamp(20px, 4vw, 52px);
}

.breadcrumbs {
    margin-bottom: 24px;
    color: #8d867b;
    font-size: 13px;
}

.breadcrumbs .link { color: #655e54; }
.breadcrumbs .current { color: #28231d; }
.breadcrumbs .sep { margin: 0 9px; color: #c9c0b3; }

.product-grid {
    grid-template-columns: minmax(0, 1.04fr) minmax(360px, 0.96fr);
    gap: clamp(28px, 4.5vw, 64px);
}

.gallery { top: 128px; gap: 12px; }

.main-photo {
    border-radius: 18px;
    border-color: #e7e0d5;
    background: linear-gradient(145deg, #f3f0e9, #ebe7df);
    box-shadow: 0 18px 48px rgba(36, 29, 20, 0.07);
}

.main-photo img { object-fit: contain; }
.main-photo:hover img { transform: scale(1.015); }

.fav-big {
    top: 18px;
    right: 18px;
    width: 46px;
    height: 46px;
    border-color: rgba(91, 73, 44, 0.12);
    background: rgba(255, 253, 249, 0.94);
    color: #332b20;
}

.thumbs { gap: 9px; }
.thumbs img {
    width: 74px;
    height: 82px;
    border-radius: 10px;
    border-width: 1px;
    border-color: #e7e0d5;
    background: #f3f0e9;
}
.thumbs img.active { border: 2px solid #ad8b52; }

.info {
    display: flex;
    flex-direction: column;
    padding: clamp(22px, 3vw, 34px);
    border: 1px solid #e8e1d6;
    border-radius: 18px;
    background: #fffdfa;
    box-shadow: 0 16px 42px rgba(36, 29, 20, 0.055);
}

.info > .title { order: 0; }
.info > .price-block { order: 1; }
.info > .stock-status { order: 2; }
.info > .variant-groups { order: 3; }
.info > .params { order: 4; }
.info > .quantity-block { order: 5; }
.info > .add-btn { order: 6; }
.info > .ask-btn { order: 7; }
.info > .accordion { order: 8; }

.info .title {
    margin: 0 0 18px;
    color: #211d18;
    font-size: clamp(25px, 2.2vw, 32px);
    font-weight: 600;
    letter-spacing: -0.035em;
    line-height: 1.24;
}

.price-block {
    align-items: center;
    gap: 12px;
    margin: 0 0 9px;
}

.price {
    color: #211d18;
    font-size: clamp(29px, 2.5vw, 36px);
    font-weight: 700;
    letter-spacing: -0.04em;
}

.old-price { color: #a39a8c; font-size: 17px; }

.stock-status {
    align-self: flex-start;
    margin: 0 0 10px;
    padding: 6px 10px;
    border-radius: 999px;
    background: #f0f4ed;
    color: #54724b;
    font-size: 12px;
    font-weight: 600;
}

.stock-status::before {
    width: 7px;
    height: 7px;
    background: #739768;
}

.variant-groups { gap: 17px; margin: 16px 0 8px; }
.variant-label {
    margin-bottom: 9px;
    color: #81786b;
    font-size: 11px;
    letter-spacing: 0.09em;
}
.variant-chips { gap: 7px; }
.variant-chip {
    min-width: 46px;
    padding: 9px 13px;
    border-color: #e5dfd4;
    border-radius: 9px;
    background: #fff;
    color: #373127;
    font-size: 13px;
}
.variant-chip:hover:not(:disabled):not(.active) { border-color: #ad8b52; }
.variant-chip.active {
    border-color: #b3945c;
    background: #b3945c;
    color: #211b12;
}
.color-chip { width: 32px; height: 32px; }
.color-chip.active {
    border-color: #fffdfa;
    box-shadow: 0 0 0 1px #fffdfa, 0 0 0 3px #ad8b52;
}

.params {
    margin: 15px 0 6px;
    padding: 13px 15px;
    border: 1px solid #eee8df;
    border-radius: 11px;
    background: #faf8f4;
    color: #625b50;
    font-size: 13px;
    line-height: 1.65;
}
.params div { margin: 0; }
.params strong { color: #322c23; }

.quantity-block {
    margin: 20px 0 12px;
    padding: 10px 12px 10px 15px;
    border-color: #e9e2d7;
    border-radius: 11px;
    background: #faf8f4;
}
.quantity-label { color: #6d6559; font-size: 11px; }
.quantity-selector { background: #f0ede7; }
.quantity-btn { width: 36px; height: 36px; color: #393226; }
.quantity-input { width: 42px; height: 36px; color: #29241d; }

.add-btn {
    min-height: 54px;
    padding: 15px 24px;
    border-radius: 10px;
    background: #b99a63;
    color: #211b12;
    font-size: 13px;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    box-shadow: 0 7px 18px rgba(145, 111, 54, 0.16);
}
.add-btn:hover:not(:disabled) { background: #c8aa73; }
.add-btn:disabled { background: #d7d1c7; color: #777064; }
.add-btn.added { background: #54724b; color: #fff; }

.ask-btn {
    margin-top: 10px;
    padding: 13px 22px;
    border-color: #ddd3c1;
    border-radius: 10px;
    color: #64563d;
    font-size: 13px;
}
.ask-btn:hover { border-color: #b99a63; background: #f6f1e7; color: #332819; }

.accordion {
    margin-top: 22px;
    border-top-color: #e9e2d7;
}
.accordion-item { border-bottom-color: #e9e2d7; }
.accordion-header { padding: 15px 0; color: #383127; font-size: 14px; }
.accordion-header:hover { color: #987642; }
.accordion-icon { color: #a18d69; }
.accordion-text { color: #6b645a; font-size: 14px; }

.related { margin-top: 72px; }
.related-title { color: #28231d; font-size: clamp(21px, 2vw, 26px); letter-spacing: -0.025em; }
.carousel-controls button { border-color: #ded7cb; background: #fffdfa; color: #393226; }
.carousel-controls button:hover { border-color: #b99a63; background: #b99a63; color: #211b12; }

.dark .info {
    border-color: #39342d;
    background: #211e1a;
    box-shadow: 0 16px 42px rgba(0, 0, 0, 0.16);
}
.dark .info .title,
.dark .price,
.dark .related-title { color: #eee9e1; }
.dark .breadcrumbs .link { color: #c2b9a9; }
.dark .breadcrumbs .current { color: #eee9e1; }
.dark .variant-chip { border-color: #494237; background: #29251f; color: #eee9e1; }
.dark .variant-chip.active { border-color: #c5a66b; background: #c5a66b; color: #211b12; }
.dark .params,
.dark .quantity-block { border-color: #39342d; background: #28241f; color: #c4bbad; }
.dark .params strong,
.dark .quantity-label,
.dark .quantity-btn,
.dark .quantity-input,
.dark .accordion-header { color: #eee9e1; }
.dark .quantity-selector { background: #1b1916; }
.dark .quantity-btn:hover:not(:disabled) { background: #39342d; }
.dark .accordion,
.dark .accordion-item { border-color: #39342d; }
.dark .accordion-text { color: #c4bbad; }
.dark .ask-btn { border-color: #62543b; color: #d6bd8b; }
.dark .ask-btn:hover { background: #30291e; color: #f0dfb8; }

@media (max-width: 1024px) {
    .product-grid { grid-template-columns: minmax(0, 1fr); gap: 24px; }
    .gallery { top: auto; }
    .info { max-width: 760px; width: 100%; margin: 0 auto; }
}

@media (max-width: 640px) {
    .product-show-page { padding-top: 112px; padding-bottom: 124px; }
    .container { padding-right: 16px; padding-left: 16px; }
    .breadcrumbs { margin-bottom: 16px; font-size: 11px; }
    .product-grid { gap: 18px; }
    .main-photo { border-radius: 14px; }
    .thumbs img { width: 58px; height: 64px; }
    .info { padding: 20px 17px; border-radius: 14px; }
    .info .title { font-size: 23px; }
    .price { font-size: 29px; }
    .quantity-block { flex-direction: row; align-items: center; }
    .related { margin-top: 48px; }
}
</style>
