<script setup lang="ts">
import AppHeadLogo from '@/layouts/app/AppHeadLogo.vue';
import CategoryItem from '@/pages/Catalog/CategoryItem.vue';
import { useCartStore } from '@/stores/cart';
import { useFavoritesStore } from '@/stores/favorites';
import { useAppearance } from '@/composables/useAppearance';
import type { PageProps } from '@inertiajs/core';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

interface Category {
    id: number;
    name: string;
    parent_id: number | null;
    is_featured?: boolean;
    children?: Category[];
    children_recursive?: Category[];
}

interface AppPageProps extends PageProps {
    auth?: { user?: { id: number; name: string; email: string } | null };
    customerFavoriteIds?: number[];
    categories: {
        id: number;
        name: string;
        parent_id: number | null;
        is_featured?: boolean;
        children_recursive?: Category[];
    }[];
    saleCategoryIds?: number[];
}

const favoritesStore = useFavoritesStore();
const cartStore = useCartStore();

const isSidebarOpen = ref(false);
const isScrolled = ref(false);
const isSearchOpen = ref(false);
const isCatalogOpen = ref(false);
const isContactsOpen = ref(false);
const isDarkMode = ref(false);
const { updateAppearance } = useAppearance();

const toggleTheme = () => {
    isDarkMode.value = !document.documentElement.classList.contains('dark');
    updateAppearance(isDarkMode.value ? 'dark' : 'light');
};

// === ЖИВОЙ ПОИСК ===
const searchQuery = ref('');
const searchResults = ref<any[]>([]);
const isSearching = ref(false);
const noResults = ref(false);

let debounceTimer: number | undefined;

watch(searchQuery, (val: string) => {
    if (debounceTimer) clearTimeout(debounceTimer);

    debounceTimer = window.setTimeout(async () => {
        const q = (val ?? '').trim();

        if (q.length < 2) {
            searchResults.value = [];
            noResults.value = false;
            return;
        }

        isSearching.value = true;

        try {
            const res = await fetch(
                `/api/search-products?q=${encodeURIComponent(q)}`,
            );
            const data = await res.json();
            searchResults.value = data.products || [];
            noResults.value = searchResults.value.length === 0;
        } catch {
            searchResults.value = [];
            noResults.value = false;
        } finally {
            isSearching.value = false;
        }
    }, 300);
});

const closeSearch = () => {
    isSearchOpen.value = false;
    searchQuery.value = '';
    searchResults.value = [];
};

const submitSearch = () => {
    const query = searchQuery.value.trim();

    if (query.length < 2) return;

    closeSearch();
    router.visit(`/catalog?search=${encodeURIComponent(query)}`);
};

const toggleSearch = () => {
    isSearchOpen.value = !isSearchOpen.value;
    if (isSearchOpen.value) {
        nextTick(() => {
            (
                document.querySelector('.search-input') as HTMLInputElement
            )?.focus();
        });
    }
};

const favoritesCount = computed(() => favoritesStore.count);
const cartCount = computed(() => cartStore.totalItems);
const logout = () => {
    isSidebarOpen.value = false;
    router.post('/logout');
};

const page = usePage<AppPageProps>();

const syncAccountFavorites = () => {
    const customer = page.props.auth?.user;
    if (customer) {
        favoritesStore.connectAccount(customer.id, page.props.customerFavoriteIds ?? []);
    } else {
        favoritesStore.disconnectAccount();
    }
};

watch(() => page.props.auth?.user?.id, syncAccountFavorites, { immediate: true });

const normalizeCategory = (category: Category): Category => ({
    ...category,
    children: (category.children ?? category.children_recursive ?? []).map(normalizeCategory),
});

const categories = ref<Category[]>(page.props.categories.map(normalizeCategory));

const featuredCategories = computed(() =>
    categories.value.filter((category) => category.is_featured),
);

const isHomePage = computed(
    () =>
        page.component === 'Main/Index' ||
        page.url === '/' ||
        page.url.startsWith('/?'),
);
const isOnCatalogPage = computed(
    () => page.component === 'Catalog/Index' || page.url.startsWith('/catalog'),
);

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
    if (!isSidebarOpen.value) isCatalogOpen.value = false;
};

