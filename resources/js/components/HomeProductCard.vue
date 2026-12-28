<template>
    <div class="product-item">
        <Link :href="`/catalog/${product.id}`" class="product-card">
            <div class="product-image">
                <img v-if="product.images?.length && !imageFailed" :src="product.images.find(image => image.is_main)?.thumbnail_url || product.images[0]?.thumbnail_url || product.images[0]?.url" :alt="product.title" @error="imageFailed = true" />
                <span v-else class="product-no-image"><span aria-hidden="true">◇</span>Фото пока нет</span>
            </div>
            <div class="product-info">
                <div v-if="product.colors?.length" class="product-colors">
                    <span
                        v-for="color in product.colors"
                        :key="color"
                        class="color-dot"
                        :style="{ backgroundColor: colorHex(color) }"
                        :title="color"
                    ></span>
                </div>
                <div class="product-name">{{ product.title }}</div>
                <div class="product-price-row">
                    <span class="product-price">{{ formatPrice(product.price) }}</span>
                    <span v-if="product.old_price" class="product-old-price">{{ formatPrice(product.old_price) }}</span>
                </div>
                <div v-if="product.stock !== null && product.stock !== undefined" class="product-stock">
                    {{ Number(product.stock) > 0 ? `В наличии: ${Math.floor(Number(product.stock))}` : 'Нет в наличии' }}
                </div>
            </div>
        </Link>
        <button
            type="button"
            class="favorite-btn"
            :class="{ active: isFavorite }"
            @click="toggleFavorite"
            :title="isFavorite ? 'Удалить из избранного' : 'Добавить в избранное'"
        >
            {{ isFavorite ? '❤️' : '🤍' }}
        </button>
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useFavoritesStore } from '@/stores/favorites';

interface HomeProduct {
    id: number;
    title: string;
    price: number | string;
    old_price?: number | string | null;
    stock?: number | string | null;
    colors?: string[];
    images: { url: string; thumbnail_url?: string; is_main: boolean }[];
}

const props = defineProps<{ product: HomeProduct }>();

const favoritesStore = useFavoritesStore();
const imageFailed = ref(false);

const isFavorite = computed(() => favoritesStore.items.includes(props.product.id));

const toggleFavorite = (): void => {
    favoritesStore.toggle(props.product.id);
};

onMounted(() => favoritesStore.load());

const formatPrice = (price: number | string): string => `${new Intl.NumberFormat('ru-RU').format(Number(price))} ₽`;

const COLOR_HEX_MAP: Record<string, string> = {
    'бежевый': '#d9c7a7',
    'беж': '#d9c7a7',
    'песочный': '#d6c29a',
    'кремовый': '#ead9b8',
    'молочный': '#f0e6d2',
    'коричневый': '#6b4a2f',
    'шоколадный': '#4a2f1d',
    'черный': '#1a1a1a',
    'графит': '#3c3c3c',
    'серый': '#9a9a9a',
    'белый': '#ffffff',
    'синий': '#2b4c7e',
    'голубой': '#9fc3e0',
    'зеленый': '#3f5d45',
    'хаки': '#6f7355',
    'красный': '#8e2f2f',
    'бордовый': '#5e1f24',
    'розовый': '#d8a7b1',
    'бежевый меланж': '#cbb89c',
};

const colorHex = (name: string): string => {
    const key = name.trim().toLowerCase();
    return COLOR_HEX_MAP[key] ?? '#cccccc';
};
</script>

<style scoped>
.product-item {
    position: relative;
    flex: 0 0 calc((100% - 72px) / 4);
    min-width: 230px;
    scroll-snap-align: start;
}

.product-card {
    display: block;
    background: #ffffff;
    color: #111111;
    border: 1px solid #e8e2d9;
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    cursor: pointer;
    text-decoration: none;
    height: 100%;
}

.product-item:hover .product-card {
    transform: translateY(-4px);
    border-color: #d7c7ac;
    box-shadow: 0 14px 34px rgba(38, 30, 20, 0.1);
}

.product-image {
    width: 100%;
    height: 380px;
    background: #f2efe9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 64px;
    transition: background 0.3s;
    position: relative;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 0.4s ease;
}

.product-item:hover .product-image img {
    transform: scale(1.04);
}

.product-no-image {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    color: #bbbbbb;
    font-size: 12px;
    letter-spacing: 0.04em;
}

.product-no-image span { color: #c3ad85; font-size: 42px; }
.product-stock { margin-top: 2px; color: #8b6b35; font-size: 12px; font-weight: 600; }

.favorite-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(33, 29, 25, 0.08);
    border-radius: 50%;
    width: 42px;
    height: 42px;
    font-size: 20px;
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
    box-shadow: 0 5px 16px rgba(0, 0, 0, 0.16);
}

.favorite-btn.active {
    animation: heartbeat 0.3s ease;
}

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.2); }
}

.product-item:hover .product-image {
    background: #efefef;
}

.product-info {
    padding: 18px 18px 20px;
}

.product-name {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 12px;
    letter-spacing: 0;
    line-height: 1.4;
    color: #111111;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 45px;
}

.product-price-row {
    display: flex;
    align-items: baseline;
    gap: 10px;
}

.product-price {
    font-size: 18px;
    font-weight: 700;
    color: #111111;
}

.product-old-price {
    font-size: 14px;
    color: #999999;
    text-decoration: line-through;
}

.product-colors {
    display: flex;
    gap: 6px;
    margin-bottom: 10px;
}

.color-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 1px solid rgba(0, 0, 0, 0.12);
    display: inline-block;
}

@media (max-width: 768px) {
    .product-item {
        flex-basis: min(82vw, 340px);
    }

    .product-image {
        height: 260px;
    }

    .product-info {
        padding: 16px;
    }

    .product-name {
        font-size: 15px;
        min-height: 0;
    }

    .product-price {
        font-size: 16px;
    }

    .favorite-btn {
        width: 42px;
        height: 42px;
        font-size: 20px;
        top: 10px;
        right: 10px;
    }
}
</style>
