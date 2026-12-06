import { ref } from 'vue';

export interface RecentlyViewedProduct {
    id: number;
    title: string;
    price: number | string;
    old_price?: number | string | null;
    image?: string | null;
}

const STORAGE_KEY = 'recently_viewed_products';
const MAX_ITEMS = 10;

const items = ref<RecentlyViewedProduct[]>([]);
let loaded = false;

const load = (): RecentlyViewedProduct[] => {
    if (loaded || typeof localStorage === 'undefined') {
        return items.value;
    }

    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        items.value = saved ? JSON.parse(saved) : [];
    } catch {
        items.value = [];
    }

    loaded = true;
    return items.value;
};

const remember = (product: RecentlyViewedProduct): void => {
    if (typeof localStorage === 'undefined') {
        return;
    }

    const list = load().filter((item) => item.id !== product.id);
    list.unshift({
        id: product.id,
        title: product.title,
        price: product.price,
        old_price: product.old_price ?? null,
        image: product.image ?? null,
    });

    items.value = list.slice(0, MAX_ITEMS);
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items.value));
};

export const useRecentlyViewed = () => ({ items, load, remember });
