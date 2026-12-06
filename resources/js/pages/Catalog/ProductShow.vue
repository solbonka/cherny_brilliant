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
const currentImage = ref<string>('');
const addedToCart = ref(false);
const quantity = ref(1);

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
    favoritesStore.load();
    cartStore.load();
    recentlyViewed.load();
    window.addEventListener('resize', onResize);
    setTimeout(updateScrollStates, 50);
    const initial = props.product.variants?.find(v => Number(v.stock ?? 0) > 0) ?? props.product.variants?.[0];
    selectedSize.value = norm(initial?.size) || null;
    selectedColor.value = norm(initial?.color) || null;

    const mainImg = props.product.images.find(img => img.is_main) || props.product.images[0];
    currentImage.value = mainImg?.url || '/placeholder.jpg';

    useRecentlyViewed().remember({
        id: props.product.id,
        title: props.product.title,
        price: props.product.price,
        old_price: props.product.old_price ?? null,
        image: mainImg?.thumbnail_url || mainImg?.url || null,
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
});

const changeImage = (url: string) => {
    currentImage.value = url;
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
    'белый': '#f5f5f5',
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

const whatsappLink = computed(() => {
    const details = [
        selectedSize.value ? `размер ${selectedSize.value}` : null,
        selectedColor.value ? `цвет: ${selectedColor.value}` : null,
    ].filter(Boolean).join(', ');
    const text = `Здравствуйте! Интересует товар: ${props.product.title}${details ? ` (${details})` : ''}`;
    return `https://wa.me/79025647339?text=${encodeURIComponent(text)}`;
});

const addToCart = () => {
    for (let i = 0; i < Math.min(quantity.value, availableStock()); i++) {
        const variant = selectedVariant.value;
        cartStore.add({ ...props.product, variantId: variant?.id ?? null, variantName: variant?.name, size: variant?.size, color: variant?.color, price: currentPrice(), stock: variant?.stock ?? props.product.stock });
    }

    addedToCart.value = true;
    setTimeout(() => addedToCart.value = false, 2000);

    quantity.value = 1;
};
</script>

<template>
    <DefaultLayout>
        <Head :title="product.title + ' — ЧЕРНЫЙ БРИЛЛИАНТ'" />

        <div class="product-show-page">
            <div class="container">
                <nav class="breadcrumbs">
                    <Link href="/" class="link">Главная</Link>
                    <span class="sep">/</span>
                    <Link href="/catalog" class="link">Каталог</Link>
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
                            <img :src="currentImage" :alt="product.title" />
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

                        <div class="params">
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

                        <a :href="whatsappLink" target="_blank" rel="noopener" class="ask-btn">
                            Задать вопрос о товаре
                        </a>
                    </div>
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
    </DefaultLayout>
</template>

<style scoped>
.product-show-page { padding: 120px 0 100px; background: #f8f8f8; min-height: 100vh; }
.container { max-width: 1400px; margin: 0 auto; padding: 0 40px; }

.breadcrumbs { margin-bottom: 28px; font-size: 14px; color: #888; display: flex; align-items: center; flex-wrap: wrap; }
.breadcrumbs .link { color: #555; text-decoration: none; transition: color 0.2s; }
.breadcrumbs .link:hover { color: #8b6b35; }
.breadcrumbs .sep { margin: 0 10px; color: #ccc; }
.breadcrumbs .current { font-weight: 600; color: #111111; }

.product-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 64px; align-items: start; }

.gallery { display: flex; flex-direction: column; gap: 16px; position: sticky; top: 140px; }
.main-photo {
    position: relative;
    aspect-ratio: 4 / 5;
    overflow: hidden;
    border-radius: 14px;
    border: 1px solid #ececec;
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
    border: 1px solid #ececec;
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
    border: 1px solid #ececec;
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
.add-btn:hover:not(:disabled) { background: #8b6b35; }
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

.accordion { margin-top: 24px; border-top: 1px solid #ececec; }
.accordion-item { border-bottom: 1px solid #ececec; }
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
.accordion-header:hover { color: #8b6b35; }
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
    .info .title { font-size: 20px; }
    .price { font-size: 20px; }
    .thumbs img { width: 64px; height: 64px; }
    .quantity-block { flex-direction: column; align-items: stretch; }
    .quantity-selector { justify-content: center; }
    .related-title { font-size: 18px; }
    .product-track :deep(.product-item) { flex-basis: min(78vw, 300px); }
}
</style>
