import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export interface CartItem {
    id: number;
    title: string;
    price: number;
    old_price?: number | null;
    image: string;
    quantity: number;
    stock?: number | null;
    variantId?: number | null;
    variantName?: string | null;
    size?: string | null;
    color?: string | null;
}

export const useCartStore = defineStore('cart', () => {
    const items = ref<CartItem[]>([]);

    const load = () => {
        if (typeof localStorage === 'undefined') return;

        const saved = localStorage.getItem('cart');
        if (saved) {
            items.value = JSON.parse(saved);
        }
    };

    const save = () => {
        if (typeof localStorage === 'undefined') return;

        localStorage.setItem('cart', JSON.stringify(items.value));
    };

    const add = (product: {
        id: number;
        title: string;
        price: number;
        old_price?: number | null;
        stock?: number | null;
        images: { url: string; thumbnail_url?: string; is_main: boolean }[];
        variantId?: number | null;
        variantName?: string | null;
        size?: string | null;
        color?: string | null;
    }) => {
        const mainImage = product.images.find(img => img.is_main)?.thumbnail_url || product.images[0]?.thumbnail_url || product.images.find(img => img.is_main)?.url || product.images[0]?.url || '/placeholder.jpg';

        const existing = items.value.find(item => item.id === product.id && item.variantId === (product.variantId ?? null));
        if (existing) {
            if (product.stock !== null && product.stock !== undefined && existing.quantity >= product.stock) {
                return;
            }
            existing.quantity += 1;
        } else {
            if (product.stock !== null && product.stock !== undefined && product.stock < 1) {
                return;
            }
            items.value.push({
                id: product.id,
                title: product.title,
                price: product.price,
                old_price: product.old_price,
                image: mainImage,
                quantity: 1,
                stock: product.stock,
                variantId: product.variantId ?? null,
                variantName: product.variantName ?? null,
                size: product.size ?? null,
                color: product.color ?? null,
            });
        }
        save();
    };

    const remove = (id: number, variantId?: number | null) => {
        items.value = items.value.filter(item => !(item.id === id && item.variantId === (variantId ?? null)));
        save();
    };

    const updateQuantity = (id: number, quantity: number, variantId?: number | null) => {
        if (quantity <= 0) {
            remove(id, variantId);
            return;
        }
        const item = items.value.find(item => item.id === id && item.variantId === (variantId ?? null));
        if (item) {
            const nextQuantity = item.stock === null || item.stock === undefined
                ? quantity
                : Math.min(quantity, Math.floor(item.stock));
            if (nextQuantity < 1) {
                remove(id, variantId);
                return;
            }
            item.quantity = nextQuantity;
            save();
        }
    };

    const refresh = (products: Array<Pick<CartItem, 'id' | 'variantId' | 'variantName' | 'size' | 'color' | 'title' | 'price' | 'old_price' | 'stock' | 'image'>>) => {
        const currentProducts = new Map(products.map(product => [`${product.id}:${product.variantId ?? ''}`, product]));
        items.value = items.value.flatMap(item => {
            const current = currentProducts.get(`${item.id}:${item.variantId ?? ''}`);
            return current ? [{ ...item, ...current }] : [];
        });
        save();
    };

    const clear = () => {
        items.value = [];
        save();
    };

    // ✅ НОВЫЙ МЕТОД - проверка наличия товара в корзине
    const has = (productId: number) => {
        return items.value.some(item => item.id === productId);
    };

    const totalPrice = computed(() => {
        return items.value.reduce((sum, item) => sum + item.price * item.quantity, 0);
    });

    const totalItems = computed(() => {
        return items.value.reduce((sum, item) => sum + item.quantity, 0);
    });

    return {
        items,
        add,
        remove,
        updateQuantity,
        refresh,
        clear,
        has,  // ✅ Экспортируем новый метод
        totalPrice,
        totalItems,
        load,
    };
});
