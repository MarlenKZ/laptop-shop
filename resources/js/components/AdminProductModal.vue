<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    open: Boolean,
    product: Object,
    categories: Array,
});

const emit = defineEmits(['close', 'saved']);

const saving = ref(false);
const categoryAttrs = ref([]);
const attrValues = ref({});
const files = ref([]);

const form = ref({
    category_id: '',
    name: '',
    sku: '',
    price: '',
    is_unique: true,
    quantity: 1,
    status: 'in_stock',
    description: '',
});

const loadCategoryAttrs = async (catId) => {
    categoryAttrs.value = [];
    if (!catId) return;
    const cat = props.categories.find((c) => c.id === Number(catId));
    if (!cat) return;
    const { data } = await axios.get('/api/public/categories/' + cat.slug + '/filters');
    categoryAttrs.value = data.attributes || [];
};

watch(() => props.open, async (isOpen) => {
    if (!isOpen) return;
    files.value = [];
    attrValues.value = {};

    if (props.product) {
        form.value = {
            category_id: props.product.category_id,
            name: props.product.name,
            sku: props.product.sku,
            price: Number(props.product.price),
            is_unique: props.product.is_unique,
            quantity: props.product.quantity,
            status: props.product.status,
            description: props.product.description || '',
        };
        await loadCategoryAttrs(props.product.category_id);
        (props.product.attribute_values || []).forEach((av) => {
            attrValues.value[av.attribute_id] = av.attribute_option_id || av.value_number || av.value_string || '';
        });
    } else {
        form.value = {
            category_id: props.categories[0]?.id || '',
            name: '',
            sku: '',
            price: '',
            is_unique: true,
            quantity: 1,
            status: 'in_stock',
            description: '',
        };
        await loadCategoryAttrs(form.value.category_id);
    }
});

const onCategoryChange = async () => {
    attrValues.value = {};
    await loadCategoryAttrs(form.value.category_id);
};

const errorMsg = ref('');

const submit = async () => {
    saving.value = true;
    errorMsg.value = '';
    try {
        const fd = new FormData();
        Object.entries(form.value).forEach(([k, v]) => {
            if (typeof v === 'boolean') fd.append(k, v ? '1' : '0');
            else if (v !== null && v !== '') fd.append(k, v);
        });

        categoryAttrs.value.forEach((attr, idx) => {
            const val = attrValues.value[attr.id];
            if (val === undefined || val === '') return;
            fd.append(`attrs[${idx}][attribute_id]`, attr.id);
            if (attr.type === 'select') fd.append(`attrs[${idx}][attribute_option_id]`, val);
            else if (attr.type === 'number') fd.append(`attrs[${idx}][value_number]`, val);
            else fd.append(`attrs[${idx}][value_string]`, val);
        });

        files.value.forEach((f) => fd.append('images[]', f));

        const url = props.product ? '/api/admin/products/' + props.product.id : '/api/admin/products';
        await axios.post(url, fd, { headers: { 'Content-Type': 'multipart/form-data' } });

        emit('saved');
        emit('close');
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Ошибка при сохранении товара';
    } finally {
        saving.value = false;
    }
};
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 max-h-[90vh] overflow-y-auto space-y-4 shadow-xl">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="font-bold text-lg text-gray-900">
                    {{ product ? 'Редактировать товар' : 'Новый товар' }}
                </h3>
                <button @click="emit('close')" class="text-gray-400 hover:text-gray-700 cursor-pointer">✕</button>
            </div>

            <div v-if="errorMsg" class="p-3 rounded-xl bg-red-50 text-red-700 text-xs border border-red-200">
                {{ errorMsg }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Категория</label>
                        <select v-model="form.category_id" @change="onCategoryChange" required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Статус</label>
                        <select v-model="form.status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="in_stock">В наличии</option>
                            <option value="on_order">Под заказ</option>
                            <option value="sold">Продан</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Название товара</label>
                    <input v-model="form.name" required placeholder="Например: Lenovo ThinkPad T490"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Цена (₸)</label>
                        <input v-model.number="form.price" type="number" min="0" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Кол-во (шт.)</label>
                        <input v-model.number="form.quantity" type="number" min="1" :disabled="form.is_unique"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                            <input v-model="form.is_unique" @change="form.quantity = form.is_unique ? 1 : form.quantity" type="checkbox">
                            <span>В 1 экземпляре (б/у)</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Фотографии</label>
                    <input type="file" multiple accept="image/*" @change="files = Array.from($event.target.files)"
                           class="w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Описание</label>
                    <textarea v-model="form.description" rows="3" placeholder="Состояние, комплектация, размеры или детали..."
                              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                </div>

                <!-- Справочники (появляются только если привязаны к категории) -->
                <div v-if="categoryAttrs.length" class="border-t border-gray-100 pt-3">
                    <div class="text-xs font-semibold text-gray-500 mb-2">Параметры из справочника</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div v-for="attr in categoryAttrs.filter(a => a.type !== 'boolean')" :key="attr.id">
                            <label class="block text-xs text-gray-600 mb-1">
                                {{ attr.name }} <span v-if="attr.unit">({{ attr.unit }})</span>
                            </label>
                            <select v-if="attr.type === 'select'" v-model="attrValues[attr.id]"
                                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                                <option value="">— Не выбрано —</option>
                                <option v-for="opt in attr.options" :key="opt.id" :value="opt.id">{{ opt.value }}</option>
                            </select>
                            <input v-else v-model="attrValues[attr.id]" :type="attr.type === 'number' ? 'number' : 'text'"
                                   class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm cursor-pointer">
                        Отмена
                    </button>
                    <button type="submit" :disabled="saving"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium cursor-pointer">
                        {{ saving ? 'Сохранение...' : 'Сохранить' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped>

</style>
