<template>
    <div class="product-item">
        <Link :href="`/catalog/${product.id}`" class="product-card">
            <div class="product-image">
                <img v-if="product.images?.length" :src="product.images.find(image => image.is_main)?.thumbnail_url || product.images[0]?.thumbnail_url || product.images[0]?.url" :alt="product.title" />
                <span v-else class="product-no-image">Фото пока нет</span>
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
import { computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useFavoritesStore } from '@/stores/favorites';

interface HomeProduct {
    id: number;
    title: string;
    price: number | string;
    old_price?: number | string | null;
    colors?: string[];
    images: { url: string; thumbnail_url?: string; is_main: boolean }[];
}

const props = defineProps<{ product: HomeProduct }>();

const favoritesStore = useFavoritesStore();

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
    border: 1px solid #ececec;
    border-radius: 14px;
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
    cursor: pointer;
    text-decoration: none;
    height: 100%;
}

.product-item:hover .product-card {
    transform: translateY(-6px);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.1);
}

.product-image {
    width: 100%;
    height: 380px;
    background: #f6f6f6;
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
    color: #bbbbbb;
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

.product-item:hover .product-image {
    background: #efefef;
}

.product-info {
    padding: 20px 22px 24px;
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
