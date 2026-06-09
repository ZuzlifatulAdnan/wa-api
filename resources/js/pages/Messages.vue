<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Riwayat Pesan</h2>
                <p class="text-sm text-slate-500">Pesan masuk dan keluar dari semua device.</p>
            </div>
            <div class="flex gap-2">
                <select v-model="direction" class="input w-auto" @change="reload">
                    <option value="">Semua arah</option>
                    <option value="out">Keluar</option>
                    <option value="in">Masuk</option>
                </select>
                <button class="btn-secondary" @click="reload">Muat ulang</button>
            </div>
        </div>

        <div class="card overflow-hidden p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Arah</th>
                            <th class="px-4 py-3">Device</th>
                            <th class="px-4 py-3">Nomor</th>
                            <th class="px-4 py-3">Pesan</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="loading">
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">Memuat…</td>
                        </tr>
                        <tr v-else-if="rows.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada pesan.</td>
                        </tr>
                        <tr v-for="m in rows" :key="m.id" class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ formatDate(m.created_at) }}</td>
                            <td class="px-4 py-3">
                                <span class="badge" :class="m.direction === 'out' ? 'bg-sky-50 text-sky-700' : 'bg-violet-50 text-violet-700'">
                                    {{ m.direction === 'out' ? 'Keluar' : 'Masuk' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ m.device?.name || '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ m.direction === 'out' ? m.to : m.from }}</td>
                            <td class="max-w-xs truncate px-4 py-3 text-slate-700" :title="m.body">{{ m.body }}</td>
                            <td class="px-4 py-3">
                                <span class="badge" :class="statusBadge(m.status)">{{ m.status }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="meta.last_page > 1" class="flex items-center justify-between text-sm text-slate-500">
            <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
            <div class="flex gap-2">
                <button class="btn-secondary" :disabled="meta.current_page <= 1" @click="go(meta.current_page - 1)">Sebelumnya</button>
                <button class="btn-secondary" :disabled="meta.current_page >= meta.last_page" @click="go(meta.current_page + 1)">Berikutnya</button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../lib/api';

const rows = ref([]);
const loading = ref(true);
const direction = ref('');
const meta = reactive({ current_page: 1, last_page: 1 });

async function load(page = 1) {
    loading.value = true;
    try {
        const { data } = await api.get('/messages', {
            params: { page, direction: direction.value || undefined },
        });
        rows.value = data.data;
        meta.current_page = data.current_page;
        meta.last_page = data.last_page;
    } finally {
        loading.value = false;
    }
}

const reload = () => load(1);
const go = (page) => load(page);

function statusBadge(status) {
    return (
        {
            sent: 'bg-emerald-50 text-emerald-700',
            received: 'bg-violet-50 text-violet-700',
            pending: 'bg-amber-50 text-amber-700',
            failed: 'bg-red-50 text-red-600',
        }[status] || 'bg-slate-100 text-slate-500'
    );
}

function formatDate(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    return d.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' });
}

onMounted(() => load());
</script>