const toggleCatalog = () => {
    isCatalogOpen.value = !isCatalogOpen.value;

    if (!isOnCatalogPage.value && isCatalogOpen.value) {
        sessionStorage.setItem('keepSidebarOpen', 'true');
        sessionStorage.setItem('keepCatalogOpen', 'true');
        router.visit('/catalog', { preserveScroll: true });
    }
};

const closeCatalogAfterSelection = () => {
    isSidebarOpen.value = false;
    isCatalogOpen.value = false;
};

const openSearchFromSidebar = () => {
    isSidebarOpen.value = false;
    toggleSearch();
};

const scrollToSectionById = (id: string) => {
    if (id === 'home') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
};

const navigateToSection = (id: string) => {
    isSidebarOpen.value = false;
    if (isHomePage.value) {
        scrollToSectionById(id);
    } else {
        router.visit('/', {
            data: { section: id },
            preserveScroll: false,
            onSuccess: () => setTimeout(() => scrollToSectionById(id), 300),
        });
    }
};

const closeContacts = () => {
    isContactsOpen.value = false;
};

const handleDocumentClick = (event: MouseEvent) => {
    const target = event.target as HTMLElement;
    if (!target.closest('.contacts-menu')) {
        closeContacts();
    }
};

const handleScroll = () => (isScrolled.value = window.scrollY > 20);
const handleStorage = (e: StorageEvent) => {
    if (e.key === 'favorites') favoritesStore.load();
    if (e.key === 'cart') cartStore.load();
};

onMounted(() => {
    favoritesStore.load();
    syncAccountFavorites();
    cartStore.load();
    isDarkMode.value = document.documentElement.classList.contains('dark');

    if (sessionStorage.getItem('keepSidebarOpen') === 'true') {
        isSidebarOpen.value = true;
        sessionStorage.removeItem('keepSidebarOpen');
    }

    if (sessionStorage.getItem('keepCatalogOpen') === 'true') {
        isCatalogOpen.value = true;
        sessionStorage.removeItem('keepCatalogOpen');
    }

    window.addEventListener('scroll', handleScroll);
    window.addEventListener('storage', handleStorage);
    document.addEventListener('click', handleDocumentClick);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('storage', handleStorage);
    document.removeEventListener('click', handleDocumentClick);
});
</script>

