<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Message;

/**
 * Sends a message (text or media) through the gateway and records it in the
 * messages log. Shared by the public send endpoint, the dashboard, and broadcasts.
 */
class MessageDispatcher
{
    public function __construct(private readonly GatewayService $gateway) {}

    /**
     * @param  array  $spec  Normalised payload:
     *   type (text|image|video|audio|document|location), text, url, filename,
     *   mimetype, caption, latitude, longitude, ptt, delay (ms)
     * @return array{message: Message, sent: bool, error: ?string}
     */
    public function send(Device $device, string $target, array $spec, ?int $broadcastId = null): array
    {
        $type = $spec['type'] ?? 'text';
        $body = $spec['text'] ?? $spec['caption'] ?? null;

        $message = Message::create([
            'device_id' => $device->id,
            'broadcast_id' => $broadcastId,
            'direction' => 'out',
            'from' => $device->phone,
            'to' => $target,
            'type' => $type,
            'body' => $body,
            'media_url' => $spec['url'] ?? null,
            'mime' => $spec['mimetype'] ?? null,
            'filename' => $spec['filename'] ?? null,
            'latitude' => $spec['latitude'] ?? null,
            'longitude' => $spec['longitude'] ?? null,
            'status' => 'pending',
        ]);

        try {
            $result = $this->gateway->send($device->id, $target, $spec);

            $message->update([
                'status' => 'sent',
                'wa_message_id' => $result['wa_message_id'] ?? null,
                'to' => $result['to'] ?? $target,
            ]);

            return ['message' => $message, 'sent' => true, 'error' => null];
        } catch (\Throwable $e) {
            $message->update(['status' => 'failed', 'error' => $this->reason($e)]);

            return ['message' => $message, 'sent' => false, 'error' => $this->reason($e)];
        }
    }

    /** Plain text convenience wrapper (backward compatible). */
    public function sendText(Device $device, string $target, string $text, ?int $broadcastId = null): array
    {
        return $this->send($device, $target, ['type' => 'text', 'text' => $text], $broadcastId);
    }

    /** Pull the gateway's JSON error message out of a failed HTTP response when present. */
    private function reason(\Throwable $e): string
    {
        if ($e instanceof \Illuminate\Http\Client\RequestException) {
            $error = $e->response->json('error');
            if (is_string($error) && $error !== '') {
                return $error;
            }
        }

        return $e->getMessage();
    }
}
