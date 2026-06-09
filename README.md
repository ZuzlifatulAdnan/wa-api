# WA-API — WhatsApp API Gateway (mirip Fonnte)

Gateway WhatsApp API self-hosted. **Laravel 13** (REST API + dashboard) + **Vue 3 / Tailwind v4** (frontend) + **Node.js / Baileys** (mesin WhatsApp). Multi-user: tiap user punya device & token API sendiri, lengkap dengan scan QR, kirim pesan via API gaya Fonnte, log pesan, dan webhook pesan masuk.

## ✨ Fitur

- **Kirim pesan**: teks, **gambar/video/audio/dokumen** (via URL), **lokasi**.
- **Bulk / blast** ke banyak nomor sekaligus + **import CSV** + **personalisasi placeholder** (`{name}`, dan kolom CSV apa pun).
- **Jadwal kirim** (schedule) & **jeda acak anti-banned** antar pesan.
- **Cek nomor** terdaftar di WhatsApp (validasi sebelum kirim).
- **Webhook pesan masuk** (teks + media) dengan **tanda tangan HMAC** & pengiriman via queue + retry.
- **Status pengiriman**: `sent → delivered → read`.
- **Profil device**, statistik dashboard, riwayat pesan.

📖 **Dokumentasi lengkap:**
- [Referensi API](docs/API.md) — semua endpoint, parameter, contoh, format CSV, webhook.
- Integrasi: [Laravel](docs/integrations/laravel.md) · [CodeIgniter 4](docs/integrations/codeigniter.md) · [Express.js](docs/integrations/expressjs.md)

```
┌────────────┐   REST/Sanctum   ┌──────────────┐   HTTP+secret   ┌─────────────────┐
│ Vue + TW   │ ───────────────► │  Laravel API │ ◄─────────────► │  Node Gateway   │
│ (dashboard)│                  │  (this repo) │   webhook ◄──── │  (Baileys / WA) │
└────────────┘                  └──────────────┘                 └─────────────────┘
                                       │  SQLite                        │  WhatsApp Web
```

## Komponen

| Folder         | Isi                                                          |
| -------------- | ----------------------------------------------------------- |
| root (Laravel) | REST API, auth (Sanctum), dashboard Vue, database (SQLite)  |
| `gateway/`     | Service Node.js (Baileys) — koneksi WhatsApp, QR, kirim/terima |

---

## Prasyarat

- PHP 8.3+, Composer
- Node.js 18+ & npm
- MySQL (mis. lewat Laragon/XAMPP) — database default: `wa_api`

## Instalasi

```bash
# 1. Dependencies Laravel + frontend
composer install
npm install

# 2. Environment (jika .env belum ada)
cp .env.example .env
php artisan key:generate

# 3. Database (MySQL)
#    Pastikan MySQL berjalan, lalu buat database:
#      CREATE DATABASE wa_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
#    Sesuaikan DB_DATABASE/DB_USERNAME/DB_PASSWORD di .env, lalu:
php artisan migrate
php artisan db:seed        # membuat user login default

# 4. Gateway (Node)
cd gateway
npm install
cp .env.example .env   # samakan GATEWAY_SECRET dengan .env Laravel!
cd ..
```

### Login default (dari seeder)

| Email                | Password      |
| -------------------- | ------------- |
| `admin@wa-api.test`  | `password123` |

> Atau daftar akun baru sendiri lewat halaman **Daftar**.

> **Penting:** `GATEWAY_SECRET` di file `.env` (Laravel) **harus sama** dengan `gateway/.env`. Saat scaffold otomatis, keduanya sudah diisi nilai yang sama.

## Menjalankan

### Cara cepat (semua sekaligus)

```bash
composer dev
```

Menjalankan: Laravel server + queue + log + Vite + **gateway** secara paralel.

### Manual (3 terminal)

```bash
# Terminal 1 — Laravel API
php artisan serve

# Terminal 2 — Frontend (Vite dev / hot reload)
npm run dev

# Terminal 3 — Gateway WhatsApp
cd gateway && npm start
```

Buka **http://localhost:8000** → daftar akun → **Tambah Device** → **Kelola** → **Hubungkan** → scan QR dengan WhatsApp (Perangkat Tertaut → Tautkan Perangkat).

Untuk produksi frontend: `npm run build`.

---

## API gaya Fonnte

Kirim pesan dari aplikasi/server kamu memakai **token device** (lihat di dashboard).

```bash
curl -X POST http://localhost:8000/api/send \
  -H "Authorization: <TOKEN_DEVICE>" \
  -d "target=08123456789" \
  -d "message=Halo dari WA-API"
```

| Param     | Keterangan                                       |
| --------- | ------------------------------------------------ |
| `target`  | Nomor tujuan (awalan `0` otomatis jadi `62`). Banyak nomor: pisah koma |
| `message` | Isi pesan teks / caption media                   |
| `type`    | `text` (default), `image`, `video`, `audio`, `document`, `location` |
| `url`     | URL media (untuk type media)                     |
| `schedule`| Jadwalkan kirim (opsional)                       |

Respon sukses:

