<script setup lang="ts">
import { ref, watch, onMounted, computed } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import DefaultLayout from "@/pages/main/DefaultLayout.vue";
import { debounce } from 'lodash';
import { useFavoritesStore } from '@/stores/favorites';
import { useCartStore } from "@/stores/cart";

interface BackendCategory {
    id: number;
    name: string;
    children_recursive?: BackendCategory[];
}

interface Category {
    id: number;
    name: string;
    children?: Category[];
}

interface CategoryTile {
    id: number;
    name: string;
    products_count: number;
    image?: string | null;
}

interface Product {
    id: number;
    title: string;
    description: string | null;
    price: number;
    old_price: number | null;
    stock?: number | null;
    variants_count?: number;
    colors?: string[];
    images: { url: string; thumbnail_url?: string; is_main: boolean }[];
}

const props = withDefaults(defineProps<{
    products?: {
        data: Product[];
        current_page: number;
        last_page: number;
    };
    categories?: BackendCategory[];
    categoryTiles?: CategoryTile[] | null;
    isLanding?: boolean;
    outerwearCount?: number;
    saleCount?: number;
    filters?: {
        search?: string;
        category_id?: string;
        sale?: string;
        group?: string;
        all?: string;
        length?: string;
        filler?: string;
    };
    showFillerFilter?: boolean;
}>(), {
    products: () => ({
        data: [],
        current_page: 1,
        last_page: 1
    }),
    categories: () => [],
    categoryTiles: null,
    isLanding: false,
    outerwearCount: 0,
    saleCount: 0,
    filters: () => ({}),
    showFillerFilter: false
});

// Нормализация children_recursive → children
const normalizeCategory = (cat: BackendCategory): Category => ({
    id: cat.id,
    name: cat.name,
    children: cat.children_recursive?.length
        ? cat.children_recursive.map(normalizeCategory)
        : undefined
});

const categories = ref<Category[]>((props.categories || []).map(normalizeCategory));

const selectedCategory = ref<number | null>(
    props.filters?.category_id ? Number(props.filters.category_id) : null
);

const searchQuery = ref(props.filters?.search ?? '');

// Пункты группы «Верхняя одежда» на главной странице каталога:
// берём плитки категорий, а если бэкенд их не передал — корневые категории
const outerwearItems = computed(() =>
    props.categoryTiles?.length
        ? props.categoryTiles.map(t => ({ id: t.id, name: t.name }))
        : categories.value.map(c => ({ id: c.id, name: c.name }))
);

// Пункты группы «Распродажа» — те же категории, но с фильтром sale=1
const saleItems = computed(() =>
    (props.categoryTiles?.length
        ? props.categoryTiles.map(t => ({ name: t.name, href: `/catalog?sale=1&category_id=${t.id}` }))
        : []
    )
);

const expandedCategories = ref<Set<number>>(new Set());

const favoritesStore = useFavoritesStore();
const cartStore = useCartStore();

const isFavorite = (productId: number) => favoritesStore.items.includes(productId);

onMounted(() => {
    favoritesStore.load();
    cartStore.load();
});

const catalogQuery = (overrides: Record<string, string | number | null | undefined> = {}): string => {
    const params = new URLSearchParams();
    const values: Record<string, string | number | null | undefined> = {
        search: searchQuery.value || undefined,
        category_id: selectedCategory.value || undefined,
        sale: props.filters?.sale ? 1 : undefined,
        group: props.filters?.group || undefined,
        length: props.filters?.length || undefined,
        filler: props.filters?.filler || undefined,
        ...overrides,
    };

    for (const [key, value] of Object.entries(values)) {
        if (value !== null && value !== undefined && value !== '') {
            params.set(key, String(value));
        }
    }

    const qs = params.toString();
    return '/catalog' + (qs ? '?' + qs : '');
};

const filterHref = (key: 'length' | 'filler', value: string): string => {
    const isActive = props.filters?.[key] === value;
    return catalogQuery({ [key]: isActive ? null : value });
};