<template>
    <!-- ВСЁ ОСТАЛЬНОЕ — ТВОЙ ОРИГИНАЛЬНЫЙ КОД БЕЗ ИЗМЕНЕНИЙ -->
    <header :class="{ scrolled: isScrolled }">
        <div class="announcement-bar">
            Бесплатная доставка от 20 000 ₽
        </div>
        <div class="header-container">
            <div class="header-left">
                <button
                    class="menu-toggle"
                    :class="{ active: isSidebarOpen }"
                    @click="toggleSidebar"
                    aria-label="Меню"
                >
                    <span></span><span></span><span></span>
                </button>

                <button
                    class="icon-btn"
                    @click="toggleSearch"
                    aria-label="Поиск"
                >
                    <svg
                        width="30"
                        height="30"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M15.5 14H14.71L14.43 13.73C15.41 12.59 16 11.11 16 9.5C16 5.91 13.09 3 9.5 3C5.91 3 3 5.91 3 9.5C3 13.09 5.91 16 9.5 16C11.11 16 12.59 15.41 13.73 14.43L14 14.71V15.5L19 20.49L20.49 19L15.5 14ZM9.5 14C7.01 14 5 11.99 5 9.5C5 7.01 7.01 5 9.5 5C11.99 5 14 7.01 14 9.5C14 11.99 11.99 14 9.5 14Z"
                            fill="currentColor"
                        />
                    </svg>
                </button>

                <button
                    type="button"
                    class="icon-btn theme-toggle"
                    @click="toggleTheme"
                    :aria-label="isDarkMode ? 'Включить светлую тему' : 'Включить тёмную тему'"
                    :title="isDarkMode ? 'Светлая тема' : 'Тёмная тема'"
                    :aria-pressed="isDarkMode"
                >
                    <svg v-if="isDarkMode" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.7" />
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M20.2 15.1A8.4 8.4 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>

            <div class="logo-center">
                <Link href="/" class="logo-link"><AppHeadLogo /></Link>
            </div>

            <div class="header-actions">
                <!-- Favorites -->
                <Link href="/favorites" class="icon-btn favorites-icon">
                    <svg
                        width="30"
                        height="30"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M12 21.35L10.55 20.03C5.4 15.36 2 12.28 2 8.5C2 5.42 4.42 3 7.5 3C9.24 3 10.91 3.81 12 5.09C13.09 3.81 14.76 3 16.5 3C19.58 3 22 5.42 22 8.5C22 12.28 18.6 15.36 13.45 20.04L12 21.35Z"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        />
                    </svg>
                    <span v-if="favoritesCount > 0" class="badge">{{
                        favoritesCount
                    }}</span>
                </Link>

                <!-- Cart ✅ ОБНОВЛЕНО -->
                <Link href="/cart" class="icon-btn cart-icon">
                    <svg
                        width="30"
                        height="30"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M7 18C5.9 18 5.01 18.9 5.01 20C5.01 21.1 5.9 22 7 22C8.1 22 9 21.1 9 20C9 18.9 8.1 18 7 18ZM1 2V4H3L6.6 11.59L5.25 14.04C5.09 14.32 5 14.65 5 15C5 16.1 5.9 17 7 17H19V15H7.42C7.28 15 7.17 14.89 7.17 14.75L7.2 14.63L8.1 13H15.55C16.3 13 16.96 12.59 17.3 11.97L20.88 5.48C20.96 5.34 21 5.17 21 5C21 4.45 20.55 4 20 4H5.21L4.27 2H1ZM17 18C15.9 18 15.01 18.9 15.01 20C15.01 21.1 15.9 22 17 22C18.1 22 19 21.1 19 20C19 18.9 18.1 18 17 18Z"
                            fill="currentColor"
                        />
                    </svg>
                    <!-- ✅ Показываем бейдж только если есть товары -->
                    <span v-if="cartCount > 0" class="badge">{{
                        cartCount
                    }}</span>
                </Link>

                <!-- Contacts -->
                <div class="contacts-menu">
                    <button
                        class="icon-btn"
                        :class="{ active: isContactsOpen }"
                        @click="isContactsOpen = !isContactsOpen"
                        aria-label="Контакты"
                        aria-haspopup="true"
                        :aria-expanded="isContactsOpen"
                    >
                        <svg
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M6.62 10.79C7.68 12.99 9.55 14.86 11.75 15.92L14.16 13.51C14.43 13.24 14.87 13.16 15.25 13.32C16.19 13.68 17.22 13.9 18.25 13.9C18.8 13.9 19.25 14.35 19.25 14.9V18.05C19.25 18.6 18.8 19.05 18.25 19.05C10.16 19.05 3.45 12.34 3.45 4.25C3.45 3.7 3.9 3.25 4.45 3.25H7.6C8.15 3.25 8.6 3.7 8.6 4.25C8.6 5.28 8.82 6.31 9.18 7.25C9.34 7.63 9.26 8.07 8.99 8.34L6.62 10.79Z"
                                fill="currentColor"
                            />
                        </svg>
                    </button>

                    <div v-if="isContactsOpen" class="contacts-dropdown">
                        <a href="tel:+79025655141" class="contact-item" @click="closeContacts">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M6.62 10.79C7.68 12.99 9.55 14.86 11.75 15.92L14.16 13.51C14.43 13.24 14.87 13.16 15.25 13.32C16.19 13.68 17.22 13.9 18.25 13.9C18.8 13.9 19.25 14.35 19.25 14.9V18.05C19.25 18.6 18.8 19.05 18.25 19.05C10.16 19.05 3.45 12.34 3.45 4.25C3.45 3.7 3.9 3.25 4.45 3.25H7.6C8.15 3.25 8.6 3.7 8.6 4.25C8.6 5.28 8.82 6.31 9.18 7.25C9.34 7.63 9.26 8.07 8.99 8.34L6.62 10.79Z"/>
                            </svg>
                            <span>+7 (902) 565-51-41</span>
                        </a>
                        <a href="https://t.me/mikhaylova_evgenia" target="_blank" rel="noopener" class="contact-item" @click="closeContacts">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM16.64 8.8C16.49 10.38 15.84 14.22 15.51 15.99C15.37 16.74 15.09 16.99 14.83 17.01C14.25 17.07 13.81 16.64 13.25 16.27C12.37 15.69 11.87 15.33 11.02 14.77C10.03 14.12 10.67 13.76 11.24 13.18C11.39 13.03 13.95 10.7 14 10.49C14.0069 10.4582 14.006 10.4252 13.9973 10.3938C13.9886 10.3624 13.9724 10.3337 13.95 10.31C13.89 10.26 13.81 10.28 13.74 10.29C13.65 10.31 12.25 11.24 9.52 13.08C9.12 13.35 8.76 13.49 8.44 13.48C8.08 13.47 7.4 13.28 6.89 13.11C6.26 12.91 5.77 12.8 5.81 12.45C5.83 12.27 6.08 12.09 6.55 11.9C9.47 10.63 11.41 9.79 12.38 9.39C15.16 8.23 15.73 8.03 16.11 8.03C16.19 8.03 16.38 8.05 16.5 8.15C16.6 8.23 16.63 8.34 16.64 8.42C16.63 8.48 16.65 8.66 16.64 8.8Z"/>
                            </svg>
                            <span>Telegram</span>
                        </a>
                        <a href="https://wa.me/+79025647339" target="_blank" rel="noopener" class="contact-item" @click="closeContacts">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 9.27 20.92 6.78 19.05 4.91C17.18 3.03 14.69 2 12.04 2ZM12.05 3.67C14.25 3.67 16.31 4.53 17.87 6.09C19.42 7.65 20.28 9.72 20.28 11.92C20.28 16.46 16.58 20.15 12.04 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 15 3.8 13.47 3.8 11.91C3.81 7.37 7.5 3.67 12.05 3.67ZM8.53 7.33C8.37 7.33 8.1 7.39 7.87 7.64C7.65 7.89 7 8.5 7 9.71C7 10.93 7.89 12.1 8 12.27C8.14 12.44 9.76 14.94 12.25 16C12.84 16.27 13.3 16.42 13.66 16.53C14.25 16.72 14.79 16.69 15.22 16.63C15.7 16.56 16.68 16.03 16.89 15.45C17.1 14.87 17.1 14.38 17.04 14.27C16.97 14.17 16.81 14.11 16.56 14C16.31 13.86 15.09 13.26 14.87 13.18C14.64 13.1 14.5 13.06 14.31 13.3C14.15 13.55 13.67 14.11 13.53 14.27C13.38 14.44 13.24 14.46 13 14.34C12.74 14.21 11.94 13.95 11 13.11C10.26 12.45 9.77 11.64 9.62 11.39C9.5 11.15 9.61 11 9.73 10.89C9.84 10.78 10 10.6 10.1 10.45C10.23 10.31 10.27 10.2 10.35 10.04C10.43 9.87 10.39 9.73 10.33 9.61C10.27 9.5 9.77 8.26 9.56 7.77C9.36 7.29 9.16 7.35 9 7.34C8.86 7.34 8.7 7.33 8.53 7.33Z"/>
                            </svg>
                            <span>WhatsApp</span>
                        </a>
                    </div>
                </div>

                <Link
                    :href="page.props.auth?.user ? '/account' : '/login'"
                    class="icon-btn account-icon"
                    :aria-label="page.props.auth?.user ? 'Личный кабинет' : 'Войти'"
                    :title="page.props.auth?.user ? 'Личный кабинет' : 'Войти'"
                >
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2" />
                        <path d="M4 21c0-4.1 3.2-7 8-7s8 2.9 8 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </Link>
            </div>
        </div>
    </header>

    <!-- ПОИСК С РЕЗУЛЬТАТАМИ — САМЫЙ КРАСИВЫЙ ВАРИАНТ 2025 -->
    <div
        class="search-overlay"
        :class="{ active: isSearchOpen }"
        @click="closeSearch"
    ></div>
    <div class="search-panel" :class="{ active: isSearchOpen }">
        <div class="search-container">
            <div class="search-header">
                <div class="search-input-wrapper">
                    <svg
                        class="search-icon"
                        width="24"
                        height="24"
                        viewBox="0 0 24 24"
                    >
                        <path
                            d="M15.5 14H14.71L14.43 13.73C15.41 12.59 16 11.11 16 9.5C16 5.91 13.09 3 9.5 3C5.91 3 3 5.91 3 9.5C3 13.09 5.91 16 9.5 16C11.11 16 12.59 15.41 13.73 14.43L14 14.71V15.5L19 20.49L20.49 19L15.5 14ZM9.5 14C7.01 14 5 11.99 5 9.5C5 7.01 7.01 5 9.5 5C11.99 5 14 7.01 14 9.5C14 11.99 11.99 14 9.5 14Z"
                            fill="currentColor"
                        />
                    </svg>
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Поиск товаров..."
                        class="search-input"
                        autofocus
                        @keydown.enter.prevent="submitSearch"
                    />
                </div>
                <button class="close-search" @click="closeSearch">×</button>
            </div>

            <!-- Результаты -->
            <div v-if="searchQuery.length >= 2" class="search-content">
                <div v-if="isSearching" class="search-loading">Поиск...</div>
                <div v-else-if="noResults" class="search-empty">
                    Ничего не найдено :(
                </div>
                <div v-else class="search-results-grid">
                    <Link
                        v-for="p in searchResults"
                        :key="p.id"
                        :href="`/catalog/${p.id}`"
                        class="search-result-item"
                        @click="closeSearch"
                    >
                        <img :src="p.image" :alt="p.title" class="result-img" />
                        <div class="result-info">
                            <div class="result-title">{{ p.title }}</div>
                            <div class="result-price">
                                {{ Number(p.price).toLocaleString() }} ₽
                                <span v-if="p.old_price" class="old-price"
                                    >{{
                                        Number(p.old_price).toLocaleString()
                                    }}
                                    ₽</span
                                >
                            </div>
                        </div>
                    </Link>
                </div>
                <button type="button" class="search-all-results" @click="submitSearch">
                    {{ noResults ? 'Открыть каталог по запросу' : 'Все результаты в каталоге' }}
                    <span aria-hidden="true">→</span>
                </button>
            </div>

            <!-- Популярное при пустом поле -->
            <div v-else class="search-suggestions">
                <p class="suggestions-title">Популярные запросы</p>
                <div class="search-filters">
                    <button @click="searchQuery = 'шуба'" class="filter-tag">
                        Шубы
                    </button>
                    <button
                        @click="searchQuery = 'дубленка'"
                        class="filter-tag"
                    >
                        Дублёнки
                    </button>
                    <button @click="searchQuery = 'пуховик'" class="filter-tag">
                        Пуховики
                    </button>
                    <button @click="searchQuery = 'пальто'" class="filter-tag">
                        Пальто
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar — твой оригинальный, ничего не трогал -->
    <div
        class="sidebar-overlay"
        :class="{ active: isSidebarOpen }"
        @click="toggleSidebar"
    ></div>
    <aside class="sidebar" :class="{ active: isSidebarOpen }">
        <nav class="sidebar-nav">
            <div class="catalog-dropdown">
                <button class="sidebar-link" @click="toggleCatalog">
                    Каталог
                    <span
                        :class="{
                            'arrow-up': isCatalogOpen,
                            'arrow-down': !isCatalogOpen,
                        }"
                    ></span>
                </button>
                <div v-if="isCatalogOpen" class="catalog-menu">
                    <div class="catalog-group">
                        <div class="catalog-group-head">
                            <span class="catalog-group-title">Верхняя одежда</span>
                            <Link
                                href="/catalog?group=outerwear&all=1"
                                class="catalog-group-all"
                                @click="closeCatalogAfterSelection"
                            >Все →</Link>
                        </div>
                        <CategoryItem
                            v-for="c in featuredCategories"
                            :key="c.id"
                            :category="c"
                            @select="closeCatalogAfterSelection"
                        />
                    </div>
                </div>
            </div>
            <div class="sidebar-divider" aria-hidden="true"></div>
            <Link
                href="/catalog?sale=1"
                @click="isSidebarOpen = false"
                class="sidebar-link"
            >
                Распродажа
            </Link>
            <button type="button" class="sidebar-link" @click="openSearchFromSidebar">
                Поиск
            </button>
            <a
                href="https://wa.me/79025647339"
                target="_blank"
                rel="noopener"
                class="sidebar-link"
                @click="isSidebarOpen = false"
            >
                Задать вопрос
            </a>
            <Link href="/info/delivery" @click="isSidebarOpen = false" class="sidebar-link">
                Доставка и оплата
            </Link>
            <Link href="/info/sizes" @click="isSidebarOpen = false" class="sidebar-link">
                Страница размеров
            </Link>
            <Link href="/info/installment" @click="isSidebarOpen = false" class="sidebar-link">
                Купить в рассрочку или в кредит
            </Link>
            <a @click="navigateToSection('collection')" class="sidebar-link"
                >Коллекция</a
            >
            <Link href="/news" @click="isSidebarOpen = false" class="sidebar-link"
                >Новости и акции</Link
            >
            <a @click="navigateToSection('about')" class="sidebar-link"
                >О компании</a
            >
            <a @click="navigateToSection('contact')" class="sidebar-link"
                >Контакты</a
            >
            <Link
                href="/favorites"
                @click="isSidebarOpen = false"
                class="sidebar-link"
            >
                Избранное
                <span v-if="favoritesCount > 0" class="sidebar-badge">{{
                    favoritesCount
                }}</span>
            </Link>
            <Link
                href="/cart"
                @click="isSidebarOpen = false"
                class="sidebar-link"
            >
                Корзина
                <span v-if="cartCount > 0" class="sidebar-badge">{{
                    cartCount
                }}</span>
            </Link>
            <Link
                :href="page.props.auth?.user ? '/account' : '/login'"
                @click="isSidebarOpen = false"
                class="sidebar-link"
            >
                {{ page.props.auth?.user ? 'Личный кабинет' : 'Войти' }}
            </Link>
            <Link href="/info/privacy" @click="isSidebarOpen = false" class="sidebar-link">
                Политика конфиденциальности
            </Link>
            <button v-if="page.props.auth?.user" type="button" class="sidebar-link" @click="logout">
                Выйти
            </button>
        </nav>
    </aside>
