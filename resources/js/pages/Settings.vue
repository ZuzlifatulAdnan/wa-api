<template>
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Pengaturan</h2>
                <p class="text-sm text-slate-500">Konfigurasi global aplikasi (khusus super admin).</p>
            </div>
            <button class="btn-primary" :disabled="saving" @click="save">
                <svg v-if="!saving" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                {{ saving ? 'Menyimpan…' : 'Simpan Perubahan' }}
            </button>
        </div>

        <transition name="fade">
            <div v-if="flash" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm"
                :class="flash.ok ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600'">
                <span>{{ flash.msg }}</span>
            </div>
        </transition>

        <!-- Tabs -->
        <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
            <button v-for="t in tabs" :key="t.key" type="button"
                class="flex flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition"
                :class="tab === t.key ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                @click="tab = t.key">
                <span v-html="t.icon" class="h-4 w-4"></span>
                {{ t.label }}
            </button>
        </div>

        <div v-if="loading" class="card text-center text-sm text-slate-400">Memuat…</div>

        <!-- ================= UMUM / BRANDING ================= -->
        <div v-show="tab === 'general' && !loading" class="space-y-6">
            <div class="card space-y-5">
                <h3 class="flex items-center gap-2 font-semibold text-slate-800">
                    <span class="text-emerald-500">●</span> Identitas Website
                </h3>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Nama Aplikasi</label>
                        <input v-model="form.site_name" type="text" maxlength="60" class="input" placeholder="WA-API" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Warna Aksen (Brand)</label>
                        <div class="flex items-center gap-2">
                            <input v-model="form.brand_color" type="color" class="h-10 w-12 cursor-pointer rounded-lg border border-slate-300" />
                            <input v-model="form.brand_color" type="text" class="input font-mono" placeholder="#10b981" />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tagline</label>
                    <input v-model="form.site_tagline" type="text" maxlength="160" class="input" placeholder="Gateway WhatsApp API milikmu sendiri" />
                    <p class="mt-1 text-xs text-slate-500">Tampil di bawah judul pada halaman login/daftar.</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Teks Footer</label>
                    <input v-model="form.site_footer" type="text" maxlength="255" class="input" placeholder="© {year} Perusahaan Kamu. All rights reserved." />
                    <p class="mt-1 text-xs text-slate-500">
                        Gunakan <code class="rounded bg-slate-100 px-1 font-mono text-emerald-600">{year}</code> untuk menampilkan tahun berjalan otomatis.
                        <span v-if="form.site_footer">Pratinjau: <span class="text-slate-600">{{ footerPreview }}</span></span>
                    </p>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <!-- Logo -->
                <div class="card space-y-4">
                    <div>
                        <h3 class="font-semibold text-slate-800">Logo</h3>
                        <p class="text-sm text-slate-500">PNG, JPG, SVG atau WEBP. Maks 2 MB.</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
                            <img v-if="form.logo_url" :src="form.logo_url" alt="logo" class="h-full w-full object-contain" />
                            <span v-else class="text-2xl font-bold text-slate-300">{{ initial }}</span>
                        </div>
                        <div class="flex flex-col gap-2">
                            <button class="btn-secondary" :disabled="uploading.logo" @click="pick('logo')">
                                {{ uploading.logo ? 'Mengunggah…' : (form.logo_url ? 'Ganti Logo' : 'Unggah Logo') }}
                            </button>
                            <button v-if="form.logo_url" class="text-sm font-medium text-red-500 hover:underline" @click="removeImage('logo')">Hapus</button>
                        </div>
                    </div>
                    <input ref="logoInput" type="file" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="hidden" @change="upload('logo', $event)" />
                </div>

                <!-- Favicon -->
                <div class="card space-y-4">
                    <div>
                        <h3 class="font-semibold text-slate-800">Favicon</h3>
                        <p class="text-sm text-slate-500">ICO, PNG, SVG atau WEBP. Maks 512 KB.</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
                            <img v-if="form.favicon_url" :src="form.favicon_url" alt="favicon" class="h-10 w-10 object-contain" />
                            <span v-else class="text-xs text-slate-300">kosong</span>
                        </div>
                        <div class="flex flex-col gap-2">
                            <button class="btn-secondary" :disabled="uploading.favicon" @click="pick('favicon')">
                                {{ uploading.favicon ? 'Mengunggah…' : (form.favicon_url ? 'Ganti' : 'Unggah') }}
                            </button>
                            <button v-if="form.favicon_url" class="text-sm font-medium text-red-500 hover:underline" @click="removeImage('favicon')">Hapus</button>
                        </div>
                    </div>
                    <input ref="faviconInput" type="file" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/webp" class="hidden" @change="upload('favicon', $event)" />
                </div>
            </div>
        </div>

        <!-- ================= PAYMENT GATEWAY ================= -->
        <div v-show="tab === 'payment' && !loading" class="space-y-6">
            <div class="card space-y-5">
                <div>
                    <h3 class="font-semibold text-slate-800">Penyedia Pembayaran</h3>
                    <p class="text-sm text-slate-500">Pilih payment gateway untuk menerima pembayaran langganan.</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <button v-for="p in providers" :key="p.key" type="button"
                        class="relative flex flex-col items-start gap-2 rounded-xl border-2 p-4 text-left transition"
                        :class="form.payment_provider === p.key ? 'border-emerald-500 bg-emerald-50/60' : 'border-slate-200 hover:border-slate-300'"
                        @click="form.payment_provider = p.key">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg" :class="p.badge">
                            <span v-html="p.icon" class="h-5 w-5"></span>
                        </span>
                        <span class="font-semibold text-slate-800">{{ p.label }}</span>
                        <span class="text-xs text-slate-500">{{ p.desc }}</span>
                        <span v-if="form.payment_provider === p.key" class="absolute right-3 top-3 text-emerald-500">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm-1 14-4-4 1.4-1.4L11 13.2l5.6-5.6L18 9l-7 7Z"/></svg>
                        </span>
                    </button>
                </div>
            </div>

            <!-- Provider config -->
            <div v-if="form.payment_provider !== 'none'" class="card space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-800">Konfigurasi {{ providerLabel }}</h3>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-slate-500">Mode</span>
                        <div class="flex rounded-lg bg-slate-100 p-0.5">
                            <button v-for="m in ['sandbox', 'production']" :key="m" type="button"
                                class="rounded-md px-3 py-1 text-xs font-semibold capitalize transition"
                                :class="form.payment_mode === m ? (m === 'production' ? 'bg-emerald-500 text-white' : 'bg-white text-slate-700 shadow-sm') : 'text-slate-500'"
                                @click="form.payment_mode = m">{{ m }}</button>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700" v-if="form.payment_mode === 'production'">
                    ⚠️ Mode produksi aktif — transaksi nyata akan diproses. Pastikan kredensial benar.
                </div>

                <!-- Xendit -->
                <template v-if="form.payment_provider === 'xendit'">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Secret API Key</label>
                        <SecretInput v-model="form.xendit_secret_key" placeholder="xnd_development_..." />
                        <p class="mt-1 text-xs text-slate-500">Dari Dashboard Xendit → Settings → API Keys.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Callback Verification Token</label>
                        <SecretInput v-model="form.xendit_callback_token" placeholder="Token verifikasi webhook" />
                    </div>
                </template>

                <!-- Midtrans -->
                <template v-if="form.payment_provider === 'midtrans'">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Server Key</label>
                        <SecretInput v-model="form.midtrans_server_key" placeholder="SB-Mid-server-..." />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Client Key</label>
                        <input v-model="form.midtrans_client_key" type="text" class="input font-mono" placeholder="SB-Mid-client-..." />
                        <p class="mt-1 text-xs text-slate-500">Dari Dashboard Midtrans → Settings → Access Keys.</p>
                    </div>
                </template>

                <div class="grid gap-4 sm:grid-cols-2 border-t border-slate-100 pt-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Mata Uang</label>
                        <input v-model="form.payment_currency" type="text" maxlength="3" class="input max-w-32 uppercase font-mono" placeholder="IDR" />
                    </div>
                </div>
            </div>

            <div v-else class="card text-center text-sm text-slate-400">
                Payment gateway nonaktif. Pilih Xendit atau Midtrans untuk mengaktifkan.
            </div>
        </div>

        <!-- ================= LANGGANAN ================= -->
        <div v-show="tab === 'subscription' && !loading" class="card space-y-5">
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
        </div>
    </div>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, ref } from 'vue';
