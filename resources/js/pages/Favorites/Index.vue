<template>
    <DefaultLayout>
        <Head title="Избранное - ЧЕРНЫЙ БРИЛЛИАНТ">
            <meta name="robots" content="noindex, nofollow" />
        </Head>

        <div class="black-diamond-site">
            <!-- Favorites Section -->
            <section class="favorite-page">
                <nav class="breadcrumbs" aria-label="Хлебные крошки">
                    <Link href="/" class="link">Главная</Link>
                    <span class="sep">/</span>
                    <span class="current">Избранное</span>
                </nav>
                <div class="favorite-header">
                    <h1>ИЗБРАННОЕ</h1>
                    <p v-if="favoriteProducts.length === 0" class="description">
                        У вас пока нет избранных товаров
                    </p>
                    <p v-else class="description">
                        Товаров в избранном: {{ favoriteProducts.length }}
                    </p>
                </div>

                <div v-if="favoriteProducts.length > 0" class="product-grid">
                    <div v-for="product in favoriteProducts" :key="product.id" class="product-card">
                        <!-- Кликабельная область (переход на страницу товара) -->
                        <Link :href="`/catalog/${product.id}`" class="product-card-link">
                            <div class="product-image">
                                <img
                                    :src="product.image || product.images?.find(i => i.is_main)?.thumbnail_url || product.images?.[0]?.thumbnail_url || product.images?.find(i => i.is_main)?.url || product.images?.[0]?.url || '/placeholder.jpg'"
                                    :alt="product.title"
                                />
                                <button
                                    class="favorite-btn active"
                                    @click.prevent="removeFavorite(product.id)"
                                    title="Удалить из избранного"
                                >
                                    ❤️
                                </button>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name">{{ product.title }}</h3>
                                <p v-if="product.description" class="product-description">
                                    {{ product.description }}
                                </p>
                                <div class="product-footer">
                                    <div class="product-price">
                                        <span class="current-price">{{ product.price.toLocaleString() }} ₽</span>
                                        <span v-if="product.old_price" class="old-price">
                                            {{ product.old_price.toLocaleString() }} ₽
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </Link>

                        <!-- Блок с корзиной (вне Link) -->
                        <div class="cart-actions">
                            <!-- Селектор количества (показываем только если товара нет в корзине) -->
                            <div v-if="!cartStore.has(product.id)" class="quantity-selector" @click.stop>
                                <button
                                    class="quantity-btn"
                                    @click="decreaseQuantity(product.id)"
                                    :disabled="getQuantity(product.id) <= 1"
                                >
                                    −
                                </button>
                                <input
                                    type="number"
                                    class="quantity-input"
                                    :value="getQuantity(product.id)"
                                    @input="setQuantity(product.id, $event)"
                                    min="1"
                                    @click.stop
                                />
                                <button
                                    class="quantity-btn"
                                    @click="increaseQuantity(product.id)"
                                >
                                    +
                                </button>
                            </div>

                            <!-- Кнопка добавления в корзину -->
                            <button
                                class="add-to-cart-btn"
                                @click="addToCart(product, $event)"
                                :class="{ 'in-cart': cartStore.has(product.id) }"
                            >
                                {{ cartStore.has(product.id) ? '✓ В корзине' : '🛒 В корзину' }}
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="empty-state">
                    <div class="empty-icon">🤍</div>
                    <p class="empty-text">Добавьте товары в избранное в каталоге</p>
                    <Link href="/catalog" class="btn-catalog">Перейти в каталог</Link>
                </div>
            </section>
        </div>
    </DefaultLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DefaultLayout from '@/pages/main/DefaultLayout.vue';
import { useFavoritesStore } from '@/stores/favorites';
import { useCartStore } from '@/stores/cart'; // ✅ Добавить импорт

interface Product {
    id: number;
    title: string;
    description: string | null;
    price: number;
    old_price: number | null;
    image?: string | null;
    images?: { url: string; thumbnail_url?: string; is_main: boolean }[];
}

const props = withDefaults(defineProps<{
    products?: Product[];
    favoriteProductIds?: number[];
}>(), {
    products: () => [],
    favoriteProductIds: () => [],
});