const updateCatalog = () => {
    router.get(
        '/catalog',
        {
            search: searchQuery.value || undefined,
            category_id: selectedCategory.value || undefined,
            sale: props.filters?.sale ? 1 : undefined,
            group: props.filters?.group || undefined,
            length: props.filters?.length || undefined,
            filler: props.filters?.filler || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

// Debounced версия для поиска
const debouncedUpdate = debounce(updateCatalog, 300);

watch(searchQuery, () => {
    debouncedUpdate();
});

const loadPage = (page: number) => {
    router.get('/catalog', {
        ...(props.filters || {}),
        page,
    }, { preserveScroll: true });
};

const findCategoryName = (id: number, cats: Category[]): string | null => {
    for (const cat of cats) {
        if (cat.id === id) return cat.name;
        if (cat.children) {
            const found = findCategoryName(id, cat.children);
            if (found) return found;
        }
    }
    return null;
};

const currentCategoryName = () => {
    if (props.filters?.sale) return 'Распродажа';
    if (props.filters?.group === 'outerwear') return 'Верхняя одежда';
    if (selectedCategory.value === null) return 'Все товары';

    return findCategoryName(selectedCategory.value, categories.value) || 'Каталог';
};

const saleHref = computed(() => {
    const params = new URLSearchParams();

    if (props.filters?.sale) {
        // Уже в режиме распродажи — повторный клик выключает фильтр
        if (selectedCategory.value !== null) params.set('category_id', String(selectedCategory.value));
        if (searchQuery.value) params.set('search', searchQuery.value);
        if (props.filters?.group) params.set('group', props.filters.group);
    } else {
        params.set('sale', '1');
        if (selectedCategory.value !== null) params.set('category_id', String(selectedCategory.value));
        if (searchQuery.value) params.set('search', searchQuery.value);
        if (props.filters?.group) params.set('group', props.filters.group);
    }

    const qs = params.toString();
    return '/catalog' + (qs ? '?' + qs : '');
});

interface Crumb {
    title: string;
    href?: string;
}

const breadcrumbs = computed<Crumb[]>(() => {
    const items: Crumb[] = [{ title: 'Главная', href: '/' }];

    if (props.isLanding) {
        items.push({ title: 'Каталог' });
        return items;
    }

    items.push({ title: 'Каталог', href: '/catalog' });

    if (props.filters?.sale) {
        items.push({
            title: 'Распродажа',
            href: selectedCategory.value !== null ? '/catalog?sale=1' : undefined,
        });
    } else if (props.filters?.group === 'outerwear') {
        items.push({ title: 'Верхняя одежда' });
    }

    if (selectedCategory.value !== null) {
        const leafTitle = props.filters?.sale
            ? (findCategoryName(selectedCategory.value, categories.value) || currentCategoryName())
            : currentCategoryName();
        items.push({ title: leafTitle });
    } else if (props.filters?.search) {
        items.push({ title: 'Результаты поиска' });
    }

    return items;
});

const selectCategory = (id: number | null) => {
    selectedCategory.value = id;
    updateCatalog();
};

const toggleCategory = (id: number) => {
    if (expandedCategories.value.has(id)) {
        expandedCategories.value.delete(id);
    } else {
        expandedCategories.value.add(id);
    }
};

const handleCategoryClick = (id: number) => {
    const cat = categories.value.find(c => c.id === id);

    selectCategory(id);

    if (cat?.children && cat.children.length > 0) {
        toggleCategory(id);
    }
};

const toggleFavorite = (productId: number) => {
    favoritesStore.toggle(productId);
};

const quantities = ref<Map<number, number>>(new Map());

const getQuantity = (productId: number) => quantities.value.get(productId) || 1;

const stockLimit = (product: Product) =>
    product.stock === null || product.stock === undefined ? Infinity : Math.floor(Number(product.stock));

const increaseQuantity = (productId: number) => {
    const product = props.products?.data.find(item => item.id === productId);
    if (!product) return;

    const maxStock = stockLimit(product);
    if (maxStock >= 1) {
        quantities.value.set(productId, Math.min(getQuantity(productId) + 1, maxStock));
    }
};

const decreaseQuantity = (productId: number) => {
    if (getQuantity(productId) > 1) {
        quantities.value.set(productId, getQuantity(productId) - 1);
    }
};

const setQuantity = (productId: number, event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = parseInt(target.value) || 1;
    const product = props.products?.data.find(item => item.id === productId);
    if (!product) return;

    const maxStock = stockLimit(product);
    if (value >= 1 && maxStock >= 1) {
        quantities.value.set(productId, Math.min(value, maxStock));
    }
};

const addToCart = (product: Product, event: Event) => {
    event.stopPropagation();
    const quantity = getQuantity(product.id);

    for (let i = 0; i < quantity; i++) {
        cartStore.add(product);
    }

    quantities.value.set(product.id, 1);
};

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

const colorHex = (name: string): string => COLOR_HEX_MAP[name.trim().toLowerCase()] ?? '#cccccc';

const formatPrice = (price: number | string): string => `${new Intl.NumberFormat('ru-RU').format(Number(price))} ₽`;
</script>

<template>
    <DefaultLayout>
        <Head title="Каталог - ЧЕРНЫЙ БРИЛЛИАНТ" />

        <div class="catalog-page">
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <template v-for="(crumb, index) in breadcrumbs" :key="index">
                    <Link v-if="crumb.href" :href="crumb.href" class="link">{{ crumb.title }}</Link>
                    <span v-else class="current">{{ crumb.title }}</span>
                    <span v-if="index < breadcrumbs.length - 1" class="sep">/</span>
                </template>
            </nav>

            <!-- Landing: groups are always shown, nothing to expand -->
            <div v-if="isLanding" class="menu-groups">
                <nav class="menu-list" aria-label="Верхняя одежда">
                    <h2 class="menu-title">Верхняя одежда</h2>
                    <Link
                        v-for="item in outerwearItems"
                        :key="item.id"
                        :href="`/catalog?category_id=${item.id}`"
                        class="menu-item"
                    >
                        {{ item.name }}
                    </Link>
                    <Link href="/catalog?group=outerwear&all=1" class="menu-item">Смотреть все</Link>
                </nav>

                <nav class="menu-list" aria-label="Распродажа">
                    <h2 class="menu-title">Распродажа</h2>
                    <Link
                        v-for="item in saleItems"
                        :key="item.href"
                        :href="item.href"
                        class="menu-item"
                    >
                        {{ item.name }}
                    </Link>
                    <Link href="/catalog?sale=1" class="menu-item">Смотреть все</Link>
                </nav>
            </div>

            <!-- Outerwear categories list -->
            <nav v-else-if="categoryTiles?.length" class="menu-list" aria-label="Верхняя одежда">
                <h1 class="menu-title">Верхняя одежда</h1>
                <Link
                    v-for="tile in categoryTiles"
                    :key="tile.id"
                    :href="`/catalog?category_id=${tile.id}`"
                    class="menu-item"
                >
                    {{ tile.name }}
                </Link>
                <Link href="/catalog?group=outerwear&all=1" class="menu-item">Смотреть все</Link>
            </nav>

            <div v-else class="catalog-wrapper">
                <!-- Sidebar -->
                <aside class="catalog-sidebar">
                    <h2 class="sidebar-title">Категории</h2>

                    <div class="category-list">
                        <button
                            type="button"
                            class="category-item"
                            :class="{ active: selectedCategory === null }"
                            @click="selectCategory(null)"
                        >
                            <span class="category-name">Все товары</span>
                            <span class="category-arrow" aria-hidden="true">→</span>
                        </button>

                        <Link
                            :href="saleHref"
                            class="category-item sale-item"
                            :class="{ active: props.filters?.sale }"
                        >
                            <span class="category-name">Распродажа</span>
                            <span class="category-arrow" aria-hidden="true">→</span>
                        </Link>

                        <div v-for="cat in categories" :key="cat.id" class="category-group">
                            <button
                                type="button"
                                class="category-item"
                                :class="{
                                    active: selectedCategory === cat.id,
                                    'has-children': cat.children && cat.children.length > 0,
                                    expanded: expandedCategories.has(cat.id)
                                }"
                                @click="handleCategoryClick(cat.id)"
                            >
                                <span class="category-name">{{ cat.name }}</span>
                                <span v-if="cat.children && cat.children.length > 0" class="expand-icon" aria-hidden="true">
                                    {{ expandedCategories.has(cat.id) ? '−' : '+' }}
                                </span>
                            </button>

                            <div
                                v-if="cat.children && cat.children.length > 0 && expandedCategories.has(cat.id)"
                                class="subcategory-list"
                            >
                                <button
                                    v-for="sub in cat.children"
                                    :key="sub.id"
                                    type="button"
                                    class="subcategory-item"
                                    :class="{ active: selectedCategory === sub.id }"
                                    @click.stop="selectCategory(sub.id)"
                                >
                                    <span class="subcategory-name">{{ sub.name }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="filter-block">
                        <h3 class="filter-title">Длина</h3>
                        <Link
                            :href="filterHref('length', 'above_knee')"
                            class="filter-item"
                            :class="{ active: props.filters?.length === 'above_knee' }"
                        >
                            Выше колен
                        </Link>
                        <Link
                            :href="filterHref('length', 'below_knee')"
                            class="filter-item"
                            :class="{ active: props.filters?.length === 'below_knee' }"
                        >
                            Ниже колен
                        </Link>
                    </div>

                    <div v-if="props.showFillerFilter" class="filter-block">
                        <h3 class="filter-title">Наполнитель</h3>
                        <Link
                            :href="filterHref('filler', 'down')"
                            class="filter-item"
                            :class="{ active: props.filters?.filler === 'down' }"
                        >
                            Натуральный пух
                        </Link>
                        <Link
                            :href="filterHref('filler', 'bio_camel')"
                            class="filter-item"
                            :class="{ active: props.filters?.filler === 'bio_camel' }"
                        >
                            Биопух / верблюжья шерсть
                        </Link>
                    </div>
                </aside>

                <!-- Main Content -->
                <main class="catalog-content">
                    <header class="catalog-header">
                        <div class="catalog-header-info">
                            <h1>{{ currentCategoryName() }}</h1>
                            <p class="category-count">{{ props.products?.data.length || 0 }} товаров</p>
                        </div>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Поиск по каталогу..."
                            class="search-input"
                        />
                    </header>

                    <div v-if="props.products && props.products.data.length" class="product-grid">
                        <div v-for="product in props.products.data" :key="product.id" class="product-card">
                            <Link :href="`/catalog/${product.id}`" class="product-card-link">
                                <div class="product-image">
                                    <img
                                        :src="product.images.find(i => i.is_main)?.thumbnail_url || product.images[0]?.thumbnail_url || product.images.find(i => i.is_main)?.url || product.images[0]?.url"
                                        :alt="product.title"
                                    />
                                    <span v-if="!product.images?.length" class="product-no-image">Нет фото</span>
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
                                    <h3 class="product-name">{{ product.title }}</h3>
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
                                :class="{ active: isFavorite(product.id) }"
                                @click="toggleFavorite(product.id)"
                                :title="isFavorite(product.id) ? 'Удалить из избранного' : 'Добавить в избранное'"
                            >
                                {{ isFavorite(product.id) ? '❤️' : '🤍' }}
                            </button>
                            <div class="cart-actions">
                                <Link v-if="product.variants_count" :href="`/catalog/${product.id}`" class="add-to-cart-btn" @click.stop>
                                    Выбрать размер / цвет
                                </Link>
                                <template v-else>
                                    <div v-if="!cartStore.has(product.id)" class="quantity-selector" @click.stop>
                                        <button
                                            type="button"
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
                                            :max="product.stock ?? undefined"
                                            @click.stop
                                        />
                                        <button
                                            type="button"
                                            class="quantity-btn"
                                            @click="increaseQuantity(product.id)"
                                        >
                                            +
                                        </button>
                                    </div>
                                    <button
                                        type="button"
                                        class="add-to-cart-btn"
                                        @click="addToCart(product, $event)"
                                        :class="{ 'in-cart': cartStore.has(product.id) }"
                                        :disabled="product.stock !== null && product.stock !== undefined && Number(product.stock) < 1"
                                    >
                                        {{ Number(product.stock) === 0 ? 'Нет в наличии' : (cartStore.has(product.id) ? '✓ В корзине' : 'В корзину') }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div v-else class="empty-state">
                        <p>Товары не найдены</p>
                    </div>

                    <nav v-if="props.products && props.products.last_page > 1" class="pagination" aria-label="Пагинация">
                        <button
                            v-for="page in props.products.last_page"
                            :key="page"
                            type="button"
                            @click="loadPage(page)"
                            :class="{ active: page === props.products.current_page }"
                            class="page-btn"
                        >
                            {{ page }}
                        </button>
                    </nav>
                </main>
            </div>
        </div>
    </DefaultLayout>
</template>

<style scoped>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.catalog-page {
    padding: 120px 40px 100px;
    background: #f8f8f8;
    min-height: 100vh;
}

.breadcrumbs {
    max-width: 1400px;
    margin: 0 auto 28px;
    font-size: 14px;
    color: #888;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
}

.breadcrumbs .link {
    color: #555;
    text-decoration: none;
    transition: color 0.2s;
}

.breadcrumbs .link:hover {
    color: #8b6b35;
}

.breadcrumbs .sep {
    margin: 0 10px;
    color: #ccc;
}

.breadcrumbs .current {
    font-weight: 600;
    color: #111111;
}

.catalog-wrapper {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 40px;
    max-width: 1400px;
    margin: 0 auto;
}

/* Simple text menu list */
.menu-groups {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 32px;
}

.menu-list {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    max-width: 720px;
    margin: 0 auto 0 0;
    padding: 20px 24px;
}

.menu-title {
    font-size: 14px;
    font-weight: 400;
    letter-spacing: 0.3px;
    color: #9a9a9a;
    margin-bottom: 18px;
    padding-left: 160px;
}

.menu-item {
    display: block;
    padding: 7px 0 7px 160px;
    font-size: 14px;
    font-weight: 500;
    line-height: 1.4;
    letter-spacing: 0.4px;
    text-transform: uppercase;
    text-decoration: none;
    color: #1a1a1a;
    white-space: nowrap;
    transition: color 0.2s;
}

.menu-item:hover {
    color: #8b6b35;
}

.filter-block {
    margin-top: 28px;
    padding-top: 24px;
    border-top: 1px solid #ececec;
}

.filter-title {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #111111;
    margin-bottom: 12px;
}

.filter-item {
    display: block;
    padding: 8px 14px;
    margin: 0 -14px;
    font-size: 14px;
    font-weight: 500;
    color: #444;
    text-decoration: none;
    border-radius: 8px;
    transition: background 0.15s, color 0.15s;
}

.filter-item:hover {
    background: #f5f5f5;
    color: #111111;
}

.filter-item.active {
    background: #111111;
    color: #ffffff;
}

/* Sidebar */
.catalog-sidebar {
    background: #ffffff;
    border: 1px solid #ececec;
    border-radius: 14px;
    padding: 28px 24px;
    height: fit-content;
    position: sticky;
    top: 140px;
}

.sidebar-title {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #8b6b35;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f0f0f0;
}

.category-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.category-group {
    display: flex;
    flex-direction: column;
}

.category-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    width: 100%;
    padding: 12px 14px;
    border: none;
    border-radius: 8px;
    background: transparent;
    cursor: pointer;
    text-align: left;
    text-decoration: none;
    color: inherit;
    transition: background 0.2s;
    font-family: inherit;
}

.category-item:hover {
    background: #f5f5f5;
}

.category-item.active {
    background: #111111;
    color: #ffffff;
}

.category-item.active .expand-icon {
    color: #ffffff;
}

.category-name {
    font-size: 15px;
    font-weight: 600;
    line-height: 1.4;
}

.expand-icon {
    font-size: 16px;
    font-weight: 400;
    color: #999;
    flex-shrink: 0;
}

.category-arrow {
    font-size: 14px;
    color: #bbb;
    flex-shrink: 0;
}

.category-item.active .category-arrow {
    color: #ffffff;
}

.subcategory-list {
    margin-left: 16px;
    margin-top: 4px;
    margin-bottom: 8px;
    padding-left: 14px;
    border-left: 1px solid #ececec;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.subcategory-item {
    display: block;
    width: 100%;
    padding: 9px 12px;
    border: none;
    border-radius: 6px;
    background: transparent;
    cursor: pointer;
    text-align: left;
    font-family: inherit;
    font-size: 14px;
    color: #555;
    transition: background 0.2s, color 0.2s;
}

.subcategory-item:hover {
    background: #f5f5f5;
    color: #111;
}

.subcategory-item.active {
    background: #f0ece2;
    color: #8b6b35;
    font-weight: 600;
}

/* Main Content */
.catalog-content {
    min-width: 0;
}

.catalog-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 24px;
    margin-bottom: 32px;
    flex-wrap: wrap;
}

.catalog-header h1 {
    font-size: 34px;
    font-weight: 700;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}

.category-count {
    font-size: 14px;
    color: #888;
}

.search-input {
    flex: 0 1 340px;
    min-width: 220px;
    padding: 13px 18px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    background: #ffffff;
    font-size: 14px;
    font-family: inherit;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.search-input:focus {
    border-color: #8b6b35;
    box-shadow: 0 0 0 3px rgba(139, 107, 53, 0.12);
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 24px;
}

.product-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #ececec;
    border-radius: 14px;
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.1);
}

.product-card-link {
    display: flex;
    flex-direction: column;
    flex: 1;
    text-decoration: none;
    color: inherit;
}

.product-image {
    width: 100%;
    aspect-ratio: 4 / 5;
    background: #f6f6f6;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 0.4s ease;
}

.product-card:hover .product-image img {
    transform: scale(1.04);
}

.product-no-image {
    color: #bbbbbb;
    font-size: 14px;
    letter-spacing: 1px;
}

.favorite-btn {
    position: absolute;
    top: 14px;
    right: 14px;
    background: rgba(255, 255, 255, 0.92);
    border: none;
    border-radius: 50%;
    width: 42px;
    height: 42px;
    font-size: 19px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s;
    z-index: 10;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.favorite-btn:hover {
    transform: scale(1.1);
}

.favorite-btn.active {
    animation: heartbeat 0.3s ease;
}

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.2); }
}

