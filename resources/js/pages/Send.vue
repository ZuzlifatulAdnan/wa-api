<template>
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Kirim Pesan</h2>
            <p class="text-sm text-slate-500">Kirim pesan WhatsApp (teks &amp; media) ke satu atau banyak nomor.</p>
        </div>

        <form class="card space-y-5" @submit.prevent="submit">
            <div v-if="result" class="rounded-lg px-3 py-2 text-sm" :class="result.ok ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600'">
                {{ result.text }}
            </div>

            <!-- Device -->
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Device</label>
                <select v-model="deviceId" required class="input">
                    <option value="" disabled>Pilih device…</option>
                    <option v-for="d in devices" :key="d.id" :value="d.id" :disabled="d.status !== 'connected'">
                        {{ d.phone ? d.phone + ' — ' : '' }}{{ d.name }} {{ d.status === 'connected' ? '' : '(belum terhubung)' }}
                    </option>
                </select>
                <p v-if="devices.length === 0" class="mt-1 text-xs text-amber-600">
                    Belum ada device. Tambah &amp; hubungkan device dulu di Dashboard.
                </p>
            </div>

            <!-- Input Target -->
            <div>
                <div class="mb-1 flex items-center justify-between">
                    <label class="block text-sm font-medium text-slate-700">Nomor Tujuan</label>
                    <div class="flex items-center gap-3 text-xs">
                        <button type="button" class="font-medium text-emerald-600 hover:underline" @click="csvInput?.click()">
                            ⬆ Import CSV
                        </button>
                        <button type="button" class="text-slate-400 hover:underline" @click="downloadTemplate">contoh.csv</button>
                        <button v-if="target" type="button" class="text-red-500 hover:underline" @click="target = ''">kosongkan</button>
                    </div>
                    <input ref="csvInput" type="file" accept=".csv,text/csv,text/plain" class="hidden" @change="onCsv" />
                </div>
                <textarea v-model="target" required rows="5" class="input font-mono text-sm"
                    placeholder="1 nomor per baris&#10;081xx|Budi|Gold|Jakarta&#10;082xx|Sari|Silver|Bandung"></textarea>
                <p class="mt-1 text-xs text-slate-500">
                    Format: <code>nomor|nama|var1|var2</code>. Pakai <code>{name}</code>, <code>{var1}</code>, <code>{var2}</code> di pesan.
                    Import CSV (kolom <code>nomor</code>, <code>name</code>, dst) untuk isi otomatis.
                    <span v-if="targetCount > 1" class="font-medium text-emerald-600">— {{ targetCount }} nomor (broadcast)</span>
                </p>
            </div>

            <!-- Country + Delay -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Negara</label>
                    <select v-model="countryCode" class="input">
                        <option v-for="c in countries" :key="c.code" :value="c.code">{{ c.name }} (+{{ c.code }})</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Delay min (detik)</label>
                    <input v-model.number="delayMin" type="number" min="0" max="600" class="input" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Delay max (detik)</label>
                    <input v-model.number="delayMax" type="number" min="0" max="600" class="input" />
                </div>
            </div>

            <!-- Message -->
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Pesan {{ isMedia ? '/ Caption' : '' }}</label>
                <textarea v-model="message" rows="5" class="input" placeholder="Tulis pesan… mis. Halo {name}, promo {var1}!"></textarea>
            </div>

            <!-- Media -->
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Media (opsional)</label>
                <input ref="fileInput" type="file" class="input" @change="onFile"
                    accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.zip,.txt" />
                <div class="mt-2 flex items-center gap-2">
                    <input v-model="mediaUrl" class="input" placeholder="atau tempel URL media (https://…)" :disabled="!!file" />
                    <button v-if="file || mediaUrl" type="button" class="shrink-0 text-xs text-red-500 hover:underline" @click="clearMedia">Hapus</button>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Gambar / video / audio / dokumen. Unggah file atau pakai URL. Pesan jadi caption.
                </p>
            </div>

            <!-- Schedule -->
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jadwalkan (opsional)</label>
                <input v-model="schedule" type="datetime-local" class="input" />
            </div>

            <div class="flex items-center justify-between">
                <p class="text-xs text-slate-400">
                    {{ targetCount > 1 || schedule ? 'Akan diproses sebagai broadcast (antrian).' : 'Dikirim langsung.' }}
                </p>
                <button type="submit" :disabled="sending || !deviceId" class="btn-primary">
                    {{ sending ? 'Memproses…' : (schedule ? 'Jadwalkan' : 'Kirim Pesan') }}
                </button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../lib/api';

const countries = [
    { code: '62', name: 'Indonesia' },
    { code: '60', name: 'Malaysia' },
    { code: '65', name: 'Singapura' },
    { code: '63', name: 'Filipina' },
    { code: '66', name: 'Thailand' },
    { code: '91', name: 'India' },
    { code: '1', name: 'USA/Kanada' },
    { code: '44', name: 'Inggris' },
    { code: '966', name: 'Arab Saudi' },
    { code: '971', name: 'UEA' },
];

const devices = ref([]);
const deviceId = ref('');
const target = ref('');
const message = ref('');
const countryCode = ref('62');
const delayMin = ref(0);
const delayMax = ref(0);
const mediaUrl = ref('');
const file = ref(null);
const schedule = ref('');
const sending = ref(false);
const result = ref(null);
const fileInput = ref(null);
const csvInput = ref(null);

