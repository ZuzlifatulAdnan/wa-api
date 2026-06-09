# WA-API — Referensi API Lengkap

Dokumen ini adalah referensi semua endpoint WA-API. Untuk contoh integrasi siap-pakai di framework tertentu, lihat:

- [Integrasi Laravel](integrations/laravel.md)
- [Integrasi CodeIgniter 4](integrations/codeigniter.md)
- [Integrasi Express.js](integrations/expressjs.md)

---

## Konsep dasar

WA-API punya **dua jenis autentikasi**:

| Untuk apa | Auth | Header |
| --- | --- | --- |
| Kirim pesan / cek nomor dari server kamu (gaya Fonnte) | **Token Device** | `Authorization: <device_token>` |
| Dashboard (kelola device, broadcast, riwayat) | **Sanctum** (login) | `Authorization: Bearer <sanctum_token>` |

- **Token Device** didapat dari dashboard tiap device, atau via `POST /api/devices`. Token ini yang dipakai aplikasi/server kamu.
- **Sanctum token** didapat dari `POST /api/login` atau `POST /api/register`.

Base URL default: `http://localhost:8000/api` (sesuaikan dengan domain produksimu).

### Format nomor

Nomor tujuan otomatis dinormalisasi:

- `08123456789` → `628123456789` (awalan `0` → kode negara, default `62`)
- `+62 812-3456-789` → `62812345689`
- Sudah `62…` → dipakai apa adanya

Ubah default lewat `DEFAULT_COUNTRY_CODE` di `.env`.

---

## 1. Kirim Pesan — `POST /api/send`

Endpoint utama (gaya Fonnte). Autentikasi: **token device**.

```
Authorization: <DEVICE_TOKEN>
Content-Type: application/x-www-form-urlencoded   (atau application/json)
```

### Parameter

| Param | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `target` | string | ya* | Nomor tujuan. Bisa **banyak** dipisah koma/baris: `0811...,0812...,0813...` |
| `message` | string | untuk `text` | Isi pesan teks / caption media. Mendukung placeholder `{name}` dst. |
| `type` | string | tidak | `text` (default), `image`, `video`, `audio`, `document`, `location` |
| `url` | string | untuk media | URL file publik (image/video/audio/document) |
| `filename` | string | tidak | Nama file untuk `document` |
| `mimetype` | string | tidak | Paksa MIME (mis. `application/pdf`) |
| `latitude` `longitude` | number | untuk `location` | Koordinat |
| `delay` | int (detik) | tidak | Tampilkan "mengetik…" sekian detik sebelum kirim (0–30) |
| `delay_min` `delay_max` | int (detik) | tidak | Jeda acak antar pesan saat bulk (anti-banned). Default 3–8 |
| `schedule` | datetime | tidak | Jadwalkan kirim (ISO-8601 / `2026-06-10 09:00`) |
| `name` | string | tidak | Nilai untuk `{name}` saat 1 target |
| `recipients` | array | tidak* | Alternatif `target`: array objek personalisasi (lihat di bawah) |

\* wajib salah satu antara `target` atau `recipients`.

### Perilaku

- **1 tujuan, tanpa jadwal** → dikirim langsung (sinkron), respons memuat `wa_message_id`.
- **Banyak tujuan / ada `schedule` / `recipients`** → dibuat **broadcast** dan diproses queue. Respons memuat `broadcast_id`.

> Bulk & terjadwal butuh **queue worker** (`php artisan queue:work`). Terjadwal juga butuh **scheduler** (`php artisan schedule:work`). Keduanya sudah jalan otomatis kalau kamu pakai `composer dev`.

### Contoh — teks tunggal

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: DEVICE_TOKEN" \
  -d "target=08123456789" \
  -d "message=Halo dari WA-API"
```

```json
{ "status": true, "message": "Pesan terkirim", "id": 12, "target": "628123456789", "wa_message_id": "3EB0..." }
```

### Contoh — gambar

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: DEVICE_TOKEN" \
  -d "type=image" \
  -d "target=08123456789" \
  -d "url=https://example.com/promo.jpg" \
  -d "message=Promo spesial untuk kamu!"
```