.product-info {
    padding: 18px 20px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    flex: 1;
}

.product-colors {
    display: flex;
    gap: 6px;
}

.color-dot {
    width: 13px;
    height: 13px;
    border-radius: 50%;
    border: 1px solid rgba(0, 0, 0, 0.12);
    display: inline-block;
}

.product-name {
    font-size: 15px;
    font-weight: 600;
    color: #111111;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 42px;
}

.product-price-row {
    display: flex;
    align-items: baseline;
    gap: 10px;
}

.product-price {
    font-size: 17px;
    font-weight: 700;
    color: #111111;
}

.product-old-price {
    font-size: 13px;
    color: #999999;
    text-decoration: line-through;
}

.product-stock {
    font-size: 12px;
    color: #8b6b35;
    font-weight: 600;
    letter-spacing: 0.3px;
}

.cart-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 0 16px 16px;
}

.quantity-selector {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    background: #f6f6f6;
    border-radius: 10px;
    padding: 4px;
}

.quantity-btn {
    width: 34px;
    height: 34px;
    border: none;
    background: #ffffff;
    color: #111111;
    font-size: 17px;
    font-weight: 700;
    cursor: pointer;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}

.quantity-btn:hover:not(:disabled) {
    background: #111111;
    color: #ffffff;
}

