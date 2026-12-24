import { Notify } from 'quasar';
import { isAxiosError } from 'axios';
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
            path: '/esqueci-senha',
            name: 'forgot-password',
            meta: { guest: true },
            component: () => import('./pages/ForgotPasswordPage.vue'),
        },
        {
            path: '/redefinir-senha/:token',
            name: 'reset-password',
            meta: { guest: true },
            component: () => import('./pages/ResetPasswordPage.vue'),
        },
        {
            path: '/',
            component: MainLayout,
            meta: { requiresAuth: true },
            children: [
                { path: '', name: 'home', component: () => import('./pages/HomePage.vue') },
                { path: 'conta', name: 'account', component: () => import('./pages/AccountPage.vue') },
                {
                    path: 'usuarios',
                    name: 'users',
                    meta: { permission: 'users.index' },
                    component: () => import('./pages/UsersPage.vue'),
                },
                {
                    path: 'cargos',
                    name: 'roles',
                    meta: { requiresAdmin: true },
                    component: () => import('./pages/RolesPage.vue'),
                },
            ],
        },
        { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('./pages/NotFoundPage.vue') },
    ],
});

router.beforeEach(async (to) => {
    const user = await auth.fetchUser();

    if (to.meta.requiresAuth && !user) return { name: 'login' };
    if (to.meta.requiresAdmin && !user?.is_admin) return { name: 'home' };
    if (to.meta.permission && !auth.can(to.meta.permission)) return { name: 'home' };
    if (to.meta.guest && user) return { name: 'home' };
});

// Session expired or revoked. Writes may fail the CSRF check (419) before reaching the
// authentication one (401); the guard's fetchUser() then also renews the CSRF cookie.
window.axios.interceptors.response.use(undefined, (error: unknown) => {
    if (auth.user && isAxiosError(error) && [401, 419].includes(error.response?.status ?? 0)) {
        auth.forget();
        Notify.create({ type: 'warning', message: 'Sua sessão expirou. Entre novamente.' });
        router.push({ name: 'login' });
    }

    return Promise.reject(error);
});

export default router;