### Contoh — dokumen

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: DEVICE_TOKEN" \
  -d "type=document" \
  -d "target=08123456789" \
  -d "url=https://example.com/invoice.pdf" \
  -d "filename=Invoice-001.pdf" \
  -d "message=Invoice kamu terlampir"
```

### Contoh — lokasi

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: DEVICE_TOKEN" \
  -d "type=location" -d "target=08123456789" \
  -d "latitude=-6.200000" -d "longitude=106.816666"
```

### Contoh — bulk sederhana (banyak nomor, pesan sama)

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: DEVICE_TOKEN" \
  -d "target=08111111111,08122222222,08133333333" \
  -d "message=Pengumuman: toko tutup tanggal merah."
```

```json
{ "status": true, "message": "Broadcast sedang diproses", "broadcast_id": 7, "total": 3, "queued": true }
```

### Contoh — bulk personalisasi (`recipients` + placeholder)

Kirim sebagai JSON:

```json
POST /api/send
Authorization: DEVICE_TOKEN
Content-Type: application/json

{
  "type": "text",
  "message": "Halo {name}, tagihan kamu Rp{tagihan} jatuh tempo {jatuh_tempo}.",
  "delay_min": 5,
  "delay_max": 12,
  "recipients": [
    { "target": "08111111111", "name": "Budi", "vars": { "tagihan": "150.000", "jatuh_tempo": "10 Juni" } },
    { "target": "08122222222", "name": "Sari", "vars": { "tagihan": "320.000", "jatuh_tempo": "11 Juni" } }
  ]
}
```

Placeholder `{name}` diambil dari `name`; placeholder lain (`{tagihan}`, `{jatuh_tempo}`) dari `vars`. Tidak case-sensitive.

### Contoh — terjadwal

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: DEVICE_TOKEN" \
  -d "target=08123456789" \
  -d "message=Selamat pagi!" \
  -d "schedule=2026-06-10 07:00:00"
```

```json
{ "status": true, "message": "Broadcast dijadwalkan", "broadcast_id": 8, "total": 1, "scheduled_at": "2026-06-10T07:00:00+07:00", "queued": true }
```

---

## 2. Cek Nomor WhatsApp — `POST /api/check-number`

Autentikasi: **token device**. Cek apakah nomor terdaftar di WhatsApp.

```bash
curl -X POST http://localhost:8000/api/check-number \
  -H "Authorization: DEVICE_TOKEN" \
  -d "number=08123456789"
```

Banyak nomor sekaligus (JSON):

```json
{ "numbers": ["08123456789", "08129999999"] }
```

Respons:

```json
{
  "status": true,
  "results": [
    { "number": "628123456789", "exists": true,  "jid": "628123456789@s.whatsapp.net" },
    { "number": "628129999999", "exists": false, "jid": null }
  ]
}
```

---

## 3. Webhook Pesan Masuk

Isi **Webhook URL** pada device (lewat dashboard atau `PUT /api/devices/{id}`). Setiap pesan masuk di-`POST` ke URL tersebut (pengiriman via queue, retry 3×).

```json
{
  "device_id": 1,
  "device": "CS Toko",
  "from": "628123456789",
  "to": "628987654321",
  "type": "text",
  "message": "Halo",
  "media_url": null,
  "mime": null,
  "filename": null,
  "latitude": null,
  "longitude": null,
  "meta": { "pushname": "Budi", "is_group": false },
  "wa_message_id": "3EB0...",
  "timestamp": "2026-06-09T10:00:00+07:00"
}
```

- Untuk pesan media (`type` = `image`/`document`/dst), `media_url` berisi URL file yang bisa kamu unduh dari gateway.
- Pesan grup hanya diteruskan jika `FORWARD_GROUPS=true` di `gateway/.env`.

### Verifikasi tanda tangan (opsional tapi disarankan)

Jika `WEBHOOK_SECRET` di-set, tiap request membawa header:

```
X-WA-Signature: sha256=<hmac_sha256(raw_body, WEBHOOK_SECRET)>
```

Verifikasi di sisi penerima dengan membandingkan HMAC-SHA256 dari **raw body** memakai secret yang sama. Contoh per-framework ada di panduan integrasi.

---

## 4. Status Pengiriman (delivery / read)

Status pesan keluar diperbarui otomatis oleh gateway:

```
pending → sent → delivered → read
```