import api from '../lib/api';
import { useAuthStore } from '../stores/auth';
import { useBrandingStore } from '../stores/branding';

// Inline secret input with a show/hide toggle (auto-registered in template).
const SecretInput = defineComponent({
    name: 'SecretInput',
    props: { modelValue: { type: String, default: '' }, placeholder: { type: String, default: '' } },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const show = ref(false);
        return () =>
            h('div', { class: 'relative' }, [
                h('input', {
                    type: show.value ? 'text' : 'password',
                    value: props.modelValue,
                    placeholder: props.placeholder,
                    autocomplete: 'off',
                    class: 'input pr-10 font-mono',
                    onInput: (e) => emit('update:modelValue', e.target.value),
                }),
                h(
                    'button',
                    {
                        type: 'button',
                        class: 'absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600',
                        onClick: () => (show.value = !show.value),
                    },
                    show.value ? '🙈' : '👁'
                ),
            ]);
    },
});

const auth = useAuthStore();
const branding = useBrandingStore();

const tab = ref('general');
const loading = ref(true);
const saving = ref(false);
const flash = ref(null);
const uploading = ref({ logo: false, favicon: false });

const logoInput = ref(null);
const faviconInput = ref(null);

const form = ref({
    subscription_enabled: false,
    default_trial_days: 0,
    site_name: '',
    site_tagline: '',
    site_footer: '',
    brand_color: '#10b981',
    logo_url: null,
    favicon_url: null,
    payment_provider: 'none',
    payment_mode: 'sandbox',
    payment_currency: 'IDR',
    xendit_secret_key: '',
    xendit_callback_token: '',
    midtrans_server_key: '',
    midtrans_client_key: '',
});

