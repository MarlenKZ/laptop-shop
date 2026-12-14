<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import axios from 'axios';
import { useCart } from '../composables/useCart';
import ProductCard from '../components/ProductCard.vue';

const route = useRoute();
const { addToCart, isInCart } = useCart();

const product = ref(null);
const similar = ref([]);
const settings = ref(null);
const activeImage = ref(null);
const loading = ref(true);

const formatPrice = (val) => Number(val).toLocaleString('ru-RU') + ' ' + (settings.value?.currency_symbol || '₸');

const formatAttrValue = (av) => {
    if (av.option) return av.option.value;
    if (av.value_number !== null) return `${Number(av.value_number)} ${av.attribute?.unit || ''}`.trim();
    if (av.value_boolean !== null) return av.value_boolean ? 'Да' : 'Нет';
    return av.value_string || '';
};

const loadProduct = async () => {
    loading.value = true;
    try {
        const [prodRes, layoutRes] = await Promise.all([
            axios.get(`/api/public/products/${route.params.slug}`),
            axios.get('/api/public/layout'),
        ]);
        product.value = prodRes.data.product;
        similar.value = prodRes.data.similar;
        settings.value = layoutRes.data.settings;
        activeImage.value = product.value.main_image?.path || product.value.images?.[0]?.path || null;
    } finally {
        loading.value = false;
    }
};

watch(() => route.params.slug, loadProduct);
onMounted(loadProduct);
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <header class="bg-white shadow-sm">
            <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
                <router-link to="/" class="text-xl font-bold text-blue-600">
                    {{ settings?.shop_name || 'Laptop Shop' }}
                </router-link>
                <div class="flex items-center gap-4 text-sm">
                    <router-link to="/" class="text-gray-600 hover:text-blue-600">← В каталог</router-link>
                    <router-link to="/cart" class="bg-blue-50 text-blue-600 px-3 py-1.5 rounded-lg font-medium">
                        Корзина
                    </router-link>
                </div>
            </div>
        </header>

        <main v-if="loading" class="max-w-7xl mx-auto px-4 py-16 text-center text-gray-400">
            Загрузка товара...
        </main>

        <main v-else-if="product" class="max-w-7xl mx-auto px-4 py-8">
            <!-- Хлебные крошки -->
            <nav class="text-xs text-gray-500 mb-6 flex items-center gap-2">
                <router-link to="/" class="hover:text-blue-600">Каталог</router-link>
                <span>/</span>
                <span>{{ product.category?.name }}</span>
                <span>/</span>
                <span class="text-gray-800 font-medium">{{ product.name }}</span>
            </nav>

            <div class="bg-white rounded-2xl border border-gray-200/80 p-6 lg:p-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Галерея -->
                <div>
                    <div class="aspect-[4/3] bg-gray-100 rounded-xl overflow-hidden flex items-center justify-center mb-3">
                        <img v-if="activeImage" :src="'/storage/' + activeImage" :alt="product.name" class="w-full h-full object-cover">
                        <span v-else class="text-gray-400 text-sm">Фотография отсутствует ({{ product.sku }})</span>
                    </div>
                    <div v-if="product.images?.length > 1" class="flex gap-2 overflow-x-auto">
                        <button v-for="img in product.images" :key="img.id"
                                @click="activeImage = img.path"
                                :class="activeImage === img.path ? 'ring-2 ring-blue-600' : 'opacity-70 hover:opacity-100'"
                                class="w-16 h-16 rounded-lg overflow-hidden bg-gray-100 shrink-0 cursor-pointer">
                            <img :src="'/storage/' + img.path" class="w-full h-full object-cover">
                        </button>
                    </div>
                </div>

                <!-- Информация о товаре -->
                <div class="flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <span class="text-xs text-gray-400">Артикул: {{ product.sku }}</span>
                            <span v-if="product.status === 'in_stock'" class="bg-emerald-100 text-emerald-700 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                В наличии
                            </span>
                            <span v-else-if="product.status === 'on_order'" class="bg-amber-100 text-amber-700 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                Под заказ
                            </span>
                            <span v-else class="bg-gray-200 text-gray-700 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                Продан
                            </span>
                        </div>

                        <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-4">{{ product.name }}</h1>

                        <div class="text-2xl font-bold text-blue-600 mb-6">
                            {{ product.is_price_negotiable ? 'Цена договорная' : formatPrice(product.price) }}
                        </div>

                        <!-- Кнопки действий -->
                        <div class="flex flex-wrap gap-3 mb-8">
                            <button @click="addToCart(product)"
                                    :disabled="product.status === 'sold'"
                                    :class="product.status === 'sold'
                                        ? 'bg-gray-200 text-gray-400 cursor-not-allowed'
                                        : isInCart(product.id)
                                            ? 'bg-emerald-600 text-white cursor-pointer'
                                            : 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer'"
                                    class="flex-1 min-w-[180px] py-3 px-6 rounded-xl font-medium transition">
                                {{ product.status === 'sold' ? 'Товар продан' : isInCart(product.id) ? 'Добавлено в корзину ✓' : 'Добавить в корзину' }}
                            </button>

                            <a v-if="settings?.whatsapp"
                               :href="`https://wa.me{settings.whatsapp}?text=${encodeURIComponent((settings.share_message_template || '') + ' ' + product.name + ' (Арт: ' + product.sku + ')')}`"
                               target="_blank"
                               class="py-3 px-5 rounded-xl border border-emerald-600 text-emerald-700 hover:bg-emerald-50 font-medium transition">
                                Написать в WhatsApp
                            </a>
                        </div>

                        <!-- Описание -->
                        <div v-if="product.description" class="mb-6">
                            <h2 class="font-semibold text-gray-900 mb-2">Описание</h2>
                            <p class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ product.description }}</p>
                        </div>

                        <!-- Таблица характеристик -->
                        <div v-if="product.attribute_values?.length">
                            <h2 class="font-semibold text-gray-900 mb-3">Характеристики</h2>
                            <dl class="divide-y divide-gray-100 border-t border-b border-gray-100 text-sm">
                                <div v-for="av in product.attribute_values" :key="av.id" class="py-2.5 flex justify-between gap-4">
                                    <dt class="text-gray-500">{{ av.attribute?.name }}</dt>
                                    <dd class="font-medium text-gray-900 text-right">{{ formatAttrValue(av) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Блок Похожие товары -->
            <section v-if="similar.length" class="mt-12">
                <h2 class="text-xl font-bold text-gray-900 mb-5">Похожие товары</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <ProductCard v-for="item in similar" :key="item.id" :product="item" :currency="settings?.currency_symbol" />
                </div>
            </section>
        </main>
    </div>
</template>

<style scoped>

</style>
