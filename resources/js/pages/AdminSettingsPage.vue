<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AdminLayout from '../layouts/AdminLayout.vue';

const form = ref({
    shop_name: '',
    description: '',
    currency_symbol: '₸',
    phone: '',
    whatsapp: '',
    telegram: '',
    instagram: '',
    share_message_template: '',
});
const saved = ref(false);

const saveSettings = async () => {
    saved.value = false;
    await axios.put('/api/admin/settings', form.value);
    saved.value = true;
};

onMounted(async () => {
    const { data } = await axios.get('/api/admin/settings');
    Object.assign(form.value, data);
});
</script>

<template>
    <AdminLayout>
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Настройки магазина</h1>

        <form @submit.prevent="saveSettings" class="bg-white rounded-2xl p-6 border border-gray-200/80 max-w-2xl space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Название магазина</label>
                <input v-model="form.shop_name" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Описание в подвале</label>
                <textarea v-model="form.description" rows="2" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Валюта</label>
                    <input v-model="form.currency_symbol" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Телефон</label>
                    <input v-model="form.phone" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp (только цифры, 7700...)</label>
                    <input v-model="form.whatsapp" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Telegram (username)</label>
                    <input v-model="form.telegram" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Шаблон сообщения при отправке</label>
                <input v-model="form.share_message_template" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-medium cursor-pointer">
                    Сохранить настройки
                </button>
                <span v-if="saved" class="text-sm text-emerald-600 font-medium">Сохранено ✓</span>
            </div>
        </form>
    </AdminLayout>
</template>

<style scoped>

</style>
