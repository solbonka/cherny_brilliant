<script setup lang="ts">
import { ref, watch, onMounted, onBeforeUnmount, computed, type CSSProperties } from 'vue';
import { Head, router, Link, InfiniteScroll } from '@inertiajs/vue3';
import DefaultLayout from "@/pages/main/DefaultLayout.vue";
import { debounce } from 'lodash';
import { useFavoritesStore } from '@/stores/favorites';
import { useCartStore } from "@/stores/cart";

interface BackendCategory {
    id: number;
    name: string;
    products_count?: number;
    children_recursive?: BackendCategory[];
}

interface Category {
    id: number;
    name: string;
    products_count: number;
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
    };
    categories?: BackendCategory[];
    categoryTiles?: CategoryTile[] | null;
    isLanding?: boolean;
    outerwearCount?: number;
    saleCount?: number;
    quickFilterCounts?: { in_stock: number; sale: number; new: number };
    filters?: {
        search?: string;
        category_id?: string;
        sale?: string;
        group?: string;
        all?: string;
        length?: string;
        filler?: string;
        sort?: string;
        in_stock?: string;
        new?: string;
        price_min?: string;
        price_max?: string;
        size?: string;
        color?: string;
    };
    showFillerFilter?: boolean;
    resultCount?: number;
    priceRange?: { min: number; max: number };
    filterOptions?: { sizes: string[]; colors: string[] };
}>(), {
    products: () => ({
        data: [],
    }),
    categories: () => [],
    categoryTiles: null,
    isLanding: false,
    outerwearCount: 0,
    saleCount: 0,
    quickFilterCounts: () => ({ in_stock: 0, sale: 0, new: 0 }),
    filters: () => ({}),
    showFillerFilter: false,
    resultCount: 0,
    priceRange: () => ({ min: 0, max: 0 }),
    filterOptions: () => ({ sizes: [], colors: [] }),
});

// Нормализация children_recursive → children
const normalizeCategory = (cat: BackendCategory): Category => ({
    id: cat.id,
    name: cat.name,
    products_count: cat.products_count ?? 0,
    children: cat.children_recursive?.length
        ? cat.children_recursive.map(normalizeCategory)
        : undefined
});

const categories = ref<Category[]>((props.categories || []).map(normalizeCategory));

const selectedCategory = ref<number | null>(
    props.filters?.category_id ? Number(props.filters.category_id) : null
);

const searchQuery = ref(props.filters?.search ?? '');
const sortBy = ref(props.filters?.sort ?? 'newest');
const sizeFilter = ref(props.filters?.size ?? '');
const colorFilter = ref(props.filters?.color ?? '');
const priceMin = ref(Number(props.filters?.price_min ?? props.priceRange.min));
const priceMax = ref(Number(props.filters?.price_max ?? props.priceRange.max));
const isMobileFiltersOpen = ref(false);

const priceRangeStyle = computed(() => {
    const span = props.priceRange.max - props.priceRange.min;
    const start = span > 0 ? ((priceMin.value - props.priceRange.min) / span) * 100 : 0;
    const end = span > 0 ? ((priceMax.value - props.priceRange.min) / span) * 100 : 100;

    return {
        '--price-range-start': `${start}%`,
        '--price-range-end': `${100 - end}%`,
    } as CSSProperties;
});

const activeFilterCount = computed(() => activeFilterChips.value.length);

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
const quickViewProduct = ref<Product | null>(null);
const quickViewImageFailed = ref(false);
const isBackToTopVisible = ref(false);

const openQuickView = (product: Product): void => {
    quickViewImageFailed.value = false;
    quickViewProduct.value = product;
};

const rememberCatalogUrl = (): void => {
    sessionStorage.setItem('catalog-return-url', window.location.pathname + window.location.search);
};

const updateBackToTopVisibility = (): void => {
    isBackToTopVisible.value = window.scrollY > 560;
};

onMounted(() => {
    favoritesStore.load();
    cartStore.load();
    window.addEventListener('scroll', updateBackToTopVisibility, { passive: true });
    updateBackToTopVisibility();
});

onBeforeUnmount(() => window.removeEventListener('scroll', updateBackToTopVisibility));

const scrollToTop = (): void => window.scrollTo({ top: 0, behavior: 'smooth' });

