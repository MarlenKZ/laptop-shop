import { ref, computed, watch } from 'vue';

const STORAGE_KEY = 'laptop_shop_cart_v1';
const items = ref(JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]'));

watch(items, (newVal) => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(newVal));
}, { deep: true });

export function useCart() {
    const totalCount = computed(() =>
        items.value.reduce((sum, item) => sum + item.qty, 0)
    );

    const totalPrice = computed(() =>
        items.value.reduce((sum, item) => sum + Number(item.price) * item.qty, 0)
    );

    const addToCart = (product) => {
        if (product.status === 'sold') return;

        const existing = items.value.find((i) => i.id === product.id);
        if (existing) {
            if (!product.is_unique && existing.qty < product.quantity) {
                existing.qty += 1;
            }
            return;
        }

        items.value.push({
            id: product.id,
            sku: product.sku,
            name: product.name,
            slug: product.slug,
            price: Number(product.price),
            is_price_negotiable: product.is_price_negotiable,
            is_unique: product.is_unique,
            max_qty: product.quantity,
            image: product.main_image?.path || null,
            qty: 1,
        });
    };

    const updateQty = (productId, delta) => {
        const item = items.value.find((i) => i.id === productId);
        if (!item) return;

        const nextQty = item.qty + delta;
        if (nextQty >= 1 && (!item.is_unique && nextQty <= item.max_qty)) {
            item.qty = nextQty;
        }
    };

    const removeFromCart = (productId) => {
        items.value = items.value.filter((i) => i.id !== productId);
    };

    const clearCart = () => {
        items.value = [];
    };

    const isInCart = (productId) => {
        return items.value.some((i) => i.id === productId);
    };

    return {
        items,
        totalCount,
        totalPrice,
        addToCart,
        updateQty,
        removeFromCart,
        clearCart,
        isInCart,
    };
}