</template>

<style scoped>
header {
    position: fixed;
    top: 0;
    width: 100%;
    background: rgba(250, 249, 246, 0.94);
    backdrop-filter: blur(16px);
    border-bottom: 1px solid rgba(64, 52, 37, 0.12);
    z-index: 1000;
    transition: all 0.3s;
}

header.scrolled {
    background: rgba(250, 249, 246, 0.98);
    box-shadow: 0 8px 26px rgba(37, 29, 19, 0.06);
}

.announcement-bar {
    background: #211d19;
    color: #d7bc8c;
    text-align: center;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 8px 20px;
}

.header-container {
    display: grid;
    grid-template-columns: auto 1fr 240px;
    align-items: center;
    max-width: 1400px;
    margin: 0 auto;
    padding: 16px 48px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 8px;
    justify-self: start;
}

.header-left .icon-btn {
    width: 40px;
    height: 40px;
}

.header-left .icon-btn svg {
    width: 24px;
    height: 24px;
}

.menu-toggle {
    display: flex;
    flex-direction: column;
    gap: 5px;
    cursor: pointer;
    background: transparent;
    border: none;
    padding: 8px;
    justify-self: start;
    position: relative;
    z-index: 1002;
}

.menu-toggle span {
    width: 28px;
    height: 2px;
    background: #111111;
    transition: all 0.3s;
}

