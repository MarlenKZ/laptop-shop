<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AdminLayout from '../layouts/AdminLayout.vue';

const stats = ref(null);
const formatMoney = (val) => Number(val || 0).toLocaleString('ru-RU') + ' ₸';

onMounted(async () => {
    const { data } = await axios.get('/api/admin/stats');
    stats.value = data;
});
</script>

<template>
    <AdminLayout>
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Сводка по магазину</h1>

        <div v-if="stats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-gray-200/80">
                <div class="text-xs text-gray-500">Всего товаров</div>
                <div class="text-2xl font-bold text-gray-900 mt-1">{{ stats.total_products }}</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-gray-200/80">
                <div class="text-xs text-gray-500">В наличии</div>
                <div class="text-2xl font-bold text-emerald-600 mt-1">{{ stats.in_stock }}</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-gray-200/80">
                <div class="text-xs text-gray-500">Под заказ</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ stats.on_order }}</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-gray-200/80">
                <div class="text-xs text-gray-500">Продано (шт.)</div>
                <div class="text-2xl font-bold text-gray-800 mt-1">{{ stats.sold }}</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-gray-200/80">
                <div class="text-xs text-gray-500">Сумма проданных</div>
                <div class="text-2xl font-bold text-blue-600 mt-1">{{ formatMoney(stats.sold_sum) }}</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-gray-200/80">
                <div class="text-xs text-gray-500">Категорий</div>
                <div class="text-2xl font-bold text-gray-900 mt-1">{{ stats.categories_count }}</div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>

</style>