const tabs = [
    { key: 'general', label: 'Umum', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v3H4V5zm0 6h16v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8z"/></svg>' },
    { key: 'payment', label: 'Payment Gateway', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h2m6 0h2M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>' },
    { key: 'subscription', label: 'Langganan', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' },
];

const providers = [
    { key: 'none', label: 'Nonaktif', desc: 'Tanpa pembayaran online', badge: 'bg-slate-100 text-slate-400', icon: '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.36 6.64A9 9 0 105.64 19.36M6 6l12 12"/></svg>' },
    { key: 'xendit', label: 'Xendit', desc: 'Kartu, VA, e-wallet, QRIS', badge: 'bg-indigo-100 text-indigo-600', icon: '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M4 4h6l-6 8 6 8H4l4-8-4-8zm10 0h6l-4 8 4 8h-6l-2-4 2-12z"/></svg>' },
    { key: 'midtrans', label: 'Midtrans', desc: 'Snap, VA, e-wallet, QRIS', badge: 'bg-sky-100 text-sky-600', icon: '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5zm0 2.3 6.5 3.6L12 11.5 5.5 7.9 12 4.3z"/></svg>' },
];

const providerLabel = computed(() => providers.find((p) => p.key === form.value.payment_provider)?.label ?? '');
const initial = computed(() => (form.value.site_name || 'W').trim().charAt(0).toUpperCase());
const footerPreview = computed(() =>
    (form.value.site_footer || '').replace(/\{\{?\s*year\s*\}?\}/gi, String(new Date().getFullYear()))
);

function showFlash(ok, msg) {
    flash.value = { ok, msg };
    setTimeout(() => (flash.value = null), 3000);
}

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/settings');
        form.value = { ...form.value, ...data };
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    try {
        // Send everything except the read-only asset URLs (managed via upload).
        const { logo_url, favicon_url, ...payload } = form.value;
        const { data } = await api.put('/admin/settings', payload);
        form.value = { ...form.value, ...data };
        showFlash(true, 'Pengaturan tersimpan.');
        auth.fetchUser().catch(() => {});
        branding.refresh().catch(() => {});
    } catch (e) {
        showFlash(false, e.response?.data?.message || 'Gagal menyimpan.');
    } finally {
        saving.value = false;
    }
}

function pick(which) {
    (which === 'logo' ? logoInput : faviconInput).value?.click();
}

async function upload(which, event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;

    uploading.value[which] = true;
    try {
        const fd = new FormData();
        fd.append('file', file);
        const { data } = await api.post(`/admin/settings/${which}`, fd);
        form.value = { ...form.value, ...data };
        showFlash(true, (which === 'logo' ? 'Logo' : 'Favicon') + ' diperbarui.');
        branding.refresh().catch(() => {});
    } catch (e) {
        const errors = e.response?.data?.errors;
        showFlash(false, errors ? Object.values(errors)[0][0] : 'Gagal mengunggah.');
    } finally {
        uploading.value[which] = false;
    }
}

async function removeImage(which) {
    try {
        const { data } = await api.delete(`/admin/settings/${which}`);
        form.value = { ...form.value, ...data };
        showFlash(true, (which === 'logo' ? 'Logo' : 'Favicon') + ' dihapus.');
        branding.refresh().catch(() => {});
    } catch (e) {
        showFlash(false, 'Gagal menghapus.');
    }
}

onMounted(load);
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
