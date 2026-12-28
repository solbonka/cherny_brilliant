<!-- resources/js/Layouts/DefaultLayout.vue -->
<template>
    <div class="black-diamond-site">
        <MainHeader />

        <!-- Основной контент страницы -->
        <main>
            <slot />
        </main>

        <nav class="mobile-tab-bar" aria-label="Основная навигация">
            <Link href="/" class="mobile-tab" :class="{ active: isActive('/') }" aria-label="Главная">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                <span>Главная</span>
            </Link>
            <Link href="/catalog" class="mobile-tab" :class="{ active: isActive('/catalog') }" aria-label="Каталог">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.7"/><rect x="14" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.7"/><rect x="3" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.7"/><rect x="14" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.7"/></svg>
                <span>Каталог</span>
            </Link>
            <Link href="/favorites" class="mobile-tab" :class="{ active: isActive('/favorites') }" aria-label="Избранное">
                <span class="mobile-tab-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.1a4.8 4.8 0 0 1 8.8 2.7Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg><span v-if="favoritesStore.count" class="mobile-tab-badge">{{ favoritesStore.count }}</span></span>
                <span>Избранное</span>
            </Link>
            <Link href="/cart" class="mobile-tab" :class="{ active: isActive('/cart') }" aria-label="Корзина">
                <span class="mobile-tab-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.2 11h10.9l2-8H6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="19" r="1.4" fill="currentColor"/><circle cx="17" cy="19" r="1.4" fill="currentColor"/></svg><span v-if="cartStore.totalItems" class="mobile-tab-badge">{{ cartStore.totalItems }}</span></span>
                <span>Корзина</span>
            </Link>
            <Link :href="profileHref" class="mobile-tab" :class="{ active: isActive('/account') || isActive('/login') }" aria-label="Профиль">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/><path d="M4 21c0-4 3.2-7 8-7s8 3 8 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <span>Профиль</span>
            </Link>
        </nav>

        <!-- Footer -->
        <footer>
            <p>&copy; {{ currentYear }} «Чёрный бриллиант», Улан-Удэ</p>
        </footer>
    </div>
</template>

<script setup lang="ts">
import MainHeader from '@/pages/main/MainHeader.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCartStore } from '@/stores/cart';
import { useFavoritesStore } from '@/stores/favorites';

const currentYear = new Date().getFullYear();
const page = usePage();
const cartStore = useCartStore();
const favoritesStore = useFavoritesStore();
const profileHref = computed(() => page.props.auth?.user ? '/account' : '/login');
const isActive = (path: string) => path === '/' ? page.url === '/' || page.url.startsWith('/?') : page.url.startsWith(path);
</script>

<style scoped>
.black-diamond-site {
    font-family: 'Montserrat', 'Instrument Sans', 'Segoe UI', sans-serif;
    background: #faf9f6;
    color: #211d19;
    overflow-x: clip;
    line-height: 1.55;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

.mobile-tab-bar {
    display: none;
}

main {
    flex: 1; /* чтобы футер всегда был внизу */
}

/* Footer */
footer {
    background: #211d19;
    color: #c5beb4;
    padding: 30px 24px;
    text-align: center;
    font-size: 13px;
    letter-spacing: 0.04em;
    margin-top: auto;
}

@media (max-width: 768px) {
    main {
        padding-bottom: calc(76px + env(safe-area-inset-bottom));
    }

    .mobile-tab-bar {
        position: fixed;
        z-index: 1100;
        right: 0;
        bottom: 0;
        left: 0;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        min-height: 66px;
        padding: 7px 8px calc(7px + env(safe-area-inset-bottom));
        border-top: 1px solid rgba(215, 188, 140, 0.18);
        background: rgba(31, 27, 23, 0.96);
        color: #bdb5a8;
        backdrop-filter: blur(18px);
        box-shadow: 0 -8px 26px rgba(20, 16, 12, 0.12);
    }

    .mobile-tab {
        display: flex;
        min-width: 0;
        min-height: 48px;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        border-radius: 12px;
        color: inherit;
        font-size: 10px;
        font-weight: 600;
        line-height: 1.15;
        text-decoration: none;
        -webkit-tap-highlight-color: transparent;
    }

    .mobile-tab > svg,
    .mobile-tab-icon > svg {
        width: 21px;
        height: 21px;
    }

    .mobile-tab.active {
        color: #d7bc8c;
    }

    .mobile-tab.active > svg,
    .mobile-tab.active .mobile-tab-icon > svg {
        filter: drop-shadow(0 0 5px rgba(215, 188, 140, 0.25));
    }

    .mobile-tab-icon {
        position: relative;
        display: grid;
        place-items: center;
    }

    .mobile-tab-badge {
        position: absolute;
        top: -5px;
        right: -9px;
        display: grid;
        min-width: 16px;
        height: 16px;
        padding: 0 4px;
        place-items: center;
        border: 1.5px solid #211d19;
        border-radius: 999px;
        background: #d7bc8c;
        color: #211d19;
        font-size: 9px;
        font-weight: 800;
    }

    footer {
        padding: 20px 16px calc(86px + env(safe-area-inset-bottom));
        font-size: 11px;
    }
}
</style>
