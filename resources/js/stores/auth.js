import { defineStore } from 'pinia';
import api, { getToken, setToken } from '../lib/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: getToken(),
        user: null,
    }),
    getters: {
        isAuthenticated: (s) => !!s.token,
        isSuperAdmin: (s) => !!s.user?.is_super_admin,
        isSubscribed: (s) => !!s.user?.is_subscribed,
        subscriptionEnabled: (s) => !!s.user?.subscription_enabled,
        // Subscription mode is on, user isn't subscribed, and isn't a super admin.
        needsSubscription: (s) =>
            !!s.user?.subscription_enabled && !s.user?.is_subscribed && !s.user?.is_super_admin,
    },
    actions: {
        async login(email, password) {
            const { data } = await api.post('/login', { email, password });
            setToken(data.token);
            this.token = data.token;
            this.user = data.user;
        },
        async register(payload) {
            const { data } = await api.post('/register', payload);
            setToken(data.token);
            this.token = data.token;
            this.user = data.user;
        },
        async fetchUser() {
            const { data } = await api.get('/me');
            this.user = data;
            return data;
        },
        async logout() {
            try {
                await api.post('/logout');
            } catch (_) {
                // ignore
            }
            setToken(null);
            this.token = null;
            this.user = null;
        },
    },
});
