<script setup>
import { ref, watch, onMounted } from 'vue';
import axios from 'axios';
import ShopHeader from '../components/ShopHeader.vue';
import ProductCard from '../components/ProductCard.vue';

const settings = ref(null);
const categories = ref([]);
const products = ref([]);
const filterAttributes = ref([]);
const adminUser = ref(null);
const loading = ref(true);

const activeCategory = ref('');
const searchQuery = ref('');
const sortBy = ref('default');
const priceMin = ref('');
const priceMax = ref('');
const statusFilter = ref('');
const selectedAttrs = ref({});
const mobileFiltersOpen = ref(false);

const loadProducts = async () => {
    loading.value = true;
    try {
        const { data } = await axios.get('/api/public/products', {
            params: {
                category: activeCategory.value || undefined,
                search: searchQuery.value || undefined,
                sort: sortBy.value !== 'default' ? sortBy.value : undefined,
                price_min: priceMin.value || undefined,
                price_max: priceMax.value || undefined,
                status: statusFilter.value || undefined,
                attrs: selectedAttrs.value,
            },
        });
        products.value = data.data;
    } finally {
        loading.value = false;
    }
};

const selectCategory = async (slug) => {
    activeCategory.value = slug;
    selectedAttrs.value = {};
    filterAttributes.value = [];

    if (slug) {
        const { data } = await axios.get(`/api/public/categories/${slug}/filters`);
        filterAttributes.value = data.attributes;
    }
    await loadProducts();
};

const resetFilters = () => {
    priceMin.value = '';
    priceMax.value = '';
    statusFilter.value = '';
    selectedAttrs.value = {};
    searchQuery.value = '';
    loadProducts();
};

let searchTimer = null;
watch(searchQuery, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProducts, 350);
});

watch([sortBy, statusFilter], loadProducts);

onMounted(async () => {
    const [layoutRes, authRes] = await Promise.all([
        axios.get('/api/public/layout'),
        axios.get('/api/auth-check'),
    ]);
    settings.value = layoutRes.data.settings;
    categories.value = layoutRes.data.categories;
    if (authRes.data.authenticated) {
        adminUser.value = authRes.data.user;
    }
    await loadProducts();
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-gray-50">
        <ShopHeader
            :settings="settings"
            :categories="categories"
            :active-category="activeCategory"
            v-model:search-query="searchQuery"
            :admin-user="adminUser"
            @select-category="selectCategory"
        />

        <main class="max-w-7xl w-full mx-auto px-4 py-6 flex-1">
            <!-- Панель управления: кнопка мобильных фильтров и сортировка -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <button @click="mobileFiltersOpen = !mobileFiltersOpen"
                        class="lg:hidden bg-white border border-gray-300 px-4 py-2 rounded-xl text-sm font-medium text-gray-700 cursor-pointer">
                    {{ mobileFiltersOpen ? 'Скрыть фильтры' : 'Фильтры' }}
                </button>

                <div class="text-sm text-gray-500">
                    Найдено товаров: <strong class="text-gray-900">{{ products.length }}</strong>
                </div>

                <select v-model="sortBy"
                        class="bg-white border border-gray-300 rounded-xl px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="default">Сначала актуальные</option>
                    <option value="price_asc">Сначала дешёвые</option>
                    <option value="price_desc">Сначала дорогие</option>
                </select>
            </div>

            <div class="flex flex-col lg:flex-row gap-6">
                <!-- Боковой сайдбар фильтров -->
                <aside :class="mobileFiltersOpen ? 'block' : 'hidden lg:block'"
                       class="w-full lg:w-64 shrink-0 space-y-5 bg-white p-5 rounded-2xl border border-gray-200/80 h-fit">
                    <div>
                        <h3 class="font-semibold text-sm text-gray-900 mb-2">Цена ({{ settings?.currency_symbol || '₸' }})</h3>
                        <div class="flex items-center gap-2">
                            <input v-model="priceMin" type="number" placeholder="От"
                                   class="w-1/2 rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                            <input v-model="priceMax" type="number" placeholder="До"
                                   class="w-1/2 rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <h3 class="font-semibold text-sm text-gray-900 mb-2">Наличие</h3>
                        <select v-model="statusFilter" class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                            <option value="">Все товары</option>
                            <option value="in_stock">В наличии</option>
                            <option value="on_order">Под заказ</option>
                            <option value="sold">Проданные</option>
                        </select>
                    </div>

                    <!-- Динамические фильтры выбранной категории -->
                    <div v-for="attr in filterAttributes" :key="attr.id">
                        <h3 class="font-semibold text-sm text-gray-900 mb-2">
                            {{ attr.name }} <span v-if="attr.unit" class="text-gray-400 font-normal">({{ attr.unit }})</span>
                        </h3>

                        <select v-if="attr.type === 'select'"
                                v-model="selectedAttrs[attr.slug]"
                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                            <option value="">Любой</option>
                            <option v-for="opt in attr.options" :key="opt.id" :value="opt.id">
                                {{ opt.value }}
                            </option>
                        </select>

                        <input v-else-if="attr.type === 'number'"
                               v-model="selectedAttrs[attr.slug]"
                               type="number"
                               placeholder="Например: 16"
                               class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                    </div>

                    <div class="pt-2 flex flex-col gap-2">
                        <button @click="loadProducts"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-xl text-sm font-medium transition cursor-pointer">
                            Применить
                        </button>
                        <button @click="resetFilters"
                                class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 py-2 rounded-xl text-sm transition cursor-pointer">
                            Сбросить
                        </button>
                    </div>
                </aside>

                <!-- Сетка товаров -->
                <div class="flex-1">
                    <div v-if="loading" class="text-center py-16 text-gray-400">
                        Загрузка каталога...
                    </div>

                    <div v-else-if="products.length === 0" class="bg-white rounded-2xl p-12 text-center border border-gray-200/80">
                        <p class="text-gray-600 mb-4">По вашему запросу товаров не найдено.</p>
                        <button @click="resetFilters" class="text-blue-600 hover:underline text-sm font-medium cursor-pointer">
                            Сбросить все фильтры
                        </button>
                    </div>

                    <div v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                        <ProductCard
                            v-for="item in products"
                            :key="item.id"
                            :product="item"
                            :currency="settings?.currency_symbol"
                        />
                    </div>
                </div>
            </div>
        </main>

        <!-- Подвал -->
        <footer class="bg-white border-t border-gray-200 mt-12 py-6">
            <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row justify-between items-center gap-4 text-sm text-gray-500">
                <div>
                    <strong class="text-gray-800">{{ settings?.shop_name || 'Laptop Shop' }}</strong>
                    <p class="text-xs text-gray-400 mt-0.5">{{ settings?.description }}</p>
                </div>
                <div class="flex items-center gap-4">
                    <span v-if="settings?.phone">{{ settings.phone }}</span>
                    <a v-if="!adminUser" href="/admin" class="text-gray-400 hover:text-gray-600 transition">
                        Вход для продавца
                    </a>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>

</style>
