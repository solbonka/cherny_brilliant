import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, defineComponent, h, onBeforeUnmount, ref } from 'vue';
import { createPinia } from 'pinia';
import { initializeTheme } from './composables/useAppearance';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const prepareLoadingScreenExit = (): void => {
    const loadingLogo = document.querySelector<HTMLElement>('.site-loading-brandmark');
    const headerLogo = document.querySelector<HTMLElement>('.logo-link .logo-full');

    if (!loadingLogo || !headerLogo || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const loadingBounds = loadingLogo.getBoundingClientRect();
    const headerBounds = headerLogo.getBoundingClientRect();
    const loadingCenterX = loadingBounds.left + loadingBounds.width / 2;
    const loadingCenterY = loadingBounds.top + loadingBounds.height / 2;
    const headerCenterX = headerBounds.left + headerBounds.width / 2;
    const headerCenterY = headerBounds.top + headerBounds.height / 2;
    const translateX = headerCenterX - loadingCenterX;
    const translateY = headerCenterY - loadingCenterY;

    loadingLogo.animate([
        { transform: 'translate3d(0, 0, 0) scale(1)', opacity: 1 },
        { transform: `translate3d(${translateX}px, ${translateY}px, 0) scale(0.16)`, opacity: 0.7 },
    ], {
        duration: 900,
        easing: 'cubic-bezier(0.2, 0.72, 0.22, 1)',
        fill: 'forwards',
    });
};

createInertiaApp({
    title: (title) => (title ? `${title}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const pinia = createPinia();
        const Root = defineComponent({
            setup() {
                const hasLoadingPreview = import.meta.env.DEV
                    && new URLSearchParams(window.location.search).get('loading-preview') === '1';
                const isLoading = ref(hasLoadingPreview);
                const isLeaving = ref(false);
                let activeVisits = 0;
                let showTimer: number | undefined;
                let hideTimer: number | undefined;
                let previewTimer: number | undefined;

                if (hasLoadingPreview) {
                    previewTimer = window.setTimeout(() => {
                        prepareLoadingScreenExit();
                        isLeaving.value = true;
                        hideTimer = window.setTimeout(() => {
                            isLoading.value = false;
                            isLeaving.value = false;
                        }, 900);
                    }, 1400);
                }

                const removeStartListener = router.on('start', () => {
                    activeVisits += 1;
                    window.clearTimeout(showTimer);
                    window.clearTimeout(hideTimer);
                    isLeaving.value = false;

                    showTimer = window.setTimeout(() => {
                        if (activeVisits > 0) {
                            isLoading.value = true;
                        }
                    }, 220);
                });

                const removeFinishListener = router.on('finish', () => {
                    activeVisits = Math.max(0, activeVisits - 1);

                    if (activeVisits > 0) {
                        return;
                    }

                    window.clearTimeout(showTimer);

                    if (isLoading.value) {
                        prepareLoadingScreenExit();
                        isLeaving.value = true;
                        hideTimer = window.setTimeout(() => {
                            isLoading.value = false;
                            isLeaving.value = false;
                        }, 900);
                    }
                });

                onBeforeUnmount(() => {
                    removeStartListener();
                    removeFinishListener();
                    window.clearTimeout(showTimer);
                    window.clearTimeout(hideTimer);
                    window.clearTimeout(previewTimer);
                });

                return () => h('div', [
                    h(App, props),
                    isLoading.value
                        ? h('div', {
                            class: [
                                'site-loading-screen',
                                'site-loading-screen--navigation',
                                isLeaving.value && 'is-hiding',
                            ],
                            role: 'status',
                            'aria-live': 'polite',
                        }, [
                            h('div', { class: 'site-loading-content' }, [
                                h('div', { class: 'site-loading-brandmark' }, [
                                    h('img', {
                                        class: 'site-loading-symbol',
                                        src: '/app/logo_diamond.png',
                                        alt: '',
                                        draggable: 'false',
                                    }),
                                    h('img', {
                                        class: 'site-loading-logo',
                                        src: '/app/logo.png',
                                        alt: 'Чёрный бриллиант',
                                        draggable: 'false',
                                    }),
                                ]),
                                h('span', {
                                    class: 'site-loading-indicator',
                                    'aria-hidden': 'true',
                                }),
                                h('span', { class: 'site-loading-caption' }, 'Загружаем страницу'),
                            ]),
                        ])
                        : null,
                ]);
            },
        });

        createApp(Root)
            .use(plugin)
            .use(pinia)
            .mount(el);

        const initialLoadingScreen = document.getElementById('site-loading-screen');

        if (initialLoadingScreen) {
            window.requestAnimationFrame(() => {
                prepareLoadingScreenExit();
                initialLoadingScreen.classList.add('is-hiding');
                window.setTimeout(() => initialLoadingScreen.remove(), 900);
            });
        }
    },
    progress: false,
});

// This will set light / dark mode on page load...
initializeTheme();