const catalogQuery = (overrides: Record<string, string | number | null | undefined> = {}): string => {
    const params = new URLSearchParams();
    const values: Record<string, string | number | null | undefined> = {
        search: searchQuery.value || undefined,
        category_id: selectedCategory.value || undefined,
        sale: props.filters?.sale ? 1 : undefined,
        group: props.filters?.group || undefined,
        all: props.filters?.all ? 1 : undefined,
        length: props.filters?.length || undefined,
        filler: props.filters?.filler || undefined,
        in_stock: props.filters?.in_stock ? 1 : undefined,
        new: props.filters?.new ? 1 : undefined,
        price_min: priceMin.value > props.priceRange.min ? priceMin.value : undefined,
        price_max: priceMax.value < props.priceRange.max ? priceMax.value : undefined,
        size: sizeFilter.value || undefined,
        color: colorFilter.value || undefined,
        sort: sortBy.value !== 'newest' ? sortBy.value : undefined,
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

const origin = window.location.origin;
const catalogDescription = 'Каталог верхней одежды магазина «ЧЕРНЫЙ БРИЛЛИАНТ»: куртки, пальто, плащи, шубы, дублёнки и пуховики. Фильтры по размеру, цвету и цене, новинки и распродажа.';
const canonicalUrl = computed(() => {
    const base = origin + '/catalog';
    return selectedCategory.value ? `${base}?category_id=${selectedCategory.value}` : base;
});

const catalogProps = [
    'products',
    'categories',
    'categoryTiles',
    'isLanding',
    'outerwearCount',
    'saleCount',
    'quickFilterCounts',
    'filters',
    'showFillerFilter',
    'resultCount',
    'priceRange',
    'filterOptions',
];

const navigateCatalog = (href: string): void => {
    isMobileFiltersOpen.value = false;
    router.cancelAll();
    router.visit(href, { only: catalogProps, reset: ['products'] });
};

const updateCatalog = () => {
    router.cancelAll();
    router.get(
        '/catalog',
        {
            search: searchQuery.value || undefined,
            category_id: selectedCategory.value || undefined,
            all: selectedCategory.value === null && !props.filters?.sale ? 1 : undefined,
            sale: props.filters?.sale ? 1 : undefined,
            group: props.filters?.group || undefined,
            length: props.filters?.length || undefined,
            filler: props.filters?.filler || undefined,
            in_stock: props.filters?.in_stock ? 1 : undefined,
            new: props.filters?.new ? 1 : undefined,
            price_min: priceMin.value > props.priceRange.min ? priceMin.value : undefined,
            price_max: priceMax.value < props.priceRange.max ? priceMax.value : undefined,
            size: sizeFilter.value || undefined,
            color: colorFilter.value || undefined,
            sort: sortBy.value !== 'newest' ? sortBy.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: catalogProps,
            reset: ['products'],
        }
    );
};

// Debounced версия для поиска
const debouncedUpdate = debounce(updateCatalog, 300);

watch(searchQuery, () => {
    debouncedUpdate();
});

watch(() => props.filters, () => {
    sizeFilter.value = props.filters?.size ?? '';
    colorFilter.value = props.filters?.color ?? '';
    priceMin.value = Number(props.filters?.price_min ?? props.priceRange.min);
    priceMax.value = Number(props.filters?.price_max ?? props.priceRange.max);
}, { deep: true });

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

type ActiveFilterKey = 'search' | 'category_id' | 'group' | 'sale' | 'length' | 'filler' | 'in_stock' | 'new' | 'price_min' | 'price_max' | 'size' | 'color' | 'sort';

const activeFilterChips = computed(() => {
    const chips: { key: ActiveFilterKey; label: string }[] = [];

    if (searchQuery.value.trim()) chips.push({ key: 'search', label: `Поиск: ${searchQuery.value.trim()}` });
    if (selectedCategory.value !== null) {
        const categoryLabel = findCategoryName(selectedCategory.value, categories.value) || currentCategoryName();
        chips.push({ key: 'category_id', label: categoryLabel });
    }
    if (props.filters?.group === 'outerwear') chips.push({ key: 'group', label: 'Верхняя одежда' });
    if (props.filters?.sale) chips.push({ key: 'sale', label: 'Распродажа' });
    if (props.filters?.length === 'above_knee') chips.push({ key: 'length', label: 'Выше колен' });
    if (props.filters?.length === 'below_knee') chips.push({ key: 'length', label: 'Ниже колен' });
    if (props.filters?.filler === 'down') chips.push({ key: 'filler', label: 'Натуральный пух' });
    if (props.filters?.filler === 'bio_camel') chips.push({ key: 'filler', label: 'Биопух / верблюжья шерсть' });
    if (props.filters?.in_stock) chips.push({ key: 'in_stock', label: 'В наличии' });
    if (props.filters?.new) chips.push({ key: 'new', label: 'Новинки за 30 дней' });
    if (priceMin.value > props.priceRange.min) chips.push({ key: 'price_min', label: `От ${formatPrice(priceMin.value)}` });
    if (priceMax.value < props.priceRange.max) chips.push({ key: 'price_max', label: `До ${formatPrice(priceMax.value)}` });
    if (sizeFilter.value) chips.push({ key: 'size', label: `Размер: ${sizeFilter.value}` });
    if (colorFilter.value) chips.push({ key: 'color', label: `Цвет: ${colorFilter.value}` });

    const sortLabels: Record<string, string> = {
        price_asc: 'Сначала дешевле',
        price_desc: 'Сначала дороже',
        discount: 'По размеру скидки',
        name: 'По названию',
    };
    if (sortBy.value !== 'newest' && sortLabels[sortBy.value]) {
        chips.push({ key: 'sort', label: sortLabels[sortBy.value] });
    }

    return chips;
});

const toggleQuickFilter = (key: 'in_stock' | 'sale' | 'new'): void => {
    const isActive = Boolean(props.filters?.[key]);
    navigateCatalog(catalogQuery({ [key]: isActive ? null : 1 }));
};

const applyVariantFilter = (): void => {
    navigateCatalog(catalogQuery());
};

const applyPriceRange = (): void => {
    if (priceMin.value > priceMax.value) {
        [priceMin.value, priceMax.value] = [priceMax.value, priceMin.value];
    }

    priceMin.value = Math.max(props.priceRange.min, Math.min(priceMin.value, props.priceRange.max));
    priceMax.value = Math.max(priceMin.value, Math.min(priceMax.value, props.priceRange.max));
    navigateCatalog(catalogQuery());
};

const removeActiveFilter = (key: ActiveFilterKey): void => {
    const overrides: Record<string, string | number | null> = { [key]: null };

    if (key === 'category_id') selectedCategory.value = null;
    if (key === 'group') overrides.all = null;
    if (key === 'search') {
        searchQuery.value = '';
        debouncedUpdate.cancel();
    }
    if (key === 'sort') sortBy.value = 'newest';
    if (key === 'size') sizeFilter.value = '';
    if (key === 'color') colorFilter.value = '';
    if (key === 'price_min') priceMin.value = props.priceRange.min;
    if (key === 'price_max') priceMax.value = props.priceRange.max;

    navigateCatalog(catalogQuery(overrides));
};

const resetAllFilters = (): void => {
    debouncedUpdate.cancel();
    searchQuery.value = '';
    selectedCategory.value = null;
    sortBy.value = 'newest';
    sizeFilter.value = '';
    colorFilter.value = '';
    priceMin.value = props.priceRange.min;
    priceMax.value = props.priceRange.max;
    navigateCatalog('/catalog');
};

const saleHref = computed(() => catalogQuery({ sale: props.filters?.sale ? null : 1 }));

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
    isMobileFiltersOpen.value = false;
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
    'бордовый': '#712c37',
    'желтый': '#e0b73d',
    'золотой': '#c7a04d',
    'пастель': '#d8c6b5',
    'серебристый': '#b8bcc2',
    'фуксия': '#bd3978',
};

const colorHex = (name: string): string => COLOR_HEX_MAP[name.trim().toLowerCase().replaceAll('ё', 'е')] ?? '#cccccc';

const formatPrice = (price: number | string): string => `${new Intl.NumberFormat('ru-RU').format(Number(price))} ₽`;

const handleProductImageError = (event: Event): void => {
    const image = event.currentTarget as HTMLImageElement;
    image.hidden = true;
    image.parentElement?.classList.add('has-image-error');
};
</script>

<template>
    <DefaultLayout>
        <Head title="Каталог - ЧЕРНЫЙ БРИЛЛИАНТ">
            <meta name="description" :content="catalogDescription" />
            <link rel="canonical" :href="canonicalUrl" />
            <meta property="og:title" content="Каталог — ЧЕРНЫЙ БРИЛЛИАНТ" />
            <meta property="og:description" :content="catalogDescription" />
            <meta property="og:url" :content="canonicalUrl" />
        </Head>

        <div class="catalog-page">
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <template v-for="(crumb, index) in breadcrumbs" :key="index">
                    <a v-if="crumb.href" :href="crumb.href" @click.prevent="navigateCatalog(crumb.href)" class="link">{{ crumb.title }}</a>
                    <span v-else class="current">{{ crumb.title }}</span>
                    <span v-if="index < breadcrumbs.length - 1" class="sep">/</span>
                </template>
            </nav>

            <!-- Landing: groups are always shown, nothing to expand -->
            <div v-if="isLanding" class="menu-groups">
                <nav class="menu-list" aria-label="Верхняя одежда">
                    <h2 class="menu-title">Верхняя одежда</h2>
                    <a
                        v-for="item in outerwearItems"
                        :key="item.id"
                        :href="`/catalog?category_id=${item.id}`"
                        @click.prevent="navigateCatalog(`/catalog?category_id=${item.id}`)"
                        class="menu-item"
                    >
                        {{ item.name }}
                    </a>
                    <a href="/catalog?group=outerwear&all=1" @click.prevent="navigateCatalog('/catalog?group=outerwear&all=1')" class="menu-item">Смотреть все</a>
                </nav>

                <nav class="menu-list" aria-label="Распродажа">
                    <h2 class="menu-title">Распродажа</h2>
                    <a
                        v-for="item in saleItems"
                        :key="item.href"
                        :href="item.href"
                        @click.prevent="navigateCatalog(item.href)"
                        class="menu-item"
                    >
                        {{ item.name }}
                    </a>
                    <a href="/catalog?sale=1" @click.prevent="navigateCatalog('/catalog?sale=1')" class="menu-item">Смотреть все</a>
                </nav>
            </div>

            <!-- Outerwear categories list -->
            <nav v-else-if="categoryTiles?.length" class="menu-list" aria-label="Верхняя одежда">
                <h1 class="menu-title">Верхняя одежда</h1>
                <a
                    v-for="tile in categoryTiles"
                    :key="tile.id"
                    :href="`/catalog?category_id=${tile.id}`"
                    @click.prevent="navigateCatalog(`/catalog?category_id=${tile.id}`)"
                    class="menu-item"
                >
                    {{ tile.name }}
                </a>
                <a href="/catalog?group=outerwear&all=1" @click.prevent="navigateCatalog('/catalog?group=outerwear&all=1')" class="menu-item">Смотреть все</a>
            </nav>

            <div v-else class="catalog-wrapper">
                <button
                    type="button"
                    class="mobile-filter-toggle"
                    :aria-expanded="isMobileFiltersOpen"
                    @click="isMobileFiltersOpen = !isMobileFiltersOpen"
                >
                    <span class="mobile-filter-icon" aria-hidden="true">☷</span>
                    <span class="mobile-filter-label">Фильтры</span>
                    <span v-if="activeFilterCount" class="mobile-filter-count">{{ activeFilterCount }}</span>
                    <span class="mobile-filter-current">{{ currentCategoryName() }}</span>
                    <span class="mobile-filter-chevron" aria-hidden="true">{{ isMobileFiltersOpen ? '−' : '+' }}</span>
                </button>

                <!-- Sidebar -->
                <aside class="catalog-sidebar" :class="{ 'is-mobile-open': isMobileFiltersOpen }">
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

                        <a
                            :href="saleHref"
                            @click.prevent="navigateCatalog(saleHref)"
                            class="category-item sale-item"
                            :class="{ active: props.filters?.sale }"
                        >
                            <span class="category-name">Распродажа</span>
                            <span class="category-arrow" aria-hidden="true">→</span>
                        </a>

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
                                <span class="category-product-count">{{ cat.products_count }}</span>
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
                                    <span class="category-product-count">{{ sub.products_count }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="filter-block quick-filter-block">
                        <h3 class="filter-title">Быстрые фильтры</h3>
                        <div class="quick-filter-items">
                            <button
                                type="button"
                                class="filter-item quick-filter-item"
                                :class="{ active: props.filters?.in_stock }"
                                @click="toggleQuickFilter('in_stock')"
                            >В наличии <span class="quick-filter-count">{{ props.quickFilterCounts.in_stock }}</span></button>
                            <button
                                type="button"
                                class="filter-item quick-filter-item"
                                :class="{ active: props.filters?.sale }"
                                @click="toggleQuickFilter('sale')"
                            >Со скидкой <span class="quick-filter-count">{{ props.quickFilterCounts.sale }}</span></button>
                            <button
                                type="button"
                                class="filter-item quick-filter-item"
                                :class="{ active: props.filters?.new }"
                                @click="toggleQuickFilter('new')"
                            >Новинки за 30 дней <span class="quick-filter-count">{{ props.quickFilterCounts.new }}</span></button>
                        </div>
                    </div>

                    <div class="filter-block price-filter-block">
                        <h3 class="filter-title">Цена</h3>
                        <div class="price-filter-fields">
                            <label>
                                <span>От</span>
                                <input
                                    v-model.number="priceMin"
                                    type="number"
                                    :min="props.priceRange.min"
                                    :max="props.priceRange.max"
                                    inputmode="numeric"
                                    @change="applyPriceRange"
                                />
                            </label>
                            <label>
                                <span>До</span>
                                <input
                                    v-model.number="priceMax"
                                    type="number"
                                    :min="props.priceRange.min"
                                    :max="props.priceRange.max"
                                    inputmode="numeric"
                                    @change="applyPriceRange"
                                />
                            </label>
                        </div>
                        <div class="price-filter-sliders" :style="priceRangeStyle" aria-label="Диапазон цены">
                            <input
                                v-model.number="priceMin"
                                type="range"
                                :min="props.priceRange.min"
                                :max="props.priceRange.max"
                                :disabled="props.priceRange.max <= props.priceRange.min"
                                aria-label="Минимальная цена"
                                @change="applyPriceRange"
                            />
                            <input
                                v-model.number="priceMax"
                                type="range"
                                :min="props.priceRange.min"
                                :max="props.priceRange.max"
                                :disabled="props.priceRange.max <= props.priceRange.min"
                                aria-label="Максимальная цена"
                                @change="applyPriceRange"
                            />
                        </div>
                    </div>

                    <div class="filter-block variant-filter-block">
                        <h3 class="filter-title">Размер</h3>
                        <select v-model="sizeFilter" class="filter-select" @change="applyVariantFilter">
                            <option value="">Любой размер</option>
                            <option v-for="size in props.filterOptions.sizes" :key="size" :value="size">{{ size }}</option>
                        </select>
                    </div>

                    <div class="filter-block variant-filter-block">
                        <h3 class="filter-title">Цвет</h3>
                        <div class="color-filter-options" role="group" aria-label="Выбрать цвет">
                            <button
                                type="button"
                                class="color-filter-option color-filter-any"
                                :class="{ active: !colorFilter }"
                                :aria-pressed="!colorFilter"
                                @click="colorFilter = ''; applyVariantFilter()"
                            >
                                <span class="color-filter-swatch color-filter-swatch-any" aria-hidden="true">×</span>
                                <span>Любой</span>
                            </button>
                            <button
                                v-for="color in props.filterOptions.colors"
                                :key="color"
                                type="button"
                                class="color-filter-option"
                                :class="{ active: colorFilter === color }"
                                :aria-pressed="colorFilter === color"
                                @click="colorFilter = color; applyVariantFilter()"
                            >
                                <span class="color-filter-swatch" :style="{ '--swatch-color': colorHex(color) }" aria-hidden="true"></span>
                                <span>{{ color }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="filter-block">
                        <h3 class="filter-title">Длина</h3>
                        <a
                            :href="filterHref('length', 'above_knee')"
                            @click.prevent="navigateCatalog(filterHref('length', 'above_knee'))"
                            class="filter-item"
                            :class="{ active: props.filters?.length === 'above_knee' }"
                        >
                            Выше колен
                        </a>
                        <a
                            :href="filterHref('length', 'below_knee')"
                            @click.prevent="navigateCatalog(filterHref('length', 'below_knee'))"
                            class="filter-item"
                            :class="{ active: props.filters?.length === 'below_knee' }"
                        >
                            Ниже колен
                        </a>
                    </div>

                    <div v-if="props.showFillerFilter" class="filter-block">
                        <h3 class="filter-title">Наполнитель</h3>
                        <a
                            :href="filterHref('filler', 'down')"
                            @click.prevent="navigateCatalog(filterHref('filler', 'down'))"
                            class="filter-item"
                            :class="{ active: props.filters?.filler === 'down' }"
                        >
                            Натуральный пух
                        </a>
                        <a
                            :href="filterHref('filler', 'bio_camel')"
                            @click.prevent="navigateCatalog(filterHref('filler', 'bio_camel'))"
                            class="filter-item"
                            :class="{ active: props.filters?.filler === 'bio_camel' }"
                        >
                            Биопух / верблюжья шерсть
                        </a>
                    </div>
                </aside>

                <!-- Main Content -->
                <main class="catalog-content">
                    <header class="catalog-header">
                        <div class="catalog-header-info">
                            <h1>{{ currentCategoryName() }}</h1>
                            <p class="category-count">Найдено {{ props.resultCount }} товаров</p>
                        </div>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Поиск по каталогу..."
                            class="search-input"
                        />
                        <select
                            v-model="sortBy"
                            class="sort-select"
                            aria-label="Сортировка товаров"
                            @change="updateCatalog"
                        >
                            <option value="newest">Сначала новые</option>
                            <option value="price_asc">Сначала дешевле</option>
                            <option value="price_desc">Сначала дороже</option>
                            <option value="discount">По размеру скидки</option>
                            <option value="name">По названию</option>
                        </select>
                    </header>

                    <div v-if="activeFilterChips.length" class="active-filter-bar" aria-label="Активные фильтры">
                        <button
                            v-for="(chip, index) in activeFilterChips"
                            :key="`${chip.key}-${index}`"
                            type="button"
                            class="active-filter-chip"
                            @click="removeActiveFilter(chip.key)"
                        >
                            <span v-if="chip.key === 'color'" class="active-filter-swatch" :style="{ '--swatch-color': colorHex(colorFilter) }" aria-hidden="true"></span>
                            {{ chip.label }} <span aria-hidden="true">×</span>
                        </button>
                        <button type="button" class="reset-filters-button" @click="resetAllFilters">Сбросить всё</button>
                    </div>

                    <InfiniteScroll
                        data="products"
                        as="div"
                        class="product-grid"
                    >
                        <div v-for="product in props.products.data" :key="product.id" class="product-card">
                            <Link :href="`/catalog/${product.id}`" class="product-card-link" @click.capture="router.cancelAll()" @click="rememberCatalogUrl">
                                <div class="product-image">
                                    <img
                                        v-if="product.images?.length"
                                        :src="product.images.find(i => i.is_main)?.thumbnail_url || product.images[0]?.thumbnail_url || product.images.find(i => i.is_main)?.url || product.images[0]?.url"
                                        :alt="product.title"
                                        @error="handleProductImageError"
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
                                :aria-label="isFavorite(product.id) ? 'Удалить из избранного' : 'Добавить в избранное'"
                            >
                                {{ isFavorite(product.id) ? '❤️' : '🤍' }}
                            </button>
                            <button
                                type="button"
                                class="quick-view-btn"
                                @click="openQuickView(product)"
                                :aria-label="`Быстрый просмотр: ${product.title}`"
                            >Быстрый просмотр</button>
                            <div class="cart-actions">
                                <Link v-if="product.variants_count" :href="`/catalog/${product.id}`" class="add-to-cart-btn" @click.capture="router.cancelAll()" @click="rememberCatalogUrl" @click.stop>
                                    Выбрать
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
                        <template #loading>
                            <div class="catalog-loading" role="status" aria-live="polite">
                                <span class="catalog-loading-spinner" aria-hidden="true"></span>
                                Загружаем товары…
                            </div>
                        </template>
                    </InfiniteScroll>

                    <div v-if="!props.products?.data.length" class="empty-state">
                        <p>Товары не найдены</p>
                    </div>
                </main>
            </div>

            <button
                v-if="isBackToTopVisible"
                type="button"
                class="back-to-top"
                aria-label="Наверх"
                @click="scrollToTop"
            >↑</button>
        </div>

        <teleport to="body">
            <div v-if="quickViewProduct" class="quick-view-overlay" role="presentation" @click.self="quickViewProduct = null" @keydown.esc.window="quickViewProduct = null">
                <section class="quick-view-dialog" role="dialog" aria-modal="true" :aria-label="`Быстрый просмотр: ${quickViewProduct.title}`">
                    <button type="button" class="quick-view-close" aria-label="Закрыть" @click="quickViewProduct = null">×</button>
                    <div class="quick-view-image">
                        <img
                            v-if="quickViewProduct.images?.length && !quickViewImageFailed"
                            :src="quickViewProduct.images.find(image => image.is_main)?.url || quickViewProduct.images[0]?.url"
                            :alt="quickViewProduct.title"
                            @error="quickViewImageFailed = true"
                        />
                        <span v-else class="product-no-image"><span aria-hidden="true">◇</span>Фото пока нет</span>
                    </div>
                    <div class="quick-view-info">
                        <p class="quick-view-eyebrow">Быстрый просмотр</p>
                        <h2>{{ quickViewProduct.title }}</h2>
                        <p class="quick-view-price">{{ formatPrice(quickViewProduct.price) }}</p>
                        <p class="quick-view-stock">{{ Number(quickViewProduct.stock ?? 0) > 0 ? `В наличии: ${Math.floor(Number(quickViewProduct.stock))}` : 'Наличие уточняется при выборе варианта' }}</p>
                        <Link :href="`/catalog/${quickViewProduct.id}`" class="quick-view-link" @click="rememberCatalogUrl(); quickViewProduct = null">Открыть товар</Link>
                    </div>
                </section>
            </div>
        </teleport>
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

.mobile-filter-toggle {
    display: none;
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
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #ececec;
}

.filter-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #111111;
    margin-bottom: 8px;
}

.filter-item {
    display: block;
    padding: 6px 10px;
    font-size: 12px;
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

.quick-filter-items {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.quick-filter-item {
    width: 100%;
    border: 0;
    background: transparent;
    text-align: left;
    font: inherit;
    cursor: pointer;
}

.price-filter-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

.price-filter-fields label {
    display: grid;
    gap: 4px;
    color: #888;
    font-size: 10px;
}

.price-filter-fields input,
.filter-select {
    width: 100%;
    min-width: 0;
    padding: 9px 10px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #ffffff;
    color: #24211d;
    font: inherit;
    font-size: 12px;
}

.color-filter-options {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.color-filter-option {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 32px;
    padding: 5px 9px;
    border: 1px solid rgba(183, 160, 119, 0.2);
    border-radius: 999px;
    background: transparent;
    color: inherit;
    font: inherit;
    font-size: 11px;
    cursor: pointer;
    transition: border-color 0.18s, background 0.18s;
}

.color-filter-option:hover,
.color-filter-option.active {
    border-color: #b7a077;
    background: rgba(183, 160, 119, 0.1);
}

.color-filter-swatch,
.active-filter-swatch {
    display: inline-block;
    flex: 0 0 auto;
    width: 16px;
    height: 16px;
    border: 1px solid rgba(25, 22, 18, 0.22);
    border-radius: 50%;
    background: var(--swatch-color);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.12);
}

.color-filter-option.active .color-filter-swatch {
    outline: 2px solid #b7a077;
    outline-offset: 2px;
}

.color-filter-swatch-any {
    display: grid;
    place-items: center;
    border-style: dashed;
    background: linear-gradient(135deg, #f8f5ef 0 46%, #b7a077 47% 53%, #f8f5ef 54%);
    color: #41382b;
    font-size: 13px;
    line-height: 1;
}

.active-filter-swatch {
    width: 13px;
    height: 13px;
}

.price-filter-sliders {
    position: relative;
    height: 24px;
    margin-top: 8px;
}

.price-filter-sliders::before {
    position: absolute;
    top: 10px;
    right: 6px;
    left: 6px;
    height: 3px;
    border-radius: 999px;
    background: linear-gradient(
        to right,
        #ded7ca var(--price-range-start),
        #b7a077 var(--price-range-start),
        #b7a077 calc(100% - var(--price-range-end)),
        #ded7ca calc(100% - var(--price-range-end))
    );
    content: '';
}

.price-filter-sliders input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 24px;
    margin: 0;
    appearance: none;
    background: transparent;
    pointer-events: none;
}

.price-filter-sliders input::-webkit-slider-runnable-track {
    height: 3px;
    background: transparent;
}

.price-filter-sliders input::-moz-range-track {
    height: 3px;
    background: transparent;
}

.price-filter-sliders input::-webkit-slider-thumb {
    width: 13px;
    height: 13px;
    margin-top: -5px;
    appearance: none;
    border: 2px solid #fff;
    border-radius: 50%;
    background: #9a763e;
    box-shadow: 0 0 0 1px #9a763e;
    pointer-events: auto;
    cursor: grab;
}

.price-filter-sliders input::-moz-range-thumb {
    width: 10px;
    height: 10px;
    border: 2px solid #fff;
    border-radius: 50%;
    background: #9a763e;
    box-shadow: 0 0 0 1px #9a763e;
    pointer-events: auto;
    cursor: grab;
}

.filter-select {
    cursor: pointer;
}

/* Sidebar */
.catalog-sidebar {
    background: #ffffff;
    border: 1px solid #ececec;
    border-radius: 14px;
    padding: 18px 16px;
    height: fit-content;
    position: sticky;
    top: 140px;
    max-height: calc(100vh - 156px);
    max-height: calc(100dvh - 156px);
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: #b7a98f transparent;
}

.sidebar-title {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #8b6b35;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f0f0f0;
}

.category-list {
    display: flex;
    flex-direction: column;
    gap: 2px;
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
    padding: 8px 10px;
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
    font-size: 13px;
    font-weight: 600;
    line-height: 1.4;
}

.category-product-count,
.quick-filter-count {
    flex: 0 0 auto;
    color: #a79b88;
    font-size: 10px;
    font-variant-numeric: tabular-nums;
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
    margin-left: 10px;
    margin-top: 2px;
    margin-bottom: 5px;
    padding-left: 8px;
    border-left: 1px solid #ececec;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.subcategory-item {
    display: block;
    width: 100%;
    padding: 6px 9px;
    border: none;
    border-radius: 6px;
    background: transparent;
    cursor: pointer;
    text-align: left;
    font-family: inherit;
    font-size: 12px;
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

.active-filter-bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin: -12px 0 20px;
}

.active-filter-chip,
.reset-filters-button {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 32px;
    padding: 6px 11px;
    border: 1px solid rgba(183, 160, 119, 0.28);
    border-radius: 999px;
    background: rgba(183, 160, 119, 0.08);
    color: inherit;
    font: inherit;
    font-size: 11px;
    cursor: pointer;
}

.active-filter-chip span {
    color: #b7a077;
    font-size: 17px;
    line-height: 1;
}

.reset-filters-button {
    border-color: transparent;
    background: transparent;
    color: #b7a077;
    text-decoration: underline;
    text-underline-offset: 3px;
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

.sort-select {
    flex: 0 1 220px;
    min-width: 190px;
    padding: 13px 36px 13px 14px;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    background: #ffffff;
    color: #24211d;
    font-family: inherit;
    font-size: 13px;
    cursor: pointer;
}

:deep(.product-grid) {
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

.product-image.has-image-error::after {
    content: 'Фото скоро появится';
    color: #aaa49b;
    font-size: 11px;
    letter-spacing: 0.04em;
}

.quick-view-btn {
    position: absolute;
    bottom: 12px;
    left: 50%;
    z-index: 3;
    padding: 8px 12px;
    border: 1px solid rgba(255, 255, 255, 0.72);
    border-radius: 999px;
    background: rgba(25, 23, 20, 0.76);
    color: #fff;
    font: inherit;
    font-size: 11px;
    opacity: 0;
    transform: translate(-50%, 4px);
    transition: opacity 0.18s, transform 0.18s;
    cursor: pointer;
}

.product-card:hover .quick-view-btn,
.quick-view-btn:focus-visible {
    opacity: 1;
    transform: translate(-50%, 0);
}

.quick-view-overlay {
    position: fixed;
    inset: 0;
    z-index: 2500;
    display: grid;
    place-items: center;
    padding: 20px;
    background: rgba(16, 15, 13, 0.72);
    backdrop-filter: blur(5px);
}

.quick-view-dialog {
    position: relative;
    display: grid;
    grid-template-columns: minmax(200px, 0.9fr) minmax(220px, 1fr);
    gap: 24px;
    width: min(680px, 100%);
    max-height: min(80vh, 620px);
    overflow: auto;
    padding: 22px;
    border: 1px solid rgba(183, 160, 119, 0.24);
    border-radius: 18px;
    background: #f8f6f1;
    color: #211e19;
    box-shadow: 0 24px 80px rgba(0, 0, 0, 0.3);
}

.quick-view-close {
    position: absolute;
    top: 10px;
    right: 12px;
    z-index: 1;
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 50%;
    background: #ebe7df;
    color: #332d25;
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
}

.quick-view-image {
    display: grid;
    min-height: 270px;
    place-items: center;
    overflow: hidden;
    border-radius: 12px;
    background: linear-gradient(145deg, #eeeae2, #f8f6f1);
}

.quick-view-image img {
    width: 100%;
    height: 100%;
    max-height: 390px;
    object-fit: contain;
}

.quick-view-image .product-no-image {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.quick-view-image .product-no-image span {
    color: #c3ad85;
    font-size: 40px;
}

.quick-view-info {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 14px;
    padding: 16px 8px;
}

.quick-view-eyebrow {
    color: #987542;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.quick-view-info h2 {
    margin: 0;
    font-size: 21px;
    line-height: 1.35;
}

.quick-view-price {
    font-size: 24px;
    font-weight: 700;
}

.quick-view-stock {
    color: #766b5c;
    font-size: 13px;
}

.quick-view-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    padding: 0 20px;
    border-radius: 8px;
    background: #171512;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.back-to-top {
    position: fixed;
    right: 22px;
    bottom: calc(26px + env(safe-area-inset-bottom));
    z-index: 100;
    width: 44px;
    height: 44px;
    border: 1px solid rgba(183, 160, 119, 0.38);
    border-radius: 50%;
    background: #211e19;
    color: #d7bd8c;
    font-size: 22px;
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.2);
    cursor: pointer;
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
        max-height: none;
        overflow: visible;
    }

    .catalog-header h1 {
        font-size: 22px;
    }
}

@media (max-width: 560px) {
    .catalog-page {
        padding: 112px 16px calc(124px + env(safe-area-inset-bottom));
    }

    .catalog-wrapper {
        gap: 14px;
    }

    .mobile-filter-toggle {
        display: flex;
        align-items: center;
        gap: 9px;
        width: 100%;
        min-height: 46px;
        padding: 0 13px;
        border: 1px solid rgba(183, 160, 119, 0.24);
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.035);
        color: inherit;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }

    .mobile-filter-icon {
        color: #b7a077;
        font-size: 19px;
        line-height: 1;
    }

    .mobile-filter-label {
        font-size: 13px;
        font-weight: 700;
    }

    .mobile-filter-count {
        display: inline-grid;
        min-width: 20px;
        height: 20px;
        place-items: center;
        border-radius: 999px;
        background: #b7a077;
        color: #171512;
        font-size: 11px;
        font-weight: 700;
    }

    .mobile-filter-current {
        overflow: hidden;
        margin-left: auto;
        color: #aaa195;
        font-size: 11px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .mobile-filter-chevron {
        color: #b7a077;
        font-size: 17px;
        line-height: 1;
    }

    .catalog-sidebar {
        display: none;
        position: static;
        max-height: min(48dvh, 390px);
        overflow-y: auto;
        padding: 13px 12px;
        border-radius: 12px;
    }

    .catalog-sidebar.is-mobile-open {
        display: block;
    }

    .sidebar-title {
        margin-bottom: 8px;
        padding-bottom: 8px;
        font-size: 11px;
    }

    .category-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 3px 6px;
    }

    .category-item {
        min-height: 36px;
        padding: 7px 8px;
    }

    .category-name {
        font-size: 11px;
        line-height: 1.25;
    }

    .filter-block {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
        padding-top: 10px;
    }

    .filter-title {
        flex: 0 0 100%;
        margin-bottom: 0;
        font-size: 10px;
    }

    .filter-item {
        padding: 6px 9px;
        border: 1px solid rgba(183, 160, 119, 0.2);
        border-radius: 999px;
        font-size: 10px;
    }

    .quick-filter-items,
    .price-filter-fields,
    .price-filter-sliders,
    .filter-select {
        width: 100%;
    }

    .quick-filter-item {
        width: auto;
        flex: 1 1 auto;
        text-align: center;
    }

    .quick-view-btn {
        bottom: 8px;
        padding: 6px 9px;
        font-size: 9px;
        opacity: 1;
        transform: translate(-50%, 0);
    }

    .quick-view-dialog {
        grid-template-columns: 1fr;
        gap: 10px;
        padding: 14px;
        border-radius: 14px;
    }

    .quick-view-image {
        min-height: 220px;
        max-height: 42vh;
    }

    .quick-view-info {
        gap: 8px;
        padding: 4px 2px 2px;
    }

    .quick-view-info h2 {
        font-size: 16px;
    }

    .quick-view-price {
        font-size: 20px;
    }

    .back-to-top {
        right: 14px;
        bottom: calc(84px + env(safe-area-inset-bottom));
        width: 38px;
        height: 38px;
    }

    .price-filter-fields input,
    .filter-select {
        padding: 8px;
        font-size: 11px;
    }

    .catalog-header {
        flex-direction: column;
        align-items: stretch;
        gap: 12px;
        margin-bottom: 16px;
    }

    .active-filter-bar {
        gap: 6px;
        margin: 0 0 14px;
    }

    .active-filter-chip,
    .reset-filters-button {
        min-height: 30px;
        padding: 5px 9px;
        font-size: 10px;
    }

    .search-input {
        flex: 1 1 auto;
        width: 100%;
    }

    .sort-select {
        flex: 1 1 auto;
        width: 100%;
        min-width: 0;
    }

    :deep(.product-grid) {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .product-info {
        padding: 10px 10px 12px;
        gap: 6px;
    }

    .product-colors {
        gap: 4px;
    }

    .color-dot {
        width: 11px;
        height: 11px;
    }

    .favorite-btn {
        top: 9px;
        right: 9px;
        width: 32px;
        height: 32px;
        font-size: 15px;
    }

    .product-name {
        font-size: 11px;
        line-height: 1.3;
        min-height: 0;
    }

    .product-price {
        font-size: 13px;
    }

    .product-stock {
        font-size: 9px;
        letter-spacing: 0.1px;
    }

    .cart-actions {
        padding: 0 8px 8px;
    }

    .add-to-cart-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        min-height: 25px;
        padding: 4px 8px;
        border-radius: 7px;
        font-size: 10px;
        line-height: 1;
        letter-spacing: 0.2px;
    }

    .menu-list {
        width: 100%;
        max-width: none;
        align-items: stretch;
        margin: 0;
        padding: 14px 16px;
        border: 1px solid rgba(183, 160, 119, 0.18);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.025);
    }

    .menu-title {
        margin-bottom: 4px;
        padding: 8px 0 12px;
        border-bottom: 1px solid rgba(183, 160, 119, 0.2);
        color: #b7a077;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .menu-item {
        position: relative;
        width: 100%;
        min-height: 48px;
        padding: 12px 26px 12px 0;
        border-bottom: 1px solid rgba(183, 160, 119, 0.1);
        font-size: 13px;
        line-height: 1.4;
        letter-spacing: 0.02em;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .menu-item:last-child {
        border-bottom: 0;
    }

    .menu-item::after {
        position: absolute;
        top: 50%;
        right: 2px;
        color: #b7a077;
        content: '›';
        font-size: 20px;
        line-height: 1;
        transform: translateY(-50%);
    }
}


.catalog-loading {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    min-height: 72px;
    color: #756b5e;
    font-size: 14px;
}

.catalog-loading-spinner {
    width: 18px;
    height: 18px;
    border: 2px solid #d8cbb7;
    border-top-color: #96713b;
    border-radius: 50%;
    animation: catalog-spin 0.7s linear infinite;
}

@keyframes catalog-spin {
    to { transform: rotate(360deg); }
}
</style>