.menu-toggle:hover span {
    background: #666666;
}

.menu-toggle.active span:nth-child(1) {
    transform: rotate(45deg) translate(7px, 7px);
}

.menu-toggle.active span:nth-child(2) {
    opacity: 0;
}

.menu-toggle.active span:nth-child(3) {
    transform: rotate(-45deg) translate(7px, -7px);
}

.logo-center {
    display: flex;
    justify-content: center;
}

.logo-link {
    display: inline-flex;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s;
}

.logo-link:hover {
    opacity: 0.8;
}

.header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 15px;
}

/* Contacts dropdown */
.contacts-menu {
    position: relative;
}

.contacts-menu .icon-btn.active {
    background: rgba(0, 0, 0, 0.08);
}

.contacts-dropdown {
    position: absolute;
    top: calc(100% + 12px);
    right: 0;
    min-width: 230px;
    background: #ffffff;
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 12px;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.14);
    padding: 8px;
    display: flex;
    flex-direction: column;
    z-index: 1004;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    color: #111111;
    text-decoration: none;
    font-size: 15px;
    font-weight: 500;
    border-radius: 8px;
    transition: background 0.2s;
    white-space: nowrap;
}

.contact-item:hover {
    background: #f3f0e9;
}

.contact-item svg {
    flex-shrink: 0;
    color: #555555;
}