.quantity-btn:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}

.quantity-input {
    width: 46px;
    height: 34px;
    border: none;
    background: transparent;
    text-align: center;
    font-size: 15px;
    font-weight: 700;
    color: #111111;
    outline: none;
    padding: 0;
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
    padding: 12px 16px;
    background: #111111;
    color: #ffffff;
    border: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    cursor: pointer;
    transition: background 0.25s, transform 0.2s;
    text-align: center;
    text-decoration: none;
    display: block;
}

.add-to-cart-btn:hover:not(:disabled) {
    background: #8b6b35;
}

.add-to-cart-btn:disabled {
    background: #cccccc;
    cursor: not-allowed;
}

.add-to-cart-btn.in-cart {
    background: #3f7d4e;
}

.empty-state {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 100px 20px;
    text-align: center;
    color: #999;
    font-size: 16px;
}

/* Pagination */
.pagination {
    display: flex;
    gap: 8px;
    justify-content: center;
    margin-top: 48px;
    flex-wrap: wrap;
}

.page-btn {
    min-width: 44px;
    height: 44px;
    padding: 0 14px;
    background: #ffffff;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    color: #111111;
    cursor: pointer;
    transition: all 0.2s;
}

.page-btn:hover {
    border-color: #111111;
}

.page-btn.active {
    background: #111111;
    border-color: #111111;
    color: #ffffff;
}

/* Responsive */
@media (max-width: 1100px) {
    .catalog-wrapper {
        grid-template-columns: 260px 1fr;
        gap: 30px;
    }

    .catalog-page {
        padding: 120px 30px 80px;
    }
}

@media (max-width: 860px) {
    .catalog-wrapper {
        grid-template-columns: 1fr;
    }

    .catalog-sidebar {
        position: static;
    }

    .catalog-header h1 {
        font-size: 28px;
    }
}

@media (max-width: 560px) {
    .catalog-page {
        padding: 110px 16px 60px;
    }

    .catalog-header {
        flex-direction: column;
        align-items: stretch;
    }

    .search-input {
        flex: 1 1 auto;
        width: 100%;
    }

    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 14px;
    }

    .product-info {
        padding: 14px 14px 16px;
        gap: 8px;
    }

    .product-name {
        font-size: 14px;
        min-height: 0;
    }

    .product-price {
        font-size: 15px;
    }

    .cart-actions {
        padding: 0 12px 12px;
    }

    .menu-list {
        padding: 20px 4px;
    }
}
</style>
