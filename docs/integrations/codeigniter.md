# Integrasi WA-API dengan CodeIgniter 4

Panduan memakai WA-API dari **aplikasi CodeIgniter 4 kamu** sebagai client (notifikasi, OTP, blast, dll).

> Yang kamu butuhkan: **Base URL** WA-API (mis. `http://localhost:8000`) dan **Token Device**.

---

## 1. Konfigurasi

Tambahkan ke `.env` aplikasi CI4 kamu:

```env
waapi.url = http://localhost:8000
waapi.token = token_device_kamu
waapi.webhookSecret = secret_yang_sama_dengan_WA-API
```

Buat `app/Config/WaApi.php`:

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class WaApi extends BaseConfig
{
    public string $url = 'http://localhost:8000';
    public string $token = '';
    public string $webhookSecret = '';
}
```

CI4 otomatis menimpa properti dari `.env` (prefix `waapi.`).

---

## 2. Service client

CodeIgniter punya **CURLRequest** bawaan (`Services::curlrequest()`).

`app/Libraries/WaApi.php`:

```php
<?php

namespace App\Libraries;

use Config\Services;

class WaApi
{
    protected $http;
    protected string $base;
    protected string $token;

    public function __construct()
    {
        $cfg = config('WaApi');
        $this->base  = rtrim($cfg->url, '/') . '/api';
        $this->token = $cfg->token;
        $this->http  = Services::curlrequest([
            'baseURI' => $this->base . '/',
            'timeout' => 30,
            'http_errors' => false,
        ]);
    }

    protected function post(string $path, array $data, bool $json = false): array
    {
        $options = [
            'headers' => [
                'Authorization' => $this->token,
                'Accept'        => 'application/json',
            ],
        ];
        $options[$json ? 'json' : 'form_params'] = $data;

        $res = $this->http->post(ltrim($path, '/'), $options);

        return json_decode($res->getBody(), true) ?? [];
    }

    /** Kirim teks. */
    public function sendText(string $target, string $message): array
    {
        return $this->post('send', compact('target', 'message'));
    }

    /** Kirim media: type = image|video|audio|document. */
    public function sendMedia(string $target, string $type, string $url, ?string $caption = null, ?string $filename = null): array
    {
        return $this->post('send', array_filter([
            'target' => $target, 'type' => $type, 'url' => $url,
            'message' => $caption, 'filename' => $filename,
        ]));
    }

    /** Bulk personalisasi (JSON). $recipients = [['target'=>,'name'=>,'vars'=>[...]], ...] */
    public function broadcast(string $template, array $recipients, array $opts = []): array
    {
        return $this->post('send', array_merge([
            'type' => 'text', 'message' => $template, 'recipients' => $recipients,
        ], $opts), true);
    }

    /** Jadwalkan. */
    public function schedule(string $target, string $message, string $when): array
    {
        return $this->post('send', compact('target', 'message') + ['schedule' => $when]);
    }

    /** Cek nomor. */
    public function checkNumber(string|array $numbers): array
    {
        $payload = is_array($numbers) ? ['numbers' => $numbers] : ['number' => $numbers];
        $res = $this->post('check-number', $payload, is_array($numbers));

        return $res['results'] ?? [];
    }
}
```

---

## 3. Pemakaian (dari controller)

```php
<?php

namespace App\Controllers;

use App\Libraries\WaApi;

class Order extends BaseController
{
    public function notify()
    {
        $wa = new WaApi();

        // Teks
        $wa->sendText('08123456789', 'Pesanan kamu dikonfirmasi ✅');

        // Dokumen
        $wa->sendMedia('08123456789', 'document',
            base_url('files/invoice.pdf'), 'Invoice kamu', 'INV-1234.pdf');

        // Blast personalisasi
        $wa->broadcast('Halo {name}, voucher {kode} untuk kamu!', [
            ['target' => '08111111111', 'name' => 'Budi', 'vars' => ['kode' => 'A1']],
            ['target' => '08122222222', 'name' => 'Sari', 'vars' => ['kode' => 'B2']],
        ], ['delay_min' => 5, 'delay_max' => 10]);

        return $this->response->setJSON(['ok' => true]);
    }
}
```

---

## 4. Menerima webhook (pesan masuk)

Set **Webhook URL** device di WA-API ke, mis. `https://app-kamu.test/webhook/wa`.

`app/Config/Routes.php`:

```php
$routes->post('webhook/wa', 'Webhook::wa');
```

Kecualikan dari CSRF — di `app/Config/Filters.php`, tambahkan path ke pengecualian filter `csrf`:

```php
public array $globals = [
    'before' => [
        'csrf' => ['except' => ['webhook/wa']],
    ],
];
```

`app/Controllers/Webhook.php`:

```php
<?php

namespace App\Controllers;

use App\Libraries\WaApi;

class Webhook extends BaseController
{
    public function wa()
    {
        $raw  = $this->request->getBody() ?? '';
        $body = json_decode($raw, true) ?? [];

        // 1) Verifikasi tanda tangan (jika WEBHOOK_SECRET aktif)
        $secret = config('WaApi')->webhookSecret;
        if ($secret !== '') {
            $expected = 'sha256=' . hash_hmac('sha256', $raw, $secret);
            $got = $this->request->getHeaderLine('X-WA-Signature');
            if (! hash_equals($expected, $got)) {
                return $this->response->setStatusCode(401)->setJSON(['error' => 'bad signature']);
            }
        }

        // 2) Proses
        $from = $body['from'] ?? '';
        $text = strtolower($body['message'] ?? '');

        if (str_contains($text, 'menu')) {
            (new WaApi())->sendText($from, "Menu: 1) Produk  2) Harga  3) CS");
        }

        return $this->response->setJSON(['ok' => true]);
    }
}
```

---

## 5. Tips

- `http_errors => false` membuat CURLRequest tidak melempar exception pada 4xx/5xx — selalu cek `['status']` di respons.
- Untuk volume besar, jalankan pengiriman lewat **CLI / cron** CI4, atau cukup andalkan broadcast WA-API.
- Pastikan device dalam status `connected` sebelum kirim (respons `409` jika belum).