.icon-btn {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border: none;
    background: transparent;
    cursor: pointer;
    transition: all 0.3s;
    border-radius: 50%;
    color: #111111;
}

.icon-btn:hover {
    background: rgba(0, 0, 0, 0.06);
}

.badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ff4444;
    color: #ffffff;
    font-size: 9px;
    font-weight: 700;
    padding: 2px 5px;
    border-radius: 10px;
    min-width: 16px;
    text-align: center;
    line-height: 1;
}

/* Sidebar */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(14, 12, 10, 0.56);
    backdrop-filter: blur(3px);
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s;
    z-index: 998;
}

.sidebar-overlay.active {
    opacity: 1;
    visibility: visible;
}

.sidebar {
    position: fixed;
    top: 0;
    left: -360px;
    width: min(360px, calc(100vw - 28px));
    height: 100%;
    background: #fbfaf7;
    border-right: 1px solid #e7e0d4;
    box-shadow: 18px 0 48px rgba(27, 22, 16, 0.14);
    z-index: 999;
    transition: left 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: #b7a98f transparent;
}

.sidebar.active {
    left: 0;
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
    padding: 124px 14px calc(28px + env(safe-area-inset-bottom));
}

.sidebar-nav::before {
    content: 'Меню';
    padding: 0 16px 12px;
    color: #96713b;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
}

