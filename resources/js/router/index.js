import { createRouter, createWebHistory } from 'vue-router';
import HomePage from '../pages/HomePage.vue';
import ProductPage from '../pages/ProductPage.vue';
import CartPage from '../pages/CartPage.vue';
import AdminDashboard from '../pages/AdminDashboard.vue';

const routes = [
    { path: '/', name: 'home', component: HomePage },
    { path: '/product/:slug', name: 'product.show', component: ProductPage },
    { path: '/cart', name: 'cart', component: CartPage },
    { path: '/admin', name: 'admin.dashboard', component: AdminDashboard },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;
