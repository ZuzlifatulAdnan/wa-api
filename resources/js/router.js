import { createRouter, createWebHistory } from 'vue-router';
import { getToken } from './lib/api';
import { useAuthStore } from './stores/auth';

const routes = [
    { path: '/login', name: 'login', component: () => import('./pages/Login.vue'), meta: { guest: true } },
    { path: '/register', name: 'register', component: () => import('./pages/Register.vue'), meta: { guest: true } },
    {
        path: '/',
        component: () => import('./layouts/AppLayout.vue'),
        meta: { auth: true },
        children: [
            { path: '', name: 'dashboard', component: () => import('./pages/Dashboard.vue') },
            { path: 'devices/:id', name: 'device', component: () => import('./pages/DeviceShow.vue'), props: true },
            { path: 'send', name: 'send', component: () => import('./pages/Send.vue') },
            { path: 'messages', name: 'messages', component: () => import('./pages/Messages.vue') },
            { path: 'users', name: 'users', component: () => import('./pages/Users.vue'), meta: { admin: true } },
            { path: 'settings', name: 'settings', component: () => import('./pages/Settings.vue'), meta: { admin: true } },
            { path: 'docs', name: 'docs', component: () => import('./pages/ApiDocs.vue') },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const authed = !!getToken();
    if (to.meta.auth && !authed) return { name: 'login' };
    if (to.meta.guest && authed) return { name: 'dashboard' };

    // Admin-only pages: make sure we know the role before allowing entry.
    if (to.meta.admin && authed) {
        const auth = useAuthStore();
        if (!auth.user) {
            try {
                await auth.fetchUser();
            } catch (_) {
                // ignore — handled below
            }
        }
        if (!auth.isSuperAdmin) return { name: 'dashboard' };
    }
});

export default router;
