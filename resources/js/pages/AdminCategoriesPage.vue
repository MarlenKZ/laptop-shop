<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AdminLayout from '../layouts/AdminLayout.vue';

const categories = ref([]);
const editingId = ref(null);
const errorMsg = ref('');
const form = ref({ name: '', parent_id: '', sort_order: 0, is_active: true });

const load = async () => {
    const { data } = await axios.get('/api/admin/categories');
    categories.value = data;
};

const resetForm = () => {
    editingId.value = null;
    errorMsg.value = '';
    form.value = { name: '', parent_id: '', sort_order: 0, is_active: true };
};

const editRow = (cat) => {
    editingId.value = cat.id;
    errorMsg.value = '';
    form.value = {
        name: cat.name,
        parent_id: cat.parent_id ?? '',
        sort_order: cat.sort_order,
        is_active: cat.is_active,
    };
};

const submitForm = async () => {
    errorMsg.value = '';
    const payload = { ...form.value, parent_id: form.value.parent_id || null };
    try {
        if (editingId.value) {
            await axios.put('/api/admin/categories/' + editingId.value, payload);
        } else {
            await axios.post('/api/admin/categories', payload);
        }
        resetForm();
        await load();
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Ошибка сохранения категории';
    }
};

const removeRow = async (cat) => {
    if (!confirm('Удалить категорию «' + cat.name + '»?')) return;
    errorMsg.value = '';
    try {
        await axios.delete('/api/admin/categories/' + cat.id);
        await load();
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Не удалось удалить категорию';
    }
};

onMounted(load);
</script>

<template>
    <AdminLayout>
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Категории и подкатегории</h1>

        <div v-if="errorMsg" class="mb-4 p-3 rounded-xl bg-red-50 text-red-700 text-sm border border-red-200">
            {{ errorMsg }}
        </div>

        <form @submit.prevent="submitForm" class="bg-white rounded-2xl p-5 border border-gray-200/80 mb-6 grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-600 mb-1">Название</label>
                <input v-model="form.name" required placeholder="Например: Мониторы" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Родительская</label>
                <select v-model="form.parent_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— Верхний уровень —</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id" :disabled="c.id === editingId">
                        {{ c.name }}
                    </option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Порядок</label>
                <input v-model.number="form.sort_order" type="number" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-2 px-3 rounded-lg text-sm font-medium cursor-pointer">
                    {{ editingId ? 'Сохранить' : 'Добавить' }}
                </button>
                <button v-if="editingId" type="button" @click="resetForm" class="px-3 py-2 rounded-lg bg-gray-100 text-gray-600 text-sm cursor-pointer">
                    Отмена
                </button>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-gray-200/80 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Название</th>
                    <th class="px-4 py-3">Родитель</th>
                    <th class="px-4 py-3">Товаров</th>
                    <th class="px-4 py-3">Порядок</th>
                    <th class="px-4 py-3 text-right">Действия</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <tr v-for="cat in categories" :key="cat.id">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ cat.name }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ cat.parent?.name || 'Корень' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ cat.products_count }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ cat.sort_order }}</td>
                    <td class="px-4 py-3 text-right space-x-3">
                        <button @click="editRow(cat)" class="text-blue-600 hover:underline cursor-pointer">Изменить</button>
                        <button @click="removeRow(cat)" class="text-red-600 hover:underline cursor-pointer">Удалить</button>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>

<style scoped>

</style>
