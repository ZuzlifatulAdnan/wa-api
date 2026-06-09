# Integrasi WA-API dengan Express.js (Node.js)

Panduan memakai WA-API dari **aplikasi Express.js kamu** sebagai client (notifikasi, OTP, blast) dan menerima webhook pesan masuk.

> Yang kamu butuhkan: **Base URL** WA-API (mis. `http://localhost:8000`) dan **Token Device**.

---

## 1. Konfigurasi

`.env`:

```env
WA_API_URL=http://localhost:8000
WA_API_TOKEN=token_device_kamu
WA_WEBHOOK_SECRET=secret_yang_sama_dengan_WA-API
```

Install dependensi:

```bash
npm install axios express dotenv
```

---

## 2. Client (`waApi.js`)

```js
require('dotenv').config();
const axios = require('axios');

const http = axios.create({
  baseURL: `${process.env.WA_API_URL.replace(/\/$/, '')}/api`,
  headers: { Authorization: process.env.WA_API_TOKEN },
  timeout: 30000,
});

const WaApi = {
  /** Kirim teks ke satu nomor. */
  async sendText(target, message) {
    const { data } = await http.post('/send', { target, message });
    return data;
  },

  /** Kirim media: type = image|video|audio|document. */
  async sendMedia(target, type, url, { caption, filename } = {}) {
    const { data } = await http.post('/send', { target, type, url, message: caption, filename });
    return data;
  },

  /** Kirim lokasi. */
  async sendLocation(target, latitude, longitude) {
    const { data } = await http.post('/send', { target, type: 'location', latitude, longitude });
    return data;
  },

  /**
   * Bulk personalisasi.
   * recipients = [{ target, name, vars: { kode: '...' } }, ...]
   */
  async broadcast(template, recipients, opts = {}) {
    const { data } = await http.post('/send', {
      type: 'text',
      message: template,
      recipients,
      ...opts, // delay_min, delay_max, schedule
    });
    return data;
  },

  /** Jadwalkan (ISO-8601 atau "YYYY-MM-DD HH:mm:ss"). */
  async schedule(target, message, when) {
    const { data } = await http.post('/send', { target, message, schedule: when });
    return data;
  },

  /** Cek nomor terdaftar di WhatsApp. */
  async checkNumber(numbers) {
    const payload = Array.isArray(numbers) ? { numbers } : { number: numbers };
    const { data } = await http.post('/check-number', payload);
    return data.results || [];
  },
};

module.exports = WaApi;
```

---

## 3. Pemakaian

```js
const WaApi = require('./waApi');

(async () => {
  // Teks
  await WaApi.sendText('08123456789', 'Halo dari Express 👋');

  // Gambar
  await WaApi.sendMedia('08123456789', 'image',
    'https://example.com/promo.jpg', { caption: 'Promo spesial!' });

  // Blast personalisasi
  await WaApi.broadcast('Halo {name}, kode kamu {kode}', [
    { target: '08111111111', name: 'Budi', vars: { kode: 'A1' } },
    { target: '08122222222', name: 'Sari', vars: { kode: 'B2' } },
  ], { delay_min: 5, delay_max: 10 });

  // Cek nomor
  const [res] = await WaApi.checkNumber('08123456789');
  console.log(res.exists ? 'punya WA' : 'tidak ada WA');
})().catch((e) => console.error(e.response?.data || e.message));
```

---

## 4. Menerima webhook (pesan masuk)

Set **Webhook URL** device di WA-API ke endpoint Express kamu, mis. `https://app-kamu.com/webhook/wa`.

> **Penting:** verifikasi tanda tangan butuh **raw body**. Gunakan `express.json({ verify })` agar body mentah tersimpan.

```js
const express = require('express');
const crypto = require('crypto');
const WaApi = require('./waApi');

const app = express();

app.use(express.json({
  verify: (req, _res, buf) => { req.rawBody = buf; }, // simpan raw body untuk HMAC
}));

function verifySignature(req) {
  const secret = process.env.WA_WEBHOOK_SECRET;
  if (!secret) return true; // signing dimatikan
  const expected = 'sha256=' + crypto.createHmac('sha256', secret)
    .update(req.rawBody).digest('hex');
  const got = req.get('X-WA-Signature') || '';
  // bandingkan aman dari timing attack
  const a = Buffer.from(expected);
  const b = Buffer.from(got);
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

app.post('/webhook/wa', async (req, res) => {
  if (!verifySignature(req)) {
    return res.status(401).json({ error: 'invalid signature' });
  }

  const { from, message, type, media_url: mediaUrl } = req.body;
  console.log(`📩 ${from} (${type}): ${message}`);

  // Contoh auto-reply
  if ((message || '').toLowerCase().includes('menu')) {
    await WaApi.sendText(from, 'Menu: 1) Produk  2) Harga  3) CS').catch(() => {});
  }

  res.json({ ok: true });
});

app.listen(4000, () => console.log('Webhook listener on :4000'));
```

---

## 5. Tips produksi

- Selalu balas `200`/`{ ok: true }` cepat; lakukan pekerjaan berat (DB, balas pesan) secara async. WA-API akan retry 3× jika kamu membalas non-2xx.
- Tangani error axios via `e.response?.data` (mis. `409` device belum connect, `422` validasi).
- Untuk blast besar, panggil `broadcast()` sekali — WA-API mengatur antrian + jeda anti-banned, jadi proses Express kamu tidak perlu loop kirim satu-satu.
- Jika gateway dan app beda host, set `GATEWAY_PUBLIC_URL` di `gateway/.env` agar `media_url` pesan masuk bisa diakses.
```
