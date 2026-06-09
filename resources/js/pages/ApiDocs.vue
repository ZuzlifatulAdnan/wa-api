<template>
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Dokumentasi API</h2>
            <p class="text-sm text-slate-500">Kirim pesan WhatsApp dari aplikasi/server kamu — gaya Fonnte.</p>
        </div>

        <div class="card space-y-3">
            <h3 class="font-semibold text-slate-800">Endpoint Kirim Pesan</h3>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="badge bg-emerald-50 text-emerald-700">POST</span>
                <code class="rounded bg-slate-100 px-2 py-1 text-slate-700">{{ base }}/api/send</code>
            </div>
            <p class="text-sm text-slate-500">Autentikasi memakai <b>token device</b> pada header <code>Authorization</code>.</p>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Token device kamu</label>
                <div class="flex items-center gap-2">
                    <code class="block flex-1 break-all rounded bg-slate-100 px-2 py-1 text-xs text-slate-700">{{ token }}</code>
                    <button class="btn-secondary shrink-0 py-1" @click="copy(token)">Salin</button>
                </div>
            </div>
        </div>

        <div class="card space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-slate-800">Contoh cURL</h3>
                <button class="text-sm text-emerald-600 hover:underline" @click="copy(curl)">Salin</button>
            </div>
            <pre class="overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-relaxed text-slate-100"><code>{{ curl }}</code></pre>
        </div>

        <div class="card space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-slate-800">Contoh PHP</h3>
                <button class="text-sm text-emerald-600 hover:underline" @click="copy(php)">Salin</button>
            </div>
            <pre class="overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-relaxed text-slate-100"><code>{{ php }}</code></pre>
        </div>

        <div class="card space-y-2">
            <h3 class="font-semibold text-slate-800">Parameter</h3>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="py-2 pr-4 font-mono text-slate-700">target</td><td class="py-2 text-slate-500">Nomor tujuan. Awalan 0 otomatis jadi 62.</td></tr>
                    <tr><td class="py-2 pr-4 font-mono text-slate-700">message</td><td class="py-2 text-slate-500">Isi pesan teks.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="card space-y-2">
            <h3 class="font-semibold text-slate-800">Webhook Pesan Masuk</h3>
            <p class="text-sm text-slate-500">
                Jika device punya <b>Webhook URL</b>, setiap pesan masuk dikirim via <code>POST</code> dengan body berikut:
            </p>
            <pre class="overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-relaxed text-slate-100"><code>{{ webhook }}</code></pre>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../lib/api';

const base = window.location.origin;
const token = ref('TOKEN_DEVICE_KAMU');

const curl = computed(
    () => `curl -X POST ${base}/api/send \\
  -H "Authorization: ${token.value}" \\
  -d "target=08123456789" \\
  -d "message=Halo dari WA-API"`
);

const php = computed(
    () => `$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => '${base}/api/send',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Authorization: ${token.value}'],
    CURLOPT_POSTFIELDS => [
        'target'  => '08123456789',
        'message' => 'Halo dari WA-API',
    ],
]);
$response = curl_exec($ch);
curl_close($ch);
echo $response;`
);

const webhook = `{
  "device_id": 1,
  "device": "CS Toko",
  "from": "628123456789",
  "to": "628987654321",
  "type": "text",
  "message": "Halo, mau tanya produk",
  "wa_message_id": "3EB0...",
  "timestamp": "2026-06-09T10:00:00+07:00"
}`;

function copy(text) {
    navigator.clipboard?.writeText(text);
}

onMounted(async () => {
    try {
        const { data } = await api.get('/devices');
        if (data.length) token.value = data[0].api_token;
    } catch (_) {
        // not critical
    }
});
</script>