const targetCount = computed(
    () => target.value.split(/\r\n|\r|\n/).map((l) => l.trim()).filter(Boolean).length
);

// ---- CSV import -----------------------------------------------------------
const PHONE_KEYS = ['target', 'number', 'phone', 'nomor', 'no', 'no_hp', 'hp', 'msisdn', 'whatsapp', 'wa'];

function splitCsvLine(line, d) {
    const out = [];
    let cur = '';
    let inQ = false;
    for (let i = 0; i < line.length; i++) {
        const ch = line[i];
        if (inQ) {
            if (ch === '"') {
                if (line[i + 1] === '"') { cur += '"'; i++; } else inQ = false;
            } else cur += ch;
        } else if (ch === '"') inQ = true;
        else if (ch === d) { out.push(cur); cur = ''; }
        else cur += ch;
    }
    out.push(cur);
    return out;
}

/** Parse CSV text -> array of "number|name|var1|var2" lines. */
function csvToLines(text) {
    text = text.replace(/^﻿/, ''); // strip BOM
    const rawLines = text.split(/\r\n|\r|\n/).filter((l) => l.trim() !== '');
    if (!rawLines.length) return [];

    const delimiter = rawLines[0].split(';').length > rawLines[0].split(',').length ? ';' : ',';
    const rows = rawLines.map((l) => splitCsvLine(l, delimiter));

    const header = rows[0].map((c) => c.trim().toLowerCase());
    let phoneIdx = header.findIndex((h) => PHONE_KEYS.includes(h));
    let nameIdx = header.indexOf('name');
    if (nameIdx === -1) nameIdx = header.indexOf('nama');

    let dataRows;
    if (phoneIdx !== -1) {
        dataRows = rows.slice(1); // skip header
    } else {
        phoneIdx = 0;
        nameIdx = 1;
        dataRows = rows; // no recognised header -> col0=number, col1=name
    }

    const lines = [];
    for (const r of dataRows) {
        const phone = (r[phoneIdx] || '').trim();
        if (!phone) continue;
        const name = nameIdx !== -1 ? (r[nameIdx] || '').trim() : '';
        const vars = [];
        r.forEach((v, i) => {
            if (i === phoneIdx || i === nameIdx) return;
            vars.push((v || '').trim());
        });
        const parts = [phone];
        if (name || vars.length) parts.push(name);
        parts.push(...vars);
        lines.push(parts.join('|'));
    }
    return lines;
}

function onCsv(e) {
    const f = e.target.files?.[0];
    if (!f) return;
    const reader = new FileReader();
    reader.onload = () => {
        const lines = csvToLines(String(reader.result || ''));
        if (!lines.length) {
            result.value = { ok: false, text: 'CSV kosong / tidak ada nomor terbaca.' };
        } else {
            const existing = target.value.trim();
            target.value = (existing ? existing + '\n' : '') + lines.join('\n');
            result.value = { ok: true, text: `${lines.length} nomor diimpor dari CSV.` };
        }
        if (csvInput.value) csvInput.value.value = '';
    };
    reader.readAsText(f);
}

function downloadTemplate() {
    const sample = 'nomor,name,var1,var2\n08123456789,Budi,Gold,Jakarta\n08129999999,Sari,Silver,Bandung\n';
    const blob = new Blob([sample], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'contoh-target.csv';
    a.click();
    URL.revokeObjectURL(a.href);
}
const isMedia = computed(() => !!file.value || !!mediaUrl.value);

function onFile(e) {
    file.value = e.target.files?.[0] || null;
    if (file.value) mediaUrl.value = '';
}

function clearMedia() {
    file.value = null;
    mediaUrl.value = '';
    if (fileInput.value) fileInput.value.value = '';
}

async function load() {
    const { data } = await api.get('/devices');
    devices.value = data;
    const connected = data.find((d) => d.status === 'connected');
    if (connected) deviceId.value = connected.id;
}

async function submit() {
    sending.value = true;
    result.value = null;
    try {
        let payload;
        if (file.value) {
            // multipart when uploading a file
            payload = new FormData();
            payload.append('target', target.value);
            payload.append('message', message.value);
            payload.append('country_code', countryCode.value);
            payload.append('delay_min', delayMin.value || 0);
            payload.append('delay_max', delayMax.value || 0);
            if (schedule.value) payload.append('schedule', schedule.value);
            payload.append('file', file.value);
        } else {
            payload = {
                target: target.value,
                message: message.value,
                country_code: countryCode.value,
                delay_min: delayMin.value || 0,
                delay_max: delayMax.value || 0,
            };
            if (mediaUrl.value) payload.url = mediaUrl.value;
            if (schedule.value) payload.schedule = schedule.value;
        }

        const { data } = await api.post(`/devices/${deviceId.value}/send`, payload);
        result.value = { ok: data.status !== false, text: data.message };

        if (data.queued || data.status) {
            message.value = '';
            if (data.queued) {
                target.value = '';
                clearMedia();
                schedule.value = '';
            }
        }
    } catch (e) {
        const res = e.response?.data;
        result.value = { ok: false, text: res?.message || 'Gagal mengirim pesan.' };
    } finally {
        sending.value = false;
    }
}

onMounted(load);
</script>