.sidebar-divider {
    height: 1px;
    margin: 8px 14px;
    background: #e9e3da;
}

.sidebar-link {
    position: relative;
    display: flex;
    align-items: center;
    min-height: 48px;
    width: 100%;
    color: #29251f;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.45;
    padding: 12px 16px;
    margin: 2px 0;
    border-radius: 9px;
    transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
    cursor: pointer;
    border: 0;
    border-left: 0;
    background: transparent;
    text-align: left;
}

.sidebar-link:hover,
.sidebar-link:focus-visible {
    background: #f0ece4;
    color: #785a2d;
    outline: none;
}

.sidebar-link:focus-visible {
    box-shadow: inset 0 0 0 2px #b5965d;
}

.sidebar-link:active {
    transform: scale(0.985);
}

.sidebar-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    min-height: 22px;
    background: #96713b;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 999px;
    margin-left: auto;
}

/* Search Panel */
.search-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s;
    z-index: 1002;
}

.search-overlay.active {
    opacity: 1;
    visibility: visible;
}

.search-panel {
    position: fixed;
    top: -100%;
    left: 0;
    width: 100%;
    background: #ffffff;
    z-index: 1003;
    transition: all 0.4s ease-out;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.search-panel.active {
    top: 0;
}

.search-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px 60px;
}

.search-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
}

.search-input-wrapper {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 20px;
    background: #f3f0e9;
    border-radius: 8px;
}

.search-icon {
    color: #666666;
    flex-shrink: 0;
}

.search-input {
    flex: 1;
    border: none;
    background: transparent;
    font-size: 18px;
    color: #000000;
    outline: none;
}

.search-input::placeholder {
    color: #999999;
}

.close-search {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    border: none;
    background: transparent;
    color: #000000;
    cursor: pointer;
    transition: all 0.3s;
    border-radius: 50%;
}

.close-search:hover {
    background: #f3f0e9;
}

.search-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.filter-tag {
    padding: 10px 20px;
    border: 1px solid #e0e0e0;
    background: transparent;
    color: #000000;
    font-size: 14px;
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s;
}

.filter-tag:hover {
    background: #000000;
    color: #ffffff;
    border-color: #000000;
}

@media (max-width: 1024px) {
    .header-container {
        padding: 20px 40px;
        grid-template-columns: auto 1fr 200px;
    }

    .search-container {
        padding: 25px 40px;
    }
}

