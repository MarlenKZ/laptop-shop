<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const user = ref(null);

onMounted(async () => {
    const { data } = await axios.get('/api/auth-check');
    user.value = data.user;
});

const logout = async () => {
    await axios.post('/logout');
    window.location.href = '/';
};
</script>

<template>
    <div class="min-h-screen bg-slate-100">
        <header class="bg-slate-900 text-white">
            <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
                <span class="font-bold text-lg">Админ-панель Laptop Shop</span>
                <div class="flex items-center gap-4">
                    <a href="/" class="text-sm text-slate-300 hover:text-white">На витрину</a>
                    <button @click="logout"
                            class="bg-red-600 hover:bg-red-700 text-sm px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Выйти
                    </button>
                </div>
            </div>
        </header>

        <main class="max-w-4xl mx-auto px-4 py-12">
            <div class="bg-white rounded-2xl shadow-sm p-8">
                <h1 class="text-2xl font-bold text-gray-900 mb-2">
                    Сәлем, {{ user?.name || 'Администратор' }}!
                </h1>
                <p class="text-gray-600">
                    Вы успешно вошли в панель управления магазином через Laravel Fortify.
                </p>
            </div>
        </main>
    </div>
</template>

<style scoped>

</style>
