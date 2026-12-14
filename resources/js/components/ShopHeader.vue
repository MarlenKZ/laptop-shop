<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { useCart } from '../composables/useCart';

const props = defineProps({
    settings: Object,
    categories: Array,
    activeCategory: String,
    searchQuery: String,
    adminUser: Object,
});

const emit = defineEmits(['select-category', 'update:searchQuery']);
const { totalCount } = useCart();
const mobileMenuOpen = ref(false);

const logout = async () => {
    await axios.post('/logout');
    window.location.href = '/';
};

const chooseCategory = (slug) => {
    emit('select-category', slug);
    mobileMenuOpen.value = false;
};
</script>

<template>
    <header class="bg-white shadow-sm sticky top-0 z-30">
        <!-- Верхняя полоска только для авторизованного администратора -->
        <div v-if="adminUser" class="bg-slate-900 text-white text-xs py-2 px-4">
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
                <span>Вы вошли как: <strong>{{ adminUser.name }}</strong> (Администратор)</span>
                <div class="flex items-center gap-4">
                    <a href="/admin" class="text-blue-300 hover:text-white underline">Перейти в админ-панель</a>
                    <button @click="logout" class="bg-red-600 hover:bg-red-700 px-2.5 py-1 rounded text-white cursor-pointer">
                        Выйти
                    </button>
                </div>
            </div>
        </div>

        <!-- Основная шапка -->
        <div class="max-w-7xl mx-auto px-4 py-3.5 flex items-center justify-between gap-4">
            <!-- Левая часть: Бургер (мобилка) + Логотип -->
            <div class="flex items-center gap-3">
                <button @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100 cursor-pointer"
                        aria-label="Меню">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <button @click="chooseCategory('')" class="text-xl font-bold text-blue-600 tracking-tight cursor-pointer">
                    {{ settings?.shop_name || 'Laptop Shop' }}
                </button>
            </div>

            <!-- Центр (ПК): Горизонтальное меню категорий -->
            <nav class="hidden lg:flex items-center gap-1">
                <button @click="chooseCategory('')"
                        :class="!activeCategory ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100'"
                        class="px-3 py-2 rounded-lg text-sm font-medium transition cursor-pointer">
                    Все товары
                </button>

                <div v-for="cat in categories" :key="cat.id" class="relative group">
                    <button @click="chooseCategory(cat.slug)"
                            :class="activeCategory === cat.slug ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-100'"
                            class="px-3 py-2 rounded-lg text-sm font-medium transition flex items-center gap-1 cursor-pointer">
                        <span>{{ cat.name }}</span>
                        <span v-if="cat.children?.length" class="text-xs text-gray-400">▾</span>
                    </button>

                    <!-- Выпадающие подкатегории на ПК -->
                    <div v-if="cat.children?.length"
                         class="hidden group-hover:block absolute left-0 top-full pt-1 w-56 z-40">
                        <div class="bg-white rounded-xl shadow-lg border border-gray-100 py-1.5">
                            <button v-for="sub in cat.children" :key="sub.id"
                                    @click="chooseCategory(sub.slug)"
                                    :class="activeCategory === sub.slug ? 'bg-blue-50 text-blue-600 font-medium' : 'text-gray-700 hover:bg-gray-50'"
                                    class="w-full text-left px-4 py-2 text-sm transition cursor-pointer">
                                {{ sub.name }}
                            </button>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Правая часть: Поиск (ПК) + Корзина -->
            <div class="flex items-center gap-3">
                <input :value="searchQuery"
                       @input="emit('update:searchQuery', $event.target.value)"
                       type="text"
                       placeholder="Поиск по названию или SKU..."
                       class="hidden sm:block w-56 xl:w-64 rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

                <router-link to="/cart"
                             class="relative p-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span v-if="totalCount > 0"
                          class="absolute -top-1 -right-1 bg-red-600 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center font-bold">
                        {{ totalCount }}
                    </span>
                </router-link>
            </div>
        </div>

        <!-- Поиск на мобильном экране -->
        <div class="sm:hidden px-4 pb-3">
            <input :value="searchQuery"
                   @input="emit('update:searchQuery', $event.target.value)"
                   type="text"
                   placeholder="Поиск по названию или SKU..."
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <!-- Мобильное бургер-меню -->
        <div v-if="mobileMenuOpen" class="lg:hidden border-t border-gray-100 bg-white px-4 py-3 space-y-2">
            <button @click="chooseCategory('')"
                    class="block w-full text-left py-2 px-3 rounded-lg font-medium text-sm"
                    :class="!activeCategory ? 'bg-blue-50 text-blue-600' : 'text-gray-700'">
                Все товары
            </button>
            <div v-for="cat in categories" :key="cat.id" class="space-y-1">
                <button @click="chooseCategory(cat.slug)"
                        class="block w-full text-left py-2 px-3 rounded-lg font-semibold text-sm"
                        :class="activeCategory === cat.slug ? 'bg-blue-50 text-blue-600' : 'text-gray-800'">
                    {{ cat.name }}
                </button>
                <button v-for="sub in cat.children" :key="sub.id"
                        @click="chooseCategory(sub.slug)"
                        class="block w-full text-left py-1.5 pl-7 pr-3 rounded-lg text-sm"
                        :class="activeCategory === sub.slug ? 'text-blue-600 font-medium' : 'text-gray-600'">
                    — {{ sub.name }}
                </button>
            </div>
        </div>
    </header>
</template>
