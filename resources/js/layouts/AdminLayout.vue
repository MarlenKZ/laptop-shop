<script setup>
import axios from 'axios';

const logout = async () => {
    await axios.post('/logout');
    window.location.href = '/';
};
</script>

<template>
    <div class="min-h-screen bg-slate-100 flex flex-col">
        <header class="bg-slate-900 text-white">
            <div class="max-w-7xl mx-auto px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-base mr-3">Админ-панель</span>
                    <router-link to="/admin" active-class="bg-slate-700 text-white"
                                 class="px-3 py-1.5 rounded-lg text-sm text-slate-300 hover:bg-slate-800">
                        Дашборд
                    </router-link>
                    <router-link to="/admin/products" active-class="bg-slate-700 text-white"
                                 class="px-3 py-1.5 rounded-lg text-sm text-slate-300 hover:bg-slate-800">
                        Товары
                    </router-link>
                    <router-link to="/admin/categories" active-class="bg-slate-700 text-white"
                                 class="px-3 py-1.5 rounded-lg text-sm text-slate-300 hover:bg-slate-800">
                        Категории
                    </router-link>
                    <router-link to="/admin/settings" active-class="bg-slate-700 text-white"
                                 class="px-3 py-1.5 rounded-lg text-sm text-slate-300 hover:bg-slate-800">
                        Настройки магазина
                    </router-link>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <a href="/" class="text-slate-300 hover:text-white">На витрину</a>
                    <button @click="logout"
                            class="bg-red-600 hover:bg-red-700 px-3 py-1.5 rounded-lg text-white cursor-pointer">
                        Выйти
                    </button>
                </div>
            </div>
        </header>

        <main class="max-w-7xl w-full mx-auto px-4 py-8 flex-1">
            <slot />
        </main>
    </div>
</template>

<style scoped>

</style>
