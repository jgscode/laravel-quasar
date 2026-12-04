import { createRouter, createWebHistory } from 'vue-router';
import MainLayout from './layouts/MainLayout.vue';
import { auth } from './stores/auth';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/login',
            name: 'login',
            meta: { guest: true },
            component: () => import('./pages/LoginPage.vue'),
        },
        {
            path: '/',
            component: MainLayout,
            meta: { requiresAuth: true },
            children: [
                { path: '', name: 'home', component: () => import('./pages/HomePage.vue') },
                { path: 'conta', name: 'account', component: () => import('./pages/AccountPage.vue') },
            ],
        },
        { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('./pages/NotFoundPage.vue') },
    ],
});

router.beforeEach(async (to) => {
    const user = await auth.fetchUser();

    if (to.meta.requiresAuth && !user) return { name: 'login' };
    if (to.meta.guest && user) return { name: 'home' };
});

export default router;
