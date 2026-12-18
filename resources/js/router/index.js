import { createRouter, createWebHistory } from 'vue-router';
import HomePage from '../pages/HomePage.vue';
import ProductPage from '../pages/ProductPage.vue';
import CartPage from '../pages/CartPage.vue';
import AdminDashboard from '../pages/AdminDashboard.vue';
import AdminSettingsPage from '../pages/AdminSettingsPage.vue';
import AdminCategoriesPage from '../pages/AdminCategoriesPage.vue';
import AdminAttributesPage from '../pages/AdminAttributesPage.vue';
import AdminProductsPage from '../pages/AdminProductsPage.vue';

const routes = [
    { path: '/', name: 'home', component: HomePage },
    { path: '/product/:slug', name: 'product.show', component: ProductPage },
    { path: '/cart', name: 'cart', component: CartPage },
    { path: '/admin', name: 'admin.dashboard', component: AdminDashboard },
    { path: '/admin/settings', name: 'admin.settings', component: AdminSettingsPage },
    { path: '/admin/categories', name: 'admin.categories', component: AdminCategoriesPage },
    { path: '/admin/attributes', name: 'admin.attributes', component: AdminAttributesPage },
    { path: '/admin/products', name: 'admin.products', component: AdminProductsPage },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;
