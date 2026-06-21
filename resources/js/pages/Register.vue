<template>
    <div class="flex min-h-full items-center justify-center bg-slate-100 p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-emerald-500 text-white shadow-sm">
                    <img v-if="branding.logo" :src="branding.logo" alt="logo" class="h-full w-full object-contain" />
                    <svg v-else class="h-8 w-8" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.7 14.9L2 22l5.3-1.4A10 10 0 1 0 12 2Z"/></svg>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Buat Akun</h1>
                <p class="text-sm text-slate-500">Daftar untuk mulai memakai {{ branding.name }}</p>
            </div>

            <form class="space-y-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200" @submit.prevent="submit">
                <div v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{{ error }}</div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama</label>
                    <input v-model="form.name" type="text" required class="input" placeholder="Nama kamu" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input v-model="form.email" type="email" required class="input" placeholder="kamu@email.com" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                    <input v-model="form.password" type="password" required class="input" placeholder="Min. 6 karakter" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Konfirmasi Password</label>
                    <input v-model="form.password_confirmation" type="password" required class="input" placeholder="Ulangi password" />
                </div>

                <button type="submit" :disabled="loading" class="btn-primary w-full">
                    {{ loading ? 'Memproses…' : 'Daftar' }}
                </button>

                <p class="text-center text-sm text-slate-500">
                    Sudah punya akun?
                    <router-link :to="{ name: 'login' }" class="font-medium text-emerald-600 hover:underline">Masuk</router-link>
                </p>
            </form>

            <p v-if="branding.footer" class="mt-6 text-center text-xs text-slate-400">{{ branding.footer }}</p>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useBrandingStore } from '../stores/branding';

const auth = useAuthStore();
const branding = useBrandingStore();
const router = useRouter();

const form = reactive({ name: '', email: '', password: '', password_confirmation: '' });
const loading = ref(false);
const error = ref('');

async function submit() {
    loading.value = true;
    error.value = '';
    try {
        await auth.register({ ...form });
        router.push({ name: 'dashboard' });
    } catch (e) {
        const errors = e.response?.data?.errors;
        error.value = errors ? Object.values(errors)[0][0] : e.response?.data?.message || 'Gagal mendaftar.';
    } finally {
        loading.value = false;
    }
}
</script>
