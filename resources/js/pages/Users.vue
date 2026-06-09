<template>
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Manajemen User</h2>
                <p class="text-sm text-slate-500">Kelola akun, role, status aktif, dan langganan.</p>
            </div>
            <button class="btn-primary" @click="openCreate">+ Tambah User</button>
        </div>

        <div class="flex items-center gap-2">
            <input v-model="q" class="input" placeholder="Cari nama / email…" @keyup.enter="load(1)" />
            <button class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="load(1)">Cari</button>
        </div>

        <div class="card overflow-x-auto p-0">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-100 bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Langganan</th>
                        <th class="px-4 py-3">Device</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="u in users" :key="u.id" class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ u.name }}</div>
                            <div class="text-xs text-slate-500">{{ u.email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="u.is_super_admin ? 'bg-violet-50 text-violet-700' : 'bg-slate-100 text-slate-600'">
                                {{ u.is_super_admin ? 'Super Admin' : 'User' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="u.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600'">
                                {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="u.is_subscribed" class="text-emerald-700">s/d {{ fmt(u.subscribed_until) }}</span>
                            <span v-else class="text-slate-400">—</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ u.devices_count ?? 0 }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-1.5 text-xs">
                                <button class="link" @click="openEdit(u)">Edit</button>
                                <button class="link" @click="toggleActive(u)">{{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                <button class="link text-emerald-600" @click="openSub(u)">Langganan</button>
                                <button class="link text-red-500" @click="remove(u)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada user.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="meta.last_page > 1" class="flex items-center justify-center gap-2 text-sm">
            <button class="link" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">‹ Sebelumnya</button>
            <span class="text-slate-500">Hal {{ meta.current_page }} / {{ meta.last_page }}</span>
            <button class="link" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Berikutnya ›</button>
        </div>

        <!-- Create / Edit modal -->
        <div v-if="modal" class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click.self="modal = null">
            <div class="w-full max-w-md space-y-4 rounded-xl bg-white p-6">
                <h3 class="text-lg font-semibold text-slate-800">{{ modal === 'create' ? 'Tambah User' : 'Edit User' }}</h3>
                <p v-if="error" class="rounded bg-red-50 px-3 py-2 text-sm text-red-600">{{ error }}</p>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama</label>
                    <input v-model="form.name" class="input" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input v-model="form.email" type="email" class="input" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Password {{ modal === 'edit' ? '(kosongkan jika tidak diubah)' : '' }}
                    </label>
                    <input v-model="form.password" type="password" class="input" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Role</label>
                        <select v-model="form.role" class="input">
                            <option value="user">User</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input v-model="form.is_active" type="checkbox" class="h-4 w-4" /> Aktif
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="modal = null">Batal</button>
                    <button class="btn-primary" :disabled="busy" @click="save">{{ busy ? 'Menyimpan…' : 'Simpan' }}</button>
                </div>
            </div>
        </div>

        <!-- Subscription modal -->
        <div v-if="subUser" class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click.self="subUser = null">
            <div class="w-full max-w-md space-y-4 rounded-xl bg-white p-6">
                <h3 class="text-lg font-semibold text-slate-800">Langganan — {{ subUser.name }}</h3>
                <p class="text-sm text-slate-500">
                    Status:
                    <span :class="subUser.is_subscribed ? 'text-emerald-600' : 'text-slate-400'">
                        {{ subUser.is_subscribed ? 'Aktif s/d ' + fmt(subUser.subscribed_until) : 'Tidak aktif' }}
                    </span>
                </p>
                <div class="flex flex-wrap gap-2">
                    <button v-for="d in [7, 30, 90, 365]" :key="d" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm text-emerald-700 hover:bg-emerald-100"
                        @click="grant(d)">+{{ d }} hari</button>
                </div>
                <div class="flex items-center gap-2">
                    <input v-model.number="customDays" type="number" min="1" class="input" placeholder="hari custom" />
                    <button class="btn-primary shrink-0" :disabled="busy || !customDays" @click="grant(customDays)">Tambah</button>
                </div>
                <div class="flex justify-between pt-2">
                    <button class="link text-red-500" :disabled="busy" @click="clearSub">Matikan langganan</button>
                    <button class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="subUser = null">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../lib/api';

const users = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const q = ref('');
const modal = ref(null); // 'create' | 'edit'
const form = ref({});
const editingId = ref(null);
const subUser = ref(null);
const customDays = ref(null);
const busy = ref(false);
const error = ref('');

function fmt(d) {
    return d ? new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
}

async function load(page = 1) {
    const { data } = await api.get('/admin/users', { params: { page, q: q.value || undefined } });
    users.value = data.data;
    meta.value = { current_page: data.current_page, last_page: data.last_page };
}

function openCreate() {
    error.value = '';
    form.value = { name: '', email: '', password: '', role: 'user', is_active: true };
    editingId.value = null;
    modal.value = 'create';
}

function openEdit(u) {
    error.value = '';
    form.value = { name: u.name, email: u.email, password: '', role: u.is_super_admin ? 'super_admin' : 'user', is_active: u.is_active };
    editingId.value = u.id;
    modal.value = 'edit';
}

async function save() {
    busy.value = true;
    error.value = '';
    try {
        if (modal.value === 'create') {
            await api.post('/admin/users', form.value);
        } else {
            const payload = { ...form.value };
            if (!payload.password) delete payload.password;
            await api.put(`/admin/users/${editingId.value}`, payload);
        }
        modal.value = null;
        await load(meta.value.current_page);
    } catch (e) {
        error.value = e.response?.data?.message || 'Gagal menyimpan.';
    } finally {
        busy.value = false;
    }
}

async function toggleActive(u) {
    await api.put(`/admin/users/${u.id}`, { is_active: !u.is_active });
    await load(meta.value.current_page);
}

async function remove(u) {
    if (!confirm(`Hapus user ${u.email}? Semua device & pesannya ikut terhapus.`)) return;
    try {
        await api.delete(`/admin/users/${u.id}`);
        await load(meta.value.current_page);
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus.');
    }
}

function openSub(u) {
    subUser.value = u;
    customDays.value = null;
}

async function grant(days) {
    busy.value = true;
    try {
        const { data } = await api.post(`/admin/users/${subUser.value.id}/subscription`, { days });
        subUser.value = { ...subUser.value, ...data };
        await load(meta.value.current_page);
    } finally {
        busy.value = false;
    }
}

async function clearSub() {
    busy.value = true;
    try {
        const { data } = await api.post(`/admin/users/${subUser.value.id}/subscription`, { clear: true });
        subUser.value = { ...subUser.value, ...data };
        await load(meta.value.current_page);
    } finally {
        busy.value = false;
    }
}

onMounted(() => load());
</script>

<style scoped>
.link {
    border-radius: 0.25rem;
    padding: 0.25rem 0.5rem;
    font-weight: 500;
    color: #475569;
}
.link:hover {
    background: #f1f5f9;
}
.link:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
</style>