const favoritesStore = useFavoritesStore();
const cartStore = useCartStore(); // ✅ Инициализация store корзины
const products = ref<Product[]>(props.products);
favoritesStore.items = [...new Set([...favoritesStore.items, ...props.favoriteProductIds])];

// ✅ Хранилище количества для каждого товара
const quantities = ref<Map<number, number>>(new Map());
const addedToCart = ref(false);

// ✅ Функции управления количеством
const getQuantity = (productId: number) => {
    return quantities.value.get(productId) || 1;
};

const increaseQuantity = (productId: number) => {
    const current = getQuantity(productId);
    quantities.value.set(productId, current + 1);
};

const decreaseQuantity = (productId: number) => {
    const current = getQuantity(productId);
    if (current > 1) {
        quantities.value.set(productId, current - 1);
    }
};

const setQuantity = (productId: number, event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = parseInt(target.value) || 1;
    if (value >= 1) {
        quantities.value.set(productId, value);
    }
};

// Вычисляемое свойство для фильтрации избранных товаров
const favoriteProducts = computed(() => {
    return products.value.filter(product =>
        favoritesStore.items.includes(product.id)
    );
});

const loadFavoriteProducts = async (): Promise<void> => {
    const ids = favoritesStore.items;
    const loadedProducts: Product[] = [];

    try {
        for (let offset = 0; offset < ids.length; offset += 100) {
            const items = ids.slice(offset, offset + 100).map(id => `${id}:`).join(',');
            const response = await fetch(`/api/cart/quote?items=${encodeURIComponent(items)}`);

            if (!response.ok) {
                return;
            }

            const result = await response.json();
            loadedProducts.push(...result.products.map((product: Product) => ({
                ...product,
                images: product.image ? [{ url: product.image, thumbnail_url: product.image, is_main: true }] : [],
            })));
        }
    } catch {
        return;
    }

    products.value = loadedProducts;
};

const removeFavorite = (productId: number): void => {
    favoritesStore.toggle(productId);
};

// ✅ Обновленная функция добавления в корзину
const addToCart = (product: Product, event: Event): void => {
    event.stopPropagation();
    const quantity = getQuantity(product.id);

    // Добавляем товар нужное количество раз
    for (let i = 0; i < quantity; i++) {
        cartStore.add(product);
    }

    // Сбрасываем количество после добавления
    quantities.value.set(product.id, 1);

    addedToCart.value = true;
    setTimeout(() => addedToCart.value = false, 2000);
};

onMounted(async () => {
    favoritesStore.load();
    cartStore.load(); // ✅ Загружаем корзину
    await loadFavoriteProducts();
});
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
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.favorite-page {
    flex: 1;
    padding: 150px 80px 100px;
    background: #faf9f6;
    max-width: 1400px;
    margin: 0 auto;
    width: 100%;
}