```json
{ "status": true, "message": "Pesan terkirim", "id": 12, "wa_message_id": "3EB0..." }
```

> Daftar parameter lengkap (media, bulk, **import CSV**, **placeholder `{name}`**, schedule, cek nomor) ada di **[docs/API.md](docs/API.md)**.

### Webhook pesan masuk

Isi **Webhook URL** pada device. Setiap pesan masuk akan di-`POST` ke URL tersebut:

```json
{
  "device_id": 1,
  "device": "CS Toko",
  "from": "628123456789",
  "to": "628987654321",
  "type": "text",
  "message": "Halo",
  "wa_message_id": "3EB0...",
  "timestamp": "2026-06-09T10:00:00+07:00"
}
```

---

## Daftar Endpoint

### Publik

| Method | Endpoint            | Keterangan                                   |
| ------ | ------------------- | -------------------------------------------- |
| POST   | `/api/register`     | Daftar akun → `{ user, token }`              |
| POST   | `/api/login`        | Login → `{ user, token }`                    |
| POST   | `/api/send`         | Kirim pesan/media/bulk/jadwal (token device) |
| POST   | `/api/check-number` | Cek nomor terdaftar di WA (token device)     |

### Dashboard (header `Authorization: Bearer <sanctum_token>`)

| Method | Endpoint                                | Keterangan                       |
| ------ | --------------------------------------- | -------------------------------- |
| GET    | `/api/me`                               | Profil user                      |
| POST   | `/api/logout`                           | Logout                           |
| GET    | `/api/devices`                          | Daftar device                    |
| POST   | `/api/devices`                          | Buat device                      |
| GET    | `/api/devices/{id}`                     | Detail device                    |
| PUT    | `/api/devices/{id}`                     | Update (nama, webhook)           |
| DELETE | `/api/devices/{id}`                     | Hapus device                     |
| POST   | `/api/devices/{id}/connect`             | Mulai sesi (QR)                  |
| GET    | `/api/devices/{id}/qr`                  | Ambil QR + status (untuk polling)|
| POST   | `/api/devices/{id}/disconnect`          | Putus koneksi                    |
| POST   | `/api/devices/{id}/regenerate-token`    | Ganti token device               |
| POST   | `/api/devices/{id}/send`                | Kirim pesan dari dashboard       |
| GET    | `/api/devices/{id}/profile`             | Info akun WA (nama, nomor, foto) |
| POST   | `/api/devices/{id}/check-number`        | Cek nomor terdaftar di WA        |
| GET    | `/api/stats`                            | Ringkasan device/pesan/broadcast |
| GET    | `/api/broadcasts`                       | Daftar broadcast (+ progres)     |
| POST   | `/api/broadcasts`                       | Buat broadcast / **import CSV**  |
| GET    | `/api/broadcasts/{id}`                  | Detail + daftar penerima         |
| DELETE | `/api/broadcasts/{id}`                  | Batalkan broadcast               |
| GET    | `/api/messages`                         | Riwayat pesan (paginasi)         |

### Internal (gateway → Laravel, header `x-gateway-secret`)

| Method | Endpoint                      | Keterangan                       |
| ------ | ----------------------------- | -------------------------------- |
| POST   | `/api/internal/gateway-event` | Event: qr / connected / disconnected / message / **status** |

---

## Catatan

- **Baileys = WhatsApp tidak resmi.** Pakai untuk kebutuhan pribadi/legit; ada risiko nomor diblokir bila spam. Pakai `delay_min/delay_max` untuk bulk.
- Sesi WhatsApp tersimpan di `gateway/sessions/<device_id>/` dan otomatis dipulihkan saat gateway restart.
- **Bulk & terjadwal butuh queue worker** (`php artisan queue:work`) — terjadwal juga butuh `php artisan schedule:work`. Keduanya sudah otomatis di `composer dev`.
- Webhook pesan masuk dikirim via **queued job** (retry 3×) dan bisa ditandatangani **HMAC** (`WEBHOOK_SECRET`).
- Media masuk diunduh gateway & disajikan di `GATEWAY_PUBLIC_URL/media/...`.
- Default `DEFAULT_COUNTRY_CODE=62` (Indonesia) — ubah sesuai negara (ada di `.env` Laravel & `gateway/.env`).

## Struktur kode utama

```
app/
  Http/Controllers/Api/   Auth, Device, Message, Send, Number, Broadcast,
                          Stats, GatewayWebhook
  Http/Middleware/        VerifyGatewaySecret
  Models/                 User, Device, Message, Broadcast, BroadcastRecipient
  Services/               GatewayService, MessageDispatcher, BroadcastService
  Jobs/                   ProcessBroadcast (bulk), ForwardWebhook (HMAC + retry)
  Support/                PhoneNumber (normalisasi), Template (placeholder)
  Console/Commands/       DispatchScheduledBroadcasts (broadcasts:dispatch-due)
routes/api.php            semua endpoint   ·   routes/console.php  scheduler
docs/                     API.md + integrations/{laravel,codeigniter,expressjs}.md
resources/js/             aplikasi Vue (pages, layouts, stores, lib)
gateway/src/              server.js, whatsapp.js (Baileys), notify.js, config.js
```
