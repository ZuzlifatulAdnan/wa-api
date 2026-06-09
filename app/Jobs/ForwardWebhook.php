<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Delivers an incoming-message payload to a device's user-configured webhook URL.
 * Retries with backoff; when a signing secret is configured the body is signed
 * with HMAC-SHA256 (header `X-WA-Signature: sha256=<hex>`) so the receiver can
 * verify the request really came from this gateway.
 */
class ForwardWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** Seconds to wait between attempts. */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public string $url,
        public array $payload,
        public ?string $secret = null,
    ) {}

    public function handle(): void
    {
        $json = json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $request = Http::timeout(15)->withHeaders(['Content-Type' => 'application/json']);

        if (! empty($this->secret)) {
            $request = $request->withHeaders([
                'X-WA-Signature' => 'sha256='.hash_hmac('sha256', $json, $this->secret),
            ]);
        }

        $request->withBody($json, 'application/json')->post($this->url)->throw();
    }

    public function failed(\Throwable $e): void
    {
        Log::warning("Webhook delivery to {$this->url} failed: ".$e->getMessage());
    }
}
