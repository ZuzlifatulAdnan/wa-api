<template>
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Pengaturan</h2>
            <p class="text-sm text-slate-500">Pengaturan global aplikasi (khusus super admin).</p>
        </div>

        <div v-if="saved" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">Tersimpan.</div>

        <div class="card space-y-5">
            <!-- Subscription toggle -->
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-medium text-slate-800">Mode Langganan / Berbayar</p>
                    <p class="text-sm text-slate-500">
                        Jika aktif, user harus punya langganan aktif untuk mengirim pesan.
                        Jika non-aktif, semua user aktif bisa mengirim gratis.
                    </p>
                </div>
                <button type="button" role="switch" :aria-checked="form.subscription_enabled"
                    class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                    :class="form.subscription_enabled ? 'bg-emerald-500' : 'bg-slate-300'"
                    @click="form.subscription_enabled = !form.subscription_enabled">
                    <span class="inline-block h-5 w-5 transform rounded-full bg-white transition"
                        :class="form.subscription_enabled ? 'translate-x-5' : 'translate-x-0.5'"></span>
                </button>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <label class="mb-1 block text-sm font-medium text-slate-700">Masa percobaan gratis (hari)</label>
                <input v-model.number="form.default_trial_days" type="number" min="0" max="3650" class="input max-w-40" />
                <p class="mt-1 text-xs text-slate-500">
                    Diberikan otomatis ke user baru saat mode langganan aktif. 0 = tanpa trial.
                </p>
            </div>

            <div class="flex justify-end">
                <button class="btn-primary" :disabled="saving" @click="save">{{ saving ? 'Menyimpan…' : 'Simpan' }}</button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../lib/api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const form = ref({ subscription_enabled: false, default_trial_days: 0 });
const saving = ref(false);
const saved = ref(false);

async function load() {
    const { data } = await api.get('/admin/settings');
    form.value = data;
}

async function save() {
    saving.value = true;
    saved.value = false;
    try {
        const { data } = await api.put('/admin/settings', form.value);
        form.value = data;
        saved.value = true;
        // refresh own user so the subscription banner state stays correct
        auth.fetchUser().catch(() => {});
        setTimeout(() => (saved.value = false), 2500);
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>
