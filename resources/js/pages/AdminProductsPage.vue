<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AdminLayout from '../layouts/AdminLayout.vue';
import AdminProductModal from '../components/AdminProductModal.vue';

const products = ref([]);
const categories = ref([]);
const activeTab = ref(''); // '' = все, 'sold' = журнал проданных
const search = ref('');
const modalOpen = ref(false);
const editingProduct = ref(null);

const formatPrice = (val) => Number(val).toLocaleString('ru-RU') + ' ₸';

const load = async () => {
    const [prodRes, catRes] = await Promise.all([
        axios.get('/api/admin/products', {
            params: { status: activeTab.value || undefined, search: search.value || undefined },
        }),
        axios.get('/api/admin/categories'),
    ]);
    products.value = prodRes.data;
    categories.value = catRes.data;
};

const openCreate = () => {
    editingProduct.value = null;
    modalOpen.value = true;
};

const openEdit = (item) => {
    editingProduct.value = item;
    modalOpen.value = true;
};

const changeStatus = async (item, status) => {
    await axios.patch('/api/admin/products/' + item.id + '/status', { status });
    await load();
};

const duplicateItem = async (item) => {
    await axios.post('/api/admin/products/' + item.id + '/duplicate');
    await load();
};

const deleteItem = async (item) => {
    if (!confirm('Удалить товар «' + item.name + '»?')) return;
    await axios.delete('/api/admin/products/' + item.id);
    await load();
};

onMounted(load);
</script>

<template>
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Управление товарами</h1>
            <button @click="openCreate"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium cursor-pointer">
                + Добавить товар
            </button>
        </div>

        <!-- Вкладки: Все товары / Журнал проданных -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex gap-2">
                <button @click="activeTab = ''; load()"
                        :class="activeTab === '' ? 'bg-slate-900 text-white' : 'bg-white text-gray-700'"
                        class="px-4 py-2 rounded-xl text-sm font-medium border border-gray-200 cursor-pointer">
                    Все товары
                </button>
                <button @click="activeTab = 'sold'; load()"
                        :class="activeTab === 'sold' ? 'bg-slate-900 text-white' : 'bg-white text-gray-700'"
                        class="px-4 py-2 rounded-xl text-sm font-medium border border-gray-200 cursor-pointer">
                    Проданные (Журнал)
                </button>
            </div>

            <input v-model="search" @input="load" placeholder="Поиск по названию или SKU..."
                   class="w-full sm:w-64 rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm">
        </div>

        <div class="bg-white rounded-2xl border border-gray-200/80 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Фото / SKU</th>
                    <th class="px-4 py-3">Название</th>
                    <th class="px-4 py-3">Категория</th>
                    <th class="px-4 py-3">Цена</th>
                    <th class="px-4 py-3">Статус</th>
                    <th class="px-4 py-3 text-right">Действия</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <tr v-for="item in products" :key="item.id">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <img v-if="item.main_image" :src="'/storage/' + item.main_image.path"
                                 class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                            <span class="text-xs text-gray-500 font-mono">{{ item.sku }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ item.name }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ item.category?.name }}</td>
                    <td class="px-4 py-3 font-semibold text-gray-900">{{ formatPrice(item.price) }}</td>
                    <td class="px-4 py-3">
                        <select :value="item.status" @change="changeStatus(item, $event.target.value)"
                                class="rounded-lg border border-gray-200 px-2 py-1 text-xs bg-gray-50">
                            <option value="in_stock">В наличии</option>
                            <option value="on_order">Под заказ</option>
                            <option value="sold">Продан</option>
                        </select>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                        <button @click="duplicateItem(item)" title="Дублировать" class="text-gray-600 hover:underline cursor-pointer">
                            Копия
                        </button>
                        <button @click="openEdit(item)" class="text-blue-600 hover:underline cursor-pointer">
                            Изменить
                        </button>
                        <button @click="deleteItem(item)" class="text-red-600 hover:underline cursor-pointer">
                            Удалить
                        </button>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>

        <AdminProductModal
            :open="modalOpen"
            :product="editingProduct"
            :categories="categories"
            @close="modalOpen = false"
            @saved="load"
        />
    </AdminLayout>
</template>

<style scoped>

</style>
