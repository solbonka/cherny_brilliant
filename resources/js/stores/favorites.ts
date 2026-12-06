import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export const useFavoritesStore = defineStore('favorites', () => {
    const items = ref<number[]>([]);
    const accountConnected = ref(false);
    let syncTimer: number | undefined;

    const count = computed(() => items.value.length);

    const load = () => {
        if (typeof localStorage === 'undefined') return;

        const saved = localStorage.getItem('favorites');
        items.value = saved ? JSON.parse(saved) : [];
    };

    const save = () => {
        if (typeof localStorage === 'undefined') return;

        localStorage.setItem('favorites', JSON.stringify(items.value));
    };

    const syncToAccount = () => {
        if (!accountConnected.value || typeof window === 'undefined' || typeof document === 'undefined') return;
        if (syncTimer) window.clearTimeout(syncTimer);
        syncTimer = window.setTimeout(async () => {
            const xsrf = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.split('=').slice(1).join('=');
            await fetch('/account/favorites', {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-XSRF-TOKEN': xsrf ? decodeURIComponent(xsrf) : '',
                },
                body: JSON.stringify({ product_ids: items.value }),
            }).catch(() => undefined);
        }, 250);
    };

    const connectAccount = (userId: number, serverIds: number[]) => {
        if (typeof localStorage === 'undefined') return;

        load();
        const savedOwner = localStorage.getItem('favorite_account_id');
        if (savedOwner && Number(savedOwner) !== userId) {
            items.value = [...new Set(serverIds)];
        } else {
            items.value = [...new Set([...items.value, ...serverIds])];
        }
        accountConnected.value = true;
        localStorage.setItem('favorite_account_id', String(userId));
        save();
        syncToAccount();
    };

    const disconnectAccount = () => {
        if (typeof localStorage === 'undefined') {
            accountConnected.value = false;
            return;
        }

        if (accountConnected.value || localStorage.getItem('favorite_account_id')) {
            items.value = [];
            localStorage.removeItem('favorites');
            localStorage.removeItem('favorite_account_id');
        }
        accountConnected.value = false;
    };

    const toggle = (id: number) => {
        if (items.value.includes(id)) {
            items.value = items.value.filter(i => i !== id);
        } else {
            items.value.push(id);
        }
        save();
        syncToAccount();
    };

    // Ловим изменения в localStorage из других вкладках
    if (typeof window !== 'undefined') {
        window.addEventListener('storage', (event) => {
            if (event.key === 'favorites') load();
        });
    }

    return { items, count, load, toggle, connectAccount, disconnectAccount };
});
