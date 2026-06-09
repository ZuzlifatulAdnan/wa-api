<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Thin HTTP client for the Node.js (Baileys) gateway.
 * Every method throws Illuminate\Http\Client\RequestException on a non-2xx
 * response or connection failure — callers are expected to catch and translate.
 */
class GatewayService
{
    protected function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('gateway.url'), '/'))
            ->withHeaders(['x-gateway-secret' => config('gateway.secret')])
            ->acceptJson()
            ->timeout(60);
    }

    public function start(int $deviceId): array
    {
        return $this->client()->post("/sessions/{$deviceId}/start")->throw()->json();
    }

    public function status(int $deviceId): array
    {
        return $this->client()->get("/sessions/{$deviceId}/status")->throw()->json();
    }

    /**
     * Send a message. $spec is a normalised payload understood by the gateway:
     *   ['type' => 'text', 'text' => '...']
     *   ['type' => 'image', 'url' => '...', 'caption' => '...']
     *   ['type' => 'document', 'url' => '...', 'filename' => 'a.pdf']
     *   ['type' => 'location', 'latitude' => -6.2, 'longitude' => 106.8]
     * Optional: 'delay' (ms of "typing…" before sending).
     */
    public function send(int $deviceId, string $to, array $spec): array
    {
        return $this->client()
            ->post("/sessions/{$deviceId}/send", array_merge(['to' => $to], $spec))
            ->throw()
            ->json();
    }

    /**
     * Check whether numbers are registered on WhatsApp.
     *
     * @param  string[]  $numbers
     * @return array<int, array{number: string, exists: bool, jid: ?string}>
     */
    public function check(int $deviceId, array $numbers): array
    {
        return $this->client()
            ->post("/sessions/{$deviceId}/check", ['numbers' => array_values($numbers)])
            ->throw()
            ->json('results', []);
    }

    public function profile(int $deviceId): array
    {
        return $this->client()->get("/sessions/{$deviceId}/profile")->throw()->json();
    }

    public function logout(int $deviceId): array
    {
        return $this->client()->post("/sessions/{$deviceId}/logout")->throw()->json();
    }
}