@media (max-width: 768px) {
    .announcement-bar {
        font-size: 11px;
        letter-spacing: 1px;
        padding: 8px 12px;
    }

    .header-container {
        padding: 9px 10px;
        grid-template-columns: 32px 24px 24px minmax(0, 1fr) repeat(4, 24px);
        column-gap: 2px;
    }

    .header-left,
    .header-actions {
        display: contents;
    }

    .header-left .menu-toggle {
        grid-column: 1;
        justify-self: center;
        padding: 5px;
    }

    .header-left .menu-toggle span {
        width: 22px;
    }

    .header-left .icon-btn:not(.theme-toggle) {
        grid-column: 2;
        justify-self: center;
    }

    .header-left .theme-toggle {
        grid-column: 3;
        justify-self: center;
    }

    .logo-center {
        grid-column: 4;
        min-width: 0;
        justify-content: center;
    }

    .header-actions .favorites-icon {
        grid-column: 5;
    }

    .header-actions .cart-icon {
        grid-column: 6;
    }

    .header-actions .contacts-menu {
        grid-column: 7;
        justify-self: center;
    }

    .header-actions .account-icon {
        grid-column: 8;
    }

    .logo-center :deep(.logo-full) {
        width: min(100%, 150px);
    }

    .icon-btn {
        width: 24px;
        height: 24px;
        justify-self: center;
    }

    .icon-btn svg {
        width: 17px;
        height: 17px;
    }

    .header-left .icon-btn {
        width: 24px;
        height: 24px;
    }

    .header-left .icon-btn svg {
        width: 17px;
        height: 17px;
    }

    .sidebar {
        width: min(360px, calc(100vw - 28px));
        left: max(-360px, calc(-100vw + 28px));
    }

    .sidebar.active {
        left: 0;
    }

    .sidebar-nav {
        padding: 96px 12px calc(24px + env(safe-area-inset-bottom));
    }

    .sidebar-link {
        font-size: 14px;
        padding: 12px 14px;
    }

    .search-container {
        padding: 20px 20px;
    }

    .search-input-wrapper {
        padding: 12px 15px;
    }

    .search-input {
        font-size: 16px;
    }

    .filter-tag {
        padding: 8px 16px;
        font-size: 13px;
    }
}

.catalog-dropdown {
    display: flex;
    flex-direction: column;
}

.catalog-dropdown .sidebar-link {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.catalog-menu {
    display: flex;
    flex-direction: column;
    padding-left: 20px;
    margin-top: 5px;
}

.catalog-group + .catalog-group {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid rgba(0, 0, 0, 0.1);
}

.catalog-group-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px 8px;
}

.catalog-group-title {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #96713b;
}

.catalog-group-all {
    font-size: 12px;
    font-weight: 600;
    color: #999;
    text-decoration: none;
    transition: color 0.2s;
}

.catalog-group-all:hover {
    color: #96713b;
}

.arrow-up::after {
    content: '▲';
    margin-left: 5px;
    font-size: 10px;
}

.arrow-down::after {
    content: '▼';
    margin-left: 5px;
    font-size: 10px;
}

.search-content {
    margin-top: 30px;
    max-height: 70vh;
    overflow-y: auto;
}

.search-all-results {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: fit-content;
    min-height: 46px;
    margin: 18px auto 4px;
    padding: 0 18px;
    border: 1px solid #d5c7ab;
    border-radius: 9px;
    background: #b89a62;
    color: #201b14;
    cursor: pointer;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    transition: background-color 0.2s ease, transform 0.2s ease;
}

.search-all-results:hover {
    background: #c9ad79;
    transform: translateY(-1px);
}

.search-all-results:focus-visible {
    outline: 2px solid #b89a62;
    outline-offset: 3px;
}

.search-results-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}
.search-result-item {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 18px;
    background: #fafafa;
    border-radius: 18px;
    text-decoration: none;
    color: #000;
    transition: all 0.3s;
}
.search-result-item:hover {
    background: #000;
    color: #fff;
    transform: translateY(-6px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
}
.result-img {
    width: 90px;
    height: 110px;
    object-fit: cover;
    border-radius: 14px;
}
.result-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 8px;
}
.result-price {
    font-size: 19px;
    font-weight: 700;
}
.old-price {
    font-size: 15px;
    color: #999;
    text-decoration: line-through;
    margin-left: 10px;
}
.search-loading,
.search-empty {
    text-align: center;
    padding: 60px 20px;
    color: #666;
    font-size: 18px;
}
.suggestions-title {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 16px 0;
    color: #333;
}
</style>