.breadcrumbs { margin-bottom: 30px; font-size: 14px; color: #888; display: flex; align-items: center; }
.breadcrumbs .link { color: #555; text-decoration: none; transition: color 0.2s; }
.breadcrumbs .link:hover { color: #96713b; }
.breadcrumbs .sep { margin: 0 10px; color: #ccc; }
.breadcrumbs .current { font-weight: 600; color: #111111; }

.favorite-header {
    text-align: center;
    margin-bottom: 60px;
}

.favorite-header h1 {
    font-size: 42px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 15px;
}

.description {
    font-size: 18px;
    color: #666;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 30px;
}

.product-card {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.4s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    border: 1px solid #f0f0f0;
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
    border-color: #e0e0e0;
}

/* ✅ Кликабельная область */
.product-card-link {
    display: flex;
    flex-direction: column;
    text-decoration: none;
    color: inherit;
    flex: 1;
    cursor: pointer;
}

.product-image {
    width: 100%;
    aspect-ratio: 4 / 5;
    background: #fafafa;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.product-card:hover .product-image img {
    transform: scale(1.05);
}

.favorite-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(255, 255, 255, 0.95);
    border: none;
    border-radius: 50%;
    width: 44px;
    height: 44px;
    font-size: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 10;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.favorite-btn:hover {
    transform: scale(1.1);
    background: rgba(255, 255, 255, 1);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.favorite-btn.active {
    animation: heartbeat 0.4s ease;
}

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    25% { transform: scale(1.2); }
    50% { transform: scale(1.1); }
    75% { transform: scale(1.15); }
}

.product-info {
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    flex: 1;
}

.product-name {
    font-size: 18px;
    font-weight: 600;
    color: #000000;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    min-height: 50px;
}

.product-description {
    font-size: 14px;
    color: #666666;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

.product-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: auto;
    padding-top: 16px;
    border-top: 1px solid #f0f0f0;
}

.product-price {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.current-price {
    font-size: 22px;
    font-weight: 700;
    color: #000000;
}

.old-price {
    font-size: 14px;
    color: #999999;
    text-decoration: line-through;
}

/* ✅ НОВЫЕ СТИЛИ: Блок корзины */
.cart-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 0 20px 20px 20px;
}

.quantity-selector {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    background: #ffffff;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.quantity-selector:hover {
    border-color: #000000;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.quantity-btn {
    width: 40px;
    height: 44px;
    border: none;
    background: #ffffff;
    color: #000000;
    font-size: 20px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.quantity-btn:first-child {
    border-right: 1px solid #e0e0e0;
}

.quantity-btn:last-child {
    border-left: 1px solid #e0e0e0;
}

.quantity-btn:hover:not(:disabled) {
    background: #f3f0e9;
    color: #000000;
}

.quantity-btn:active:not(:disabled) {
    background: #000000;
    color: #ffffff;
}

.quantity-btn:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}

.quantity-input {
    width: 60px;
    height: 44px;
    border: none;
    background: transparent;
    text-align: center;
    font-size: 16px;
    font-weight: 700;
    color: #000000;
    outline: none;
    padding: 0 8px;
}

.quantity-input::-webkit-inner-spin-button,
.quantity-input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.quantity-input[type="number"] {
    -moz-appearance: textfield;
}

.add-to-cart-btn {
    width: 100%;
    padding: 14px 20px;
    background: #000000;
    color: #ffffff;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.add-to-cart-btn:hover {
    background: #333333;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
}

.add-to-cart-btn:active {
    transform: translateY(0);
}

.add-to-cart-btn.in-cart {
    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
    pointer-events: none;
}

/* Empty State */
.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 100px 20px;
    text-align: center;
}

.empty-icon {
    font-size: 120px;
    margin-bottom: 30px;
    opacity: 0.3;
}

.empty-text {
    font-size: 18px;
    color: #999;
    margin-bottom: 30px;
}

.btn-catalog {
    padding: 14px 32px;
    background: #000000;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-block;
}

.btn-catalog:hover {
    background: #333333;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

/* Responsive */
@media (max-width: 1024px) {
    .favorite-page {
        padding: 150px 40px 80px;
    }

    .favorite-header h1 {
        font-size: 36px;
    }

    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 25px;
    }
}

@media (max-width: 768px) {
    .favorite-page {
        padding: 120px 25px 60px;
    }

    .favorite-header {
        margin-bottom: 40px;
    }

    .favorite-header h1 {
        font-size: 24px;
    }

    .description {
        font-size: 16px;
    }

    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 20px;
    }

    .product-footer {
        flex-direction: column;
        align-items: stretch;
    }

    .cart-actions {
        padding: 0 15px 15px 15px;
        gap: 10px;
    }

    .quantity-selector {
        border-width: 2px;
    }

    .quantity-btn {
        width: 36px;
        height: 40px;
        font-size: 18px;
    }

    .quantity-btn:first-child,
    .quantity-btn:last-child {
        border-width: 1px;
    }

    .quantity-input {
        width: 50px;
        height: 40px;
        font-size: 15px;
    }

    .add-to-cart-btn {
        padding: 12px 16px;
        font-size: 14px;
        letter-spacing: 0.3px;
    }

    .empty-icon {
        font-size: 100px;
    }

    .empty-state {
        padding: 80px 20px;
    }
}

@media (max-width: 480px) {
    .favorite-page {
        padding: 120px 15px 50px;
    }

    .favorite-header h1 {
        font-size: 22px;
        letter-spacing: 1px;
    }

    .description {
        font-size: 14px;
    }

    .product-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .product-info {
        padding: 15px;
    }

    .product-name {
        font-size: 16px;
        min-height: 44px;
    }

    .product-description {
        font-size: 13px;
    }

    .current-price {
        font-size: 20px;
    }

    .cart-actions {
        padding: 0 15px 15px 15px;
    }

    .empty-icon {
        font-size: 80px;
    }

    .empty-state {
        padding: 60px 15px;
    }

    .btn-catalog {
        padding: 12px 28px;
        font-size: 14px;
    }
}

.favorite-page {
    padding: 132px 48px 84px;
}

.breadcrumbs {
    margin-bottom: 24px;
}

.favorite-header {
    max-width: 1400px;
    margin: 0 auto 34px;
    text-align: left;
}

.favorite-header h1 {
    margin-bottom: 8px;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: clamp(32px, 4vw, 46px);
    font-weight: 500;
    letter-spacing: -0.035em;
}

.description {
    font-size: 15px;
    color: #777064;
}

.product-grid {
    gap: 20px;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr));
}

.product-card {
    border-color: #e9e3da;
    border-radius: 14px;
    box-shadow: 0 5px 18px rgba(37, 29, 19, 0.045);
    transition: transform 0.24s ease, box-shadow 0.24s ease, border-color 0.24s ease;
}

.product-card:hover {
    transform: translateY(-4px);
    border-color: #d7c8ac;
    box-shadow: 0 12px 26px rgba(37, 29, 19, 0.1);
}

.product-image {
    background: #f0ede7;
}

.favorite-btn {
    top: 12px;
    right: 12px;
    width: 40px;
    height: 40px;
    color: #8f6c3a;
}

.product-info {
    gap: 9px;
    padding: 16px 16px 12px;
}

.product-name {
    font-size: 15px;
    min-height: 42px;
}

.product-description {
    font-size: 12px;
}

.product-footer {
    padding-top: 12px;
    border-color: #eee9e1;
}

.current-price {
    color: #211d19;
    font-size: 19px;
}

.cart-actions {
    gap: 9px;
    padding: 0 16px 16px;
}

.quantity-selector {
    border: 1px solid #ded8ce;
    border-radius: 9px;
}

.quantity-btn {
    height: 38px;
    background: #fbfaf7;
    color: #514a40;
}

.quantity-btn:hover:not(:disabled) {
    background: #f1ece2;
    color: #735a2f;
}

.quantity-input {
    height: 38px;
    color: #211d19;
}

.add-to-cart-btn,
.btn-catalog {
    min-height: 44px;
    padding: 12px 16px;
    border-radius: 9px;
    background: #b89a62;
    color: #201b14;
    font-size: 12px;
    letter-spacing: 0.06em;
}

.add-to-cart-btn:hover,
.btn-catalog:hover {
    background: #c9ad79;
    color: #201b14;
    box-shadow: 0 8px 18px rgba(115, 90, 47, 0.18);
    transform: translateY(-1px);
}

.add-to-cart-btn.in-cart {
    background: #e8efe7;
    color: #426047;
}

.empty-state {
    padding: 72px 24px;
    border: 1px solid #e9e3da;
    border-radius: 16px;
    background: #fffdfa;
}

.empty-icon {
    margin-bottom: 14px;
    color: #b89a62;
    font-size: 64px;
    opacity: 0.8;
}

.empty-text {
    margin-bottom: 22px;
    color: #655e54;
    font-size: 16px;
}

@media (max-width: 1024px) {
    .favorite-page {
        padding: 128px 32px 72px;
    }
}

@media (max-width: 768px) {
    .favorite-page {
        padding: 118px 20px 56px;
    }

    .favorite-header {
        margin-bottom: 24px;
    }
}

@media (max-width: 480px) {
    .favorite-page {
        padding: 116px 14px 124px;
    }

    .product-grid {
        gap: 14px;
    }
}
</style>
