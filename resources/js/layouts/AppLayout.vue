<template>
    <div class="flex h-full">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-30 w-64 transform bg-slate-900 text-slate-300 transition-transform lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center gap-2 border-b border-slate-800 px-6">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-emerald-500 text-white">
                    <img v-if="branding.logo" :src="branding.logo" alt="logo" class="h-full w-full object-contain" />
                    <svg v-else class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.7 14.9L2 22l5.3-1.4A10 10 0 1 0 12 2Zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20Zm4.4-5.6c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.2-.4.2-.4.6-1.2.1-.2 0-.3 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3c-.3.3-.9.9-.9 2.1s.9 2.5 1 2.6 1.8 2.8 4.3 3.9c1.6.7 2.2.7 3 .6.5 0 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1Z"/></svg>
                </div>
                <span class="truncate text-lg font-semibold text-white">{{ branding.name }}</span>
            </div>

            <nav class="space-y-1 px-3 py-4">
                <router-link
                    v-for="item in nav"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-slate-800 hover:text-white"
                    :class="isActive(item.name) ? 'bg-slate-800 text-white' : ''"
                    @click="sidebarOpen = false"
                >
                    <span v-html="item.icon" class="h-5 w-5"></span>
                    {{ item.label }}
                </router-link>
            </nav>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-20 bg-black/40 lg:hidden" @click="sidebarOpen = false"></div>

        <!-- Main -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 lg:px-6">
                <button class="text-slate-500 lg:hidden" @click="sidebarOpen = true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-base font-semibold text-slate-700">{{ title }}</h1>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-slate-500 sm:block">{{ auth.user?.name }}</span>
                    <button
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        @click="doLogout"
                    >
                        Keluar
                    </button>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-4 lg:p-8">
                <div v-if="auth.needsSubscription" class="mx-auto mb-4 max-w-5xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    ⚠️ Langganan kamu tidak aktif. Pengiriman pesan dinonaktifkan sampai langganan diaktifkan oleh admin.
                </div>
                <router-view />
            </main>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useBrandingStore } from '../stores/branding';

const auth = useAuthStore();
const branding = useBrandingStore();
const route = useRoute();
const router = useRouter();
const sidebarOpen = ref(false);

const baseNav = [
    { name: 'dashboard', label: 'Dashboard', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>' },
    { name: 'send', label: 'Kirim Pesan', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>' },
    { name: 'messages', label: 'Riwayat Pesan', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.9 9.9 0 01-4-.8L3 20l1.3-3.5A7.6 7.6 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>' },
    { name: 'docs', label: 'API Docs', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>' },
];

const adminNav = [
    { name: 'users', label: 'Manajemen User', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6 0a3 3 0 10-3-3"/></svg>' },
    { name: 'settings', label: 'Pengaturan', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a2 2 0 013.4 0l.6 1a2 2 0 002 .9l1.1-.1a2 2 0 011.9 3l-.5 1a2 2 0 000 2.1l.5 1a2 2 0 01-1.9 3l-1.1-.1a2 2 0 00-2 .9l-.6 1a2 2 0 01-3.4 0l-.6-1a2 2 0 00-2-.9l-1.1.1a2 2 0 01-1.9-3l.5-1a2 2 0 000-2.1l-.5-1a2 2 0 011.9-3l1.1.1a2 2 0 002-.9zM12 15a3 3 0 100-6 3 3 0 000 6z"/></svg>' },
];

const nav = computed(() => (auth.isSuperAdmin ? [...baseNav, ...adminNav] : baseNav));

const titles = {
    dashboard: 'Dashboard',
    device: 'Detail Device',
    send: 'Kirim Pesan',
    messages: 'Riwayat Pesan',
    users: 'Manajemen User',
    settings: 'Pengaturan',
    docs: 'Dokumentasi API',
};
const title = computed(() => titles[route.name] ?? branding.name);

const isActive = (name) => route.name === name || (name === 'dashboard' && route.name === 'device');

onMounted(() => {
    auth.fetchUser().catch(() => {});
});

async function doLogout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>