Tercermin di kolom `status`, `delivered_at`, `read_at` pada riwayat pesan (`GET /api/messages`).

---

## 5. Endpoint Dashboard (Sanctum)

Header: `Authorization: Bearer <sanctum_token>`

### Auth

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| POST | `/api/register` | Daftar → `{ user, token }` |
| POST | `/api/login` | Login → `{ user, token }` |
| GET | `/api/me` | Profil user |
| POST | `/api/logout` | Logout |
| GET | `/api/stats` | Ringkasan: jumlah device, pesan, broadcast |

### Device

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/api/devices` | Daftar device |
| POST | `/api/devices` | Buat device (`name`, `webhook_url?`) |
| GET | `/api/devices/{id}` | Detail device |
| PUT | `/api/devices/{id}` | Update (`name`, `webhook_url`) |
| DELETE | `/api/devices/{id}` | Hapus device |
| POST | `/api/devices/{id}/connect` | Mulai sesi (hasilkan QR) |
| GET | `/api/devices/{id}/qr` | Ambil QR + status (untuk polling) |
| POST | `/api/devices/{id}/disconnect` | Putus koneksi |
| POST | `/api/devices/{id}/regenerate-token` | Ganti token device |
| POST | `/api/devices/{id}/send` | Kirim pesan dari dashboard (text/media/location) |
| GET | `/api/devices/{id}/profile` | Info akun WA terhubung (nama, nomor, foto) |
| POST | `/api/devices/{id}/check-number` | Cek nomor (`number` / `numbers[]`) |

### Broadcast (bulk & CSV)

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/api/broadcasts` | Daftar broadcast (+ progres `total/sent/failed`) |
| POST | `/api/broadcasts` | Buat broadcast — **JSON recipients** atau **upload CSV** |
| GET | `/api/broadcasts/{id}` | Detail + daftar penerima |
| DELETE | `/api/broadcasts/{id}` | Batalkan broadcast |

#### Import CSV

`POST /api/broadcasts` dengan `multipart/form-data`:

| Field | Keterangan |
| --- | --- |
| `device_id` | Device pengirim |
| `file` | File `.csv` (lihat format) |
| `message` | Template pesan, mis. `Halo {name}, poin kamu {poin}` |
| `type`, `url`, `filename`, `latitude`, `longitude` | Opsional (untuk media/lokasi) |
| `delay_min`, `delay_max` | Jeda acak antar pesan (detik) |
| `schedule` | Opsional, jadwalkan |
| `name` | Label broadcast (opsional) |

**Format CSV** — baris pertama header. Salah satu kolom harus berupa nomor (`target`/`number`/`phone`/`nomor`/`no`/`no_hp`/`hp`/`msisdn`/`whatsapp`/`wa`). Kolom `name` → `{name}`. Kolom lain jadi placeholder.

```csv
nomor,name,poin,kota
08111111111,Budi,1200,Jakarta
08122222222,Sari,800,Bandung
```

Dengan template `Halo {name} dari {kota}, poin kamu {poin}.` → "Halo Budi dari Jakarta, poin kamu 1200."

> Delimiter `,` atau `;` dideteksi otomatis (Excel Indonesia sering pakai `;`).

### Riwayat Pesan

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/api/messages` | Riwayat (paginasi). Filter: `device_id`, `direction` (`in`/`out`) |

---

## 6. Kode Status & Error

| HTTP | Arti |
| --- | --- |
| `200` | Sukses (kirim langsung) |
| `202` | Diterima & di-queue (broadcast/terjadwal) |
| `401` | Token device/sanctum tidak valid |
| `409` | Device belum terhubung |
| `422` | Validasi gagal (lihat `message`/`errors`) |
| `502` | Gateway error / gagal kirim |

Format error gaya Fonnte: `{ "status": false, "message": "...", "error": "..." }`.

---

## 7. Catatan & batasan

- **Baileys = WhatsApp tidak resmi.** Risiko nomor diblokir bila spam. Gunakan `delay_min/delay_max` untuk bulk.
- File media keluar dikirim **lewat URL** (harus bisa diakses publik oleh gateway).
- File media masuk diunduh gateway & disajikan di `GATEWAY_PUBLIC_URL/media/...`.
- Sesi tersimpan di `gateway/sessions/<device_id>/`, otomatis pulih saat gateway restart.
