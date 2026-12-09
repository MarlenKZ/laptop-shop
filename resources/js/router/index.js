import { createRouter, createWebHistory } from 'vue-router';
import HomePage from '../pages/HomePage.vue';
import AdminDashboard from '../pages/AdminDashboard.vue';

const routes = [
    { path: '/', name: 'home', component: HomePage },
    { path: '/admin', name: 'admin.dashboard', component: AdminDashboard },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;
