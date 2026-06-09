# Integrasi WA-API dengan Laravel

Panduan memakai WA-API dari **aplikasi Laravel kamu sendiri** (sebagai client). Cocok untuk notifikasi order, OTP, reminder, blast, dll.

> Yang kamu butuhkan: **Base URL** WA-API (mis. `http://localhost:8000`) dan **Token Device** (dari dashboard WA-API).

---

## 1. Konfigurasi

`.env` aplikasi Laravel kamu:

```env
WA_API_URL=http://localhost:8000
WA_API_TOKEN=token_device_kamu
WA_WEBHOOK_SECRET=secret_yang_sama_dengan_WA-API   # opsional
```

`config/services.php`:

```php
'waapi' => [
    'url'   => env('WA_API_URL'),
    'token' => env('WA_API_TOKEN'),
    'webhook_secret' => env('WA_WEBHOOK_SECRET'),
],
```

---

## 2. Service client

`app/Services/WaApi.php`:

```php
<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class WaApi
{
    protected function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.waapi.url'), '/').'/api')
            ->withHeaders(['Authorization' => config('services.waapi.token')])
            ->acceptJson()
            ->timeout(30);
    }

    /** Kirim teks ke satu nomor. */
    public function sendText(string $target, string $message): array
    {
        return $this->client()->asForm()
            ->post('/send', compact('target', 'message'))
            ->throw()->json();
    }

    /** Kirim media (image|video|audio|document) via URL. */
    public function sendMedia(string $target, string $type, string $url, ?string $caption = null, ?string $filename = null): array
    {
        return $this->client()->asForm()->post('/send', array_filter([
            'target'   => $target,
            'type'     => $type,
            'url'      => $url,
            'message'  => $caption,
            'filename' => $filename,
        ]))->throw()->json();
    }

    /** Kirim lokasi. */
    public function sendLocation(string $target, float $lat, float $lng): array
    {
        return $this->client()->asForm()->post('/send', [
            'target' => $target, 'type' => 'location',
            'latitude' => $lat, 'longitude' => $lng,
        ])->throw()->json();
    }

    /** Bulk personalisasi: $recipients = [['target'=>, 'name'=>, 'vars'=>[...]], ...] */
    public function broadcast(string $template, array $recipients, array $opts = []): array
    {
        return $this->client()->post('/send', array_merge([
            'type'       => 'text',
            'message'    => $template,
            'recipients' => $recipients,
        ], $opts))->throw()->json();
    }

    /** Jadwalkan pesan (datetime ISO-8601 atau "Y-m-d H:i:s"). */
    public function schedule(string $target, string $message, string $when): array
    {
        return $this->client()->asForm()->post('/send', [
            'target' => $target, 'message' => $message, 'schedule' => $when,
        ])->throw()->json();
    }

    /** Cek nomor terdaftar di WhatsApp. */
    public function checkNumber(string|array $numbers): array
    {
        $payload = is_array($numbers) ? ['numbers' => $numbers] : ['number' => $numbers];

        return $this->client()->post('/check-number', $payload)->throw()->json('results', []);
    }
}
```

---

## 3. Pemakaian

```php
use App\Services\WaApi;

$wa = app(WaApi::class);

// Notifikasi order
$wa->sendText('08123456789', "Pesanan #1234 kamu sedang diproses ✅");

// Kirim invoice PDF
$wa->sendMedia('08123456789', 'document',
    url('storage/invoices/INV-1234.pdf'), 'Invoice kamu', 'INV-1234.pdf');

// Blast personalisasi
$wa->broadcast('Halo {name}, promo {kode} berlaku sampai {tgl}!', [
    ['target' => '08111111111', 'name' => 'Budi', 'vars' => ['kode' => 'HEMAT10', 'tgl' => '30 Juni']],
    ['target' => '08122222222', 'name' => 'Sari', 'vars' => ['kode' => 'HEMAT20', 'tgl' => '30 Juni']],
], ['delay_min' => 5, 'delay_max' => 10]);

// Cek nomor sebelum kirim
$results = $wa->checkNumber('08123456789');
if (! ($results[0]['exists'] ?? false)) {
    // nomor tidak punya WhatsApp
}
```

### Sebagai Notification channel (opsional)

```php
// app/Notifications/OrderShipped.php — di dalam toArray/custom channel:
app(\App\Services\WaApi::class)->sendText(
    $notifiable->phone,
    "Pesanan {$this->order->code} sudah dikirim 🚚"
);
```

---

## 4. Menerima webhook (pesan masuk) di Laravel

Set **Webhook URL** device di WA-API ke endpoint kamu, mis. `https://app-kamu.test/webhook/wa`.

`routes/api.php`:

```php
Route::post('/webhook/wa', \App\Http\Controllers\WaWebhookController::class);
```

`app/Http/Controllers/WaWebhookController.php`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WaWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        // 1) Verifikasi tanda tangan (jika WEBHOOK_SECRET di-set di WA-API)
        $secret = config('services.waapi.webhook_secret');
        if ($secret) {
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            if (! hash_equals($expected, (string) $request->header('X-WA-Signature'))) {
                abort(401, 'Invalid signature');
            }
        }

        // 2) Proses pesan masuk
        $from = $request->input('from');         // 628123456789
        $text = $request->input('message');
        $type = $request->input('type');         // text|image|document|...
        $media = $request->input('media_url');   // URL file (jika ada)

        // ... simpan / auto-reply / dsb.
        // Contoh auto-reply:
        if (str_contains(strtolower((string) $text), 'menu')) {
            app(\App\Services\WaApi::class)->sendText($from, "Menu kami: ...");
        }

        return response()->json(['ok' => true]);
    }
}
```

> Pengecualian CSRF: endpoint webhook ada di `routes/api.php` (tanpa CSRF). Kalau kamu taruh di `web.php`, tambahkan path ke `$except` pada middleware CSRF.

---

## 5. Tips produksi

- Bungkus pemanggilan WA-API di dalam **queued job** agar request user tidak menunggu jaringan.
- Tangani exception `Illuminate\Http\Client\RequestException` (mis. device sedang `disconnected` → HTTP 409).
- Untuk blast besar, cukup panggil `broadcast()` sekali — WA-API yang mengatur antrian & jeda anti-banned.
