<template>
    <div class="flex min-h-full items-center justify-center bg-slate-100 p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-emerald-500 text-white shadow-sm">
                    <img v-if="branding.logo" :src="branding.logo" alt="logo" class="h-full w-full object-contain" />
                    <svg v-else class="h-8 w-8" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.7 14.9L2 22l5.3-1.4A10 10 0 1 0 12 2Zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20Zm4.4-5.6c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.2-.4.2-.4.6-1.2.1-.2 0-.3 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3c-.3.3-.9.9-.9 2.1s.9 2.5 1 2.6 1.8 2.8 4.3 3.9c1.6.7 2.2.7 3 .6.5 0 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1Z"/></svg>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Masuk ke {{ branding.name }}</h1>
                <p class="text-sm text-slate-500">{{ branding.tagline }}</p>
            </div>

            <form class="space-y-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" @submit.prevent="submit">
                <div v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{{ error }}</div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input v-model="email" type="email" required class="input" placeholder="kamu@email.com" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                    <input v-model="password" type="password" required class="input" placeholder="••••••••" />
                </div>

                <button type="submit" :disabled="loading" class="btn-primary w-full">
                    {{ loading ? 'Memproses…' : 'Masuk' }}
                </button>

                <p class="text-center text-sm text-slate-500">
                    Belum punya akun?
                    <router-link :to="{ name: 'register' }" class="font-medium text-emerald-600 hover:underline">Daftar</router-link>
                </p>
            </form>

            <p v-if="branding.footer" class="mt-6 text-center text-xs text-slate-400">{{ branding.footer }}</p>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useBrandingStore } from '../stores/branding';

const auth = useAuthStore();
const branding = useBrandingStore();
const router = useRouter();

const email = ref('');
const password = ref('');
const loading = ref(false);
const error = ref('');

async function submit() {
    loading.value = true;
    error.value = '';
    try {
        await auth.login(email.value, password.value);
        router.push({ name: 'dashboard' });
    } catch (e) {
        error.value = e.response?.data?.message || 'Gagal masuk. Periksa email dan password.';
    } finally {
        loading.value = false;
    }
}
</script>
