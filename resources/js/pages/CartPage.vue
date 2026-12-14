<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { toPng } from 'html-to-image';
import { useCart } from '../composables/useCart';
import ShareReceiptModal from '../components/ShareReceiptModal.vue';

const { items, totalCount, totalPrice, updateQty, removeFromCart, clearCart } = useCart();

const settings = ref(null);
const receiptRef = ref(null);
const shareModalOpen = ref(false);
const generatedImageUrl = ref('');
const sharing = ref(false);

const formatPrice = (val) => Number(val).toLocaleString('ru-RU') + ' ' + (settings.value?.currency_symbol || '₸');

const buildTextSummary = () => {
    const lines = items.value.map(
        (i, idx) => `${idx + 1}. ${i.name} (Арт: ${i.sku}) — ${i.qty} шт. × ${formatPrice(i.price)}`
    );
    return `Заказ из ${settings.value?.shop_name || 'Laptop Shop'}:\n${lines.join('\n')}\nИтого: ${formatPrice(totalPrice.value)}`;
};

const whatsappUrl = computed(() => {
    if (!settings.value?.whatsapp) return '';
    return ['https:/', 'wa.me', settings.value.whatsapp + '?text=' + encodeURIComponent(buildTextSummary())].join('/');
});

const handleShare = async () => {
    if (!receiptRef.value || items.value.length === 0) return;
    sharing.value = true;

    try {
        const dataUrl = await toPng(receiptRef.value, { backgroundColor: '#ffffff', pixelRatio: 2 });
        generatedImageUrl.value = dataUrl;

        const res = await fetch(dataUrl);
        const blob = await res.blob();
        const file = new File([blob], `order-${Date.now()}.png`, { type: 'image/png' });

        if (navigator.canShare && navigator.canShare({ files: [file] })) {
            await navigator.share({
                title: settings.value?.shop_name || 'Список товаров',
                text: buildTextSummary(),
                files: [file],
            });
        } else {
            shareModalOpen.value = true;
        }
    } catch (e) {
        if (e.name !== 'AbortError') shareModalOpen.value = true;
    } finally {
        sharing.value = false;
    }
};

const downloadReceipt = () => {
    const link = document.createElement('a');
    link.download = `check-${Date.now()}.png`;
    link.href = generatedImageUrl.value;
    link.click();
};

onMounted(async () => {
    const { data } = await axios.get('/api/public/layout');
    settings.value = data.settings;
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 flex flex-col justify-between">
        <header class="bg-white shadow-sm">
            <div class="max-w-5xl mx-auto px-4 py-4 flex items-center justify-between">
                <router-link to="/" class="text-xl font-bold text-blue-600">
                    {{ settings?.shop_name || 'Laptop Shop' }}
                </router-link>
                <router-link to="/" class="text-sm text-gray-600 hover:text-blue-600">← Вернуться в каталог</router-link>
            </div>
        </header>

        <main class="max-w-5xl w-full mx-auto px-4 py-8 flex-1">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-gray-900">Корзина ({{ totalCount }})</h1>
                <button v-if="items.length" @click="clearCart" class="text-sm text-red-600 hover:underline cursor-pointer">
                    Очистить корзину
                </button>
            </div>

            <div v-if="items.length === 0" class="bg-white rounded-2xl p-12 text-center border border-gray-200/80">
                <p class="text-gray-600 mb-4">Ваша корзина пока пуста.</p>
                <router-link to="/" class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-xl text-sm font-medium transition">
                    Перейти к выбору товаров
                </router-link>
            </div>

            <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-3">
                    <div v-for="item in items" :key="item.id"
                         class="bg-white rounded-2xl p-4 border border-gray-200/80 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="w-16 h-16 rounded-xl bg-gray-100 shrink-0 overflow-hidden flex items-center justify-center">
                                <img v-if="item.image" :src="'/storage/' + item.image" class="w-full h-full object-cover">
                                <span v-else class="text-[10px] text-gray-400">{{ item.sku }}</span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs text-gray-400">Арт: {{ item.sku }}</div>
                                <router-link :to="'/product/' + item.slug" class="font-semibold text-gray-900 hover:text-blue-600 text-sm block truncate">
                                    {{ item.name }}
                                </router-link>
                                <div class="text-sm font-bold text-gray-800 mt-1">{{ formatPrice(item.price) }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="flex items-center border border-gray-200 rounded-lg">
                                <button @click="updateQty(item.id, -1)" class="px-2.5 py-1 text-gray-600 hover:bg-gray-100 cursor-pointer">−</button>
                                <span class="px-2.5 text-sm font-medium">{{ item.qty }}</span>
                                <button @click="updateQty(item.id, 1)"
                                        :disabled="item.is_unique || item.qty >= item.max_qty"
                                        class="px-2.5 py-1 text-gray-600 hover:bg-gray-100 disabled:opacity-30 cursor-pointer">+</button>
                            </div>
                            <button @click="removeFromCart(item.id)" title="Удалить" class="p-1.5 text-gray-400 hover:text-red-600 cursor-pointer">✕</button>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-gray-200/80 h-fit space-y-4">
                    <h2 class="font-bold text-lg text-gray-900">Итого</h2>
                    <div class="flex justify-between text-sm text-gray-600">
                        <span>Товаров:</span>
                        <span>{{ totalCount }} шт.</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold text-gray-900 border-t border-gray-100 pt-3">
                        <span>К оплате:</span>
                        <span>{{ formatPrice(totalPrice) }}</span>
                    </div>
                    <button @click="handleShare" :disabled="sharing"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 px-4 rounded-xl font-medium text-sm transition cursor-pointer">
                        {{ sharing ? 'Формируем чек...' : 'Поделиться списком (Чек)' }}
                    </button>
                </div>
            </div>

            <!-- Скрытый макет чека для PNG -->
            <div class="fixed -left-[9999px] top-0">
                <div ref="receiptRef" class="w-[420px] bg-white p-6 border border-gray-300 font-sans text-gray-900">
                    <div class="border-b-2 border-dashed border-gray-300 pb-4 mb-4">
                        <div class="text-xl font-bold text-blue-600">{{ settings?.shop_name || 'Laptop Shop' }}</div>
                        <div class="text-xs text-gray-500 mt-1">Предварительный список заказа • {{ new Date().toLocaleDateString('ru-RU') }}</div>
                    </div>
                    <div class="space-y-3 border-b-2 border-dashed border-gray-300 pb-4 mb-4">
                        <div v-for="(item, index) in items" :key="item.id" class="text-sm">
                            <div class="font-semibold">{{ index + 1 }}. {{ item.name }}</div>
                            <div class="flex justify-between text-xs text-gray-600 mt-0.5">
                                <span>Арт: {{ item.sku }} ({{ item.qty }} шт.)</span>
                                <span class="font-bold text-gray-900">{{ formatPrice(item.price * item.qty) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-base font-bold">
                        <span>ИТОГО:</span>
                        <span class="text-blue-600 text-lg">{{ formatPrice(totalPrice) }}</span>
                    </div>
                    <div v-if="settings?.phone" class="text-xs text-gray-500 mt-3 pt-2 border-t border-gray-200">
                        Тел. продавца: {{ settings.phone }}
                    </div>
                </div>
            </div>

            <ShareReceiptModal
                :open="shareModalOpen"
                :image-url="generatedImageUrl"
                :whatsapp-url="whatsappUrl"
                @close="shareModalOpen = false"
                @download="downloadReceipt"
            />
        </main>
    </div>
</template>
