<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Device WhatsApp</h2>
                <p class="text-sm text-slate-500">Kelola koneksi WhatsApp dan token API kamu.</p>
            </div>
            <button class="btn-primary" @click="openCreate">+ Tambah Device</button>
        </div>

        <div v-if="loading" class="card text-center text-slate-500">Memuat…</div>

        <div v-else-if="devices.length === 0" class="card text-center text-slate-500">
            Belum ada device. Klik <span class="font-medium">"Tambah Device"</span> untuk memulai.
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div v-for="d in devices" :key="d.id" class="card flex flex-col gap-3">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-semibold text-slate-800">{{ d.name }}</h3>
                        <p class="text-sm text-slate-500">{{ d.phone || 'Belum terhubung' }}</p>
                    </div>
                    <span class="badge" :class="statusClass(d.status)">
                        <span class="h-1.5 w-1.5 rounded-full" :class="dotClass(d.status)"></span>
                        {{ statusLabel(d.status) }}
                    </span>
                </div>

                <div class="rounded-lg bg-slate-50 p-2">
                    <p class="text-xs text-slate-400">API Token</p>
                    <div class="flex items-center gap-2">
                        <code class="truncate text-xs text-slate-600">{{ d.api_token }}</code>
                        <button class="shrink-0 text-xs text-emerald-600 hover:underline" @click="copy(d.api_token)">salin</button>
                    </div>
                </div>

                <div class="mt-auto flex items-center gap-2">
                    <router-link :to="{ name: 'device', params: { id: d.id } }" class="btn-secondary flex-1">Kelola</router-link>
                    <button class="btn-danger" @click="remove(d)" title="Hapus device">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.9 12a2 2 0 01-2 1.9H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Create modal -->
        <div v-if="showCreate" class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click.self="showCreate = false">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="mb-4 text-lg font-semibold text-slate-800">Tambah Device</h3>
                <form class="space-y-4" @submit.prevent="create">
                    <div v-if="createError" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{{ createError }}</div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Nama Device</label>
                        <input v-model="form.name" required class="input" placeholder="Contoh: CS Toko" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Webhook URL (opsional)</label>
                        <input v-model="form.webhook_url" type="url" class="input" placeholder="https://situsmu.com/webhook" />
                        <p class="mt-1 text-xs text-slate-400">Pesan masuk akan diteruskan (POST) ke URL ini.</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn-secondary" @click="showCreate = false">Batal</button>
                        <button type="submit" :disabled="saving" class="btn-primary">{{ saving ? 'Menyimpan…' : 'Simpan' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../lib/api';
import { statusClass, statusLabel, dotClass } from '../lib/status';

const devices = ref([]);
const loading = ref(true);
const showCreate = ref(false);
const saving = ref(false);
const createError = ref('');
const form = reactive({ name: '', webhook_url: '' });

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/devices');
        devices.value = data;
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    form.name = '';
    form.webhook_url = '';
    createError.value = '';
    showCreate.value = true;
}

async function create() {
    saving.value = true;
    createError.value = '';
    try {
        await api.post('/devices', { name: form.name, webhook_url: form.webhook_url || null });
        showCreate.value = false;
        await load();
    } catch (e) {
        const errors = e.response?.data?.errors;
        createError.value = errors ? Object.values(errors)[0][0] : 'Gagal menyimpan device.';
    } finally {
        saving.value = false;
    }
}

async function remove(device) {
    if (!confirm(`Hapus device "${device.name}"? Sesi WhatsApp akan diputus.`)) return;
    await api.delete(`/devices/${device.id}`);
    await load();
}

function copy(text) {
    navigator.clipboard?.writeText(text);
}

onMounted(load);
</script>
