<script setup>
import { useCart } from '../composables/useCart';

const props = defineProps({
    product: Object,
    currency: { type: String, default: '₸' },
});

const { addToCart, isInCart } = useCart();

const formatPrice = (val) => {
    return Number(val).toLocaleString('ru-RU') + ' ' + props.currency;
};

const formatAttrValue = (av) => {
    if (av.option) return av.option.value;
    if (av.value_number !== null) return `${Number(av.value_number)} ${av.attribute?.unit || ''}`.trim();
    if (av.value_boolean !== null) return av.value_boolean ? 'Да' : 'Нет';
    return av.value_string || '';
};
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition flex flex-col justify-between overflow-hidden">
        <div>
            <!-- Фото или заглушка (тоже кликабельно) -->
            <router-link :to="'/product/' + product.slug"
                         class="relative aspect-[4/3] bg-gray-100 flex items-center justify-center overflow-hidden block">
                <img v-if="product.main_image"
                     :src="'/storage/' + product.main_image.path"
                     :alt="product.name"
                     class="w-full h-full object-cover">
                <div v-else class="text-gray-400 text-xs text-center p-4">
                    Нет фото<br>({{ product.sku }})
                </div>

                <!-- Бейдж статуса -->
                <span v-if="product.status === 'in_stock'"
                      class="absolute top-2.5 left-2.5 bg-emerald-600 text-white text-xs font-medium px-2.5 py-1 rounded-full">
                    В наличии
                </span>
                <span v-else-if="product.status === 'on_order'"
                      class="absolute top-2.5 left-2.5 bg-amber-500 text-white text-xs font-medium px-2.5 py-1 rounded-full">
                    Под заказ
                </span>
                <span v-else
                      class="absolute top-2.5 left-2.5 bg-gray-700 text-white text-xs font-medium px-2.5 py-1 rounded-full">
                    Продан
                </span>
            </router-link>

            <!-- Контент карточки -->
            <div class="p-4">
                <div class="flex items-center justify-between text-xs text-gray-400 mb-1">
                    <span>{{ product.category?.name }}</span>
                    <span>Арт: {{ product.sku }}</span>
                </div>

                <router-link :to="'/product/' + product.slug"
                             class="block font-semibold text-gray-900 hover:text-blue-600 text-base leading-snug mb-2 line-clamp-2 transition">
                    {{ product.name }}
                </router-link>

                <!-- Первые 3 характеристики -->
                <ul v-if="product.attribute_values?.length" class="space-y-1 text-xs text-gray-600 mb-3">
                    <li v-for="av in product.attribute_values.slice(0, 3)" :key="av.id" class="flex justify-between gap-2">
                        <span class="text-gray-400">{{ av.attribute?.name }}:</span>
                        <span class="font-medium text-gray-700 text-right">{{ formatAttrValue(av) }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Низ карточки: Цена и кнопки -->
        <div class="p-4 pt-0 mt-auto">
            <div class="text-lg font-bold text-gray-900 mb-3">
                {{ product.is_price_negotiable ? 'Договорная' : formatPrice(product.price) }}
            </div>

            <div class="flex items-center gap-2">
                <button @click="addToCart(product)"
                        :disabled="product.status === 'sold'"
                        :class="product.status === 'sold'
                            ? 'bg-gray-200 text-gray-400 cursor-not-allowed'
                            : isInCart(product.id)
                                ? 'bg-emerald-600 text-white cursor-pointer'
                                : 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer'"
                        class="flex-1 py-2 px-3 rounded-xl text-sm font-medium transition">
                    {{ product.status === 'sold' ? 'Продано' : isInCart(product.id) ? 'В корзине ✓' : 'В корзину' }}
                </button>

                <router-link :to="'/product/' + product.slug"
                             title="Подробнее"
                             class="p-2 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </router-link>
            </div>
        </div>
    </div>
</template>
