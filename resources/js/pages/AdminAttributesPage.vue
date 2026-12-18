<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AdminLayout from '../layouts/AdminLayout.vue';

const attributes = ref([]);
const categories = ref([]);
const editingId = ref(null);
const typeLabels = { string: 'Строка', select: 'Список', number: 'Число', boolean: 'Да / Нет' };

const form = ref({
    name: '',
    type: 'select',
    unit: '',
    is_filterable: true,
    sort_order: 0,
    category_ids: [],
    options_text: '',
});

const load = async () => {
    const [attrRes, catRes] = await Promise.all([
        axios.get('/api/admin/attributes'),
        axios.get('/api/admin/categories'),
    ]);
    attributes.value = attrRes.data;
    categories.value = catRes.data;
};

const resetForm = () => {
    editingId.value = null;
    form.value = { name: '', type: 'select', unit: '', is_filterable: true, sort_order: 0, category_ids: [], options_text: '' };
};

const editRow = (attr) => {
    editingId.value = attr.id;
    form.value = {
        name: attr.name,
        type: attr.type,
        unit: attr.unit || '',
        is_filterable: attr.is_filterable,
        sort_order: attr.sort_order,
        category_ids: attr.categories.map((c) => c.id),
        options_text: attr.options.map((o) => o.value).join(', '),
    };
};

const submitForm = async () => {
    if (editingId.value) {
        await axios.put('/api/admin/attributes/' + editingId.value, form.value);
    } else {
        await axios.post('/api/admin/attributes', form.value);
    }
    resetForm();
    await load();
};

const removeRow = async (attr) => {
    if (!confirm('Удалить характеристику «' + attr.name + '»?')) return;
    await axios.delete('/api/admin/attributes/' + attr.id);
    await load();
};

onMounted(load);
</script>

<template>
    <AdminLayout>
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Характеристики и привязка к категориям</h1>

        <form @submit.prevent="submitForm" class="bg-white rounded-2xl p-5 border border-gray-200/80 mb-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Название</label>
                    <input v-model="form.name" required placeholder="Например: Частота ОЗУ" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Тип поля</label>
                    <select v-model="form.type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="select">Список (справочник)</option>
                        <option value="number">Число</option>
                        <option value="string">Строка</option>
                        <option value="boolean">Да / Нет</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Ед. измерения</label>
                    <input v-model="form.unit" placeholder="ГБ, МГц, л.с." class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input v-model="form.is_filterable" type="checkbox" class="rounded">
                        <span>Показывать в фильтре</span>
                    </label>
                </div>
            </div>

            <div v-if="form.type === 'select'">
                <label class="block text-xs font-medium text-gray-600 mb-1">Варианты через запятую</label>
                <input v-model="form.options_text" placeholder="DDR4, DDR5, LPDDR5" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div>
                <div class="text-xs font-medium text-gray-600 mb-1.5">Привязать к категориям</div>
                <div class="flex flex-wrap gap-2">
                    <label v-for="cat in categories" :key="cat.id"
                           class="inline-flex items-center gap-1.5 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 text-xs cursor-pointer">
                        <input v-model="form.category_ids" :value="cat.id" type="checkbox">
                        <span>{{ cat.name }}</span>
                    </label>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg text-sm font-medium cursor-pointer">
                    {{ editingId ? 'Сохранить' : 'Добавить характеристику' }}
                </button>
                <button v-if="editingId" type="button" @click="resetForm" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-600 text-sm cursor-pointer">
                    Отмена
                </button>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-gray-200/80 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Название</th>
                    <th class="px-4 py-3">Тип</th>
                    <th class="px-4 py-3">Категории</th>
                    <th class="px-4 py-3 text-right">Действия</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <tr v-for="attr in attributes" :key="attr.id">
                    <td class="px-4 py-3 font-medium text-gray-900">
                        {{ attr.name }} <span v-if="attr.unit" class="text-gray-400 text-xs">({{ attr.unit }})</span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ typeLabels[attr.type] }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">
                        {{ attr.categories.map((c) => c.name).join(', ') || '—' }}
                    </td>
                    <td class="px-4 py-3 text-right space-x-3">
                        <button @click="editRow(attr)" class="text-blue-600 hover:underline cursor-pointer">Изменить</button>
                        <button @click="removeRow(attr)" class="text-red-600 hover:underline cursor-pointer">Удалить</button>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>

<style scoped>

</style>
