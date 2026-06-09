<template>
    <div class="space-y-6">
        <router-link :to="{ name: 'dashboard' }" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </router-link>

        <div v-if="!device" class="card text-center text-slate-500">Memuat…</div>

        <div v-else class="grid gap-6 lg:grid-cols-3">
            <!-- Connection / QR -->
            <div class="card lg:col-span-2">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">{{ device.name }}</h2>
                        <p class="text-sm text-slate-500">{{ phone || 'Belum terhubung' }}</p>
                    </div>
                    <span class="badge" :class="statusClass(status)">
                        <span class="h-1.5 w-1.5 rounded-full" :class="dotClass(status)"></span>
                        {{ statusLabel(status) }}
                    </span>
                </div>

                <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center">
                    <template v-if="status === 'connected'">
                        <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <p class="font-medium text-slate-700">WhatsApp terhubung</p>
                        <p class="text-sm text-slate-500">{{ phone }}</p>
                        <button class="btn-danger mt-4" @click="disconnect" :disabled="busy">Putuskan</button>
                    </template>

                    <template v-else-if="qr">
                        <img :src="qr" alt="QR Code" class="h-60 w-60 rounded-lg bg-white p-2 shadow-sm" />
                        <p class="mt-3 text-sm text-slate-600">Buka WhatsApp → <b>Perangkat Tertaut</b> → <b>Tautkan Perangkat</b>, lalu scan QR di atas.</p>
                        <p class="mt-1 text-xs text-slate-400">QR diperbarui otomatis…</p>
                    </template>

                    <template v-else>
                        <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        </div>
                        <p class="font-medium text-slate-700">{{ connecting ? 'Menyiapkan QR…' : 'Device belum terhubung' }}</p>
                        <p class="text-sm text-slate-500">Klik tombol di bawah untuk menampilkan QR code.</p>
                        <button class="btn-primary mt-4" @click="connect" :disabled="busy">
                            {{ connecting ? 'Memuat…' : 'Hubungkan' }}
                        </button>
                        <p v-if="errorMsg" class="mt-3 text-sm text-red-600">{{ errorMsg }}</p>
                    </template>
                </div>
            </div>

            <!-- Settings -->
            <div class="space-y-6">
                <div class="card">
                    <h3 class="mb-3 font-semibold text-slate-800">API Token</h3>
                    <div class="rounded-lg bg-slate-50 p-2">
                        <code class="block break-all text-xs text-slate-600">{{ device.api_token }}</code>
                    </div>
                    <div class="mt-3 flex gap-2">
                        <button class="btn-secondary flex-1" @click="copy(device.api_token)">Salin</button>
                        <button class="btn-secondary flex-1" @click="regenerate" :disabled="busy">Regenerasi</button>
                    </div>
                </div>

                <div class="card">
                    <h3 class="mb-3 font-semibold text-slate-800">Pengaturan</h3>
                    <form class="space-y-3" @submit.prevent="save">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Nama</label>
                            <input v-model="settings.name" class="input" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Webhook URL</label>
                            <input v-model="settings.webhook_url" type="url" class="input" placeholder="https://…" />
                        </div>
                        <button class="btn-primary w-full" :disabled="busy">{{ saved ? 'Tersimpan ✓' : 'Simpan' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, onUnmounted, reactive, ref } from 'vue';
import api from '../lib/api';
import { statusClass, statusLabel, dotClass } from '../lib/status';

const props = defineProps({ id: { type: [String, Number], required: true } });

const device = ref(null);
const status = ref('disconnected');
const qr = ref(null);
const phone = ref(null);
const busy = ref(false);
const connecting = ref(false);
const errorMsg = ref('');
const saved = ref(false);
const settings = reactive({ name: '', webhook_url: '' });

let poll = null;

async function loadDevice() {
    const { data } = await api.get(`/devices/${props.id}`);
    device.value = data;
    status.value = data.status;
    phone.value = data.phone;
    settings.name = data.name;
    settings.webhook_url = data.webhook_url || '';
}

async function refreshStatus() {
    try {
        const { data } = await api.get(`/devices/${props.id}/qr`);
        status.value = data.status;
        qr.value = data.qr;
        phone.value = data.phone || phone.value;
        if (data.status === 'connected') {
            connecting.value = false;
            stopPolling();
            qr.value = null;
        }
    } catch (_) {
        // ignore transient errors while polling
    }
}

function startPolling() {
    stopPolling();
    poll = setInterval(refreshStatus, 2500);
}
function stopPolling() {
    if (poll) clearInterval(poll);
    poll = null;
}

async function connect() {
    busy.value = true;
    connecting.value = true;
    errorMsg.value = '';
    try {
        await api.post(`/devices/${props.id}/connect`);
        await refreshStatus();
        startPolling();
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Gagal menghubungkan ke gateway.';
        connecting.value = false;
    } finally {
        busy.value = false;
    }
}

async function disconnect() {
    if (!confirm('Putuskan koneksi WhatsApp device ini?')) return;
    busy.value = true;
    try {
        await api.post(`/devices/${props.id}/disconnect`);
        status.value = 'disconnected';
        qr.value = null;
        phone.value = null;
        stopPolling();
    } finally {
        busy.value = false;
    }
}

async function regenerate() {
    if (!confirm('Token lama akan tidak berlaku. Lanjutkan?')) return;
    busy.value = true;
    try {
        const { data } = await api.post(`/devices/${props.id}/regenerate-token`);
        device.value.api_token = data.api_token;
    } finally {
        busy.value = false;
    }
}

async function save() {
    busy.value = true;
    saved.value = false;
    try {
        await api.put(`/devices/${props.id}`, {
            name: settings.name,
            webhook_url: settings.webhook_url || null,
        });
        device.value.name = settings.name;
        saved.value = true;
        setTimeout(() => (saved.value = false), 2000);
    } finally {
        busy.value = false;
    }
}

function copy(text) {
    navigator.clipboard?.writeText(text);
}

onMounted(async () => {
    await loadDevice();
    await refreshStatus();
    // If the device is mid-connection, keep polling.
    if (status.value === 'connecting' || qr.value) startPolling();
});

onUnmounted(stopPolling);
</script>
