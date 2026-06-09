<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ForwardWebhook;
use App\Models\Device;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives events pushed from the Node.js gateway:
 *   qr | connected | disconnected | message | status
 * Protected by the `gateway.secret` middleware.
 */
class GatewayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required'],
            'event' => ['required', 'string'],
            'data' => ['nullable', 'array'],
        ]);

        $device = Device::find($data['device_id']);

        if (! $device) {
            return response()->json(['ok' => false, 'message' => 'Unknown device'], 404);
        }

        $payload = $data['data'] ?? [];

        match ($data['event']) {
            'qr' => $device->update([
                'status' => 'connecting',
                'qr' => $payload['qr'] ?? null,
            ]),
            'connected' => $device->update([
                'status' => 'connected',
                'qr' => null,
                'phone' => $payload['phone'] ?? $device->phone,
                'last_connected_at' => now(),
            ]),
            'disconnected' => $this->handleDisconnect($device, $payload['reason'] ?? null),
            'message' => $this->handleIncoming($device, $payload),
            'status' => $this->handleStatus($payload),
            default => null,
        };

        return response()->json(['ok' => true]);
    }

    private function handleDisconnect(Device $device, ?string $reason): void
    {
        if ($reason === 'logged_out') {
            $device->update(['status' => 'disconnected', 'qr' => null, 'phone' => null]);
        } else {
            $device->update(['status' => 'connecting']);
        }
    }

    private function handleIncoming(Device $device, array $payload): void
    {
        $message = Message::create([
            'device_id' => $device->id,
            'direction' => 'in',
            'from' => $payload['from'] ?? null,
            'to' => $payload['to'] ?? $device->phone,
            'type' => $payload['type'] ?? 'text',
            'body' => $payload['body'] ?? null,
            'media_url' => $payload['media_url'] ?? null,
            'mime' => $payload['mime'] ?? null,
            'filename' => $payload['filename'] ?? null,
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
            'meta' => array_filter([
                'pushname' => $payload['pushname'] ?? null,
                'is_group' => $payload['is_group'] ?? null,
                'group_jid' => $payload['group_jid'] ?? null,
            ], fn ($v) => $v !== null),
            'status' => 'received',
            'wa_message_id' => $payload['wa_message_id'] ?? null,
        ]);

        if ($device->webhook_url) {
            ForwardWebhook::dispatch(
                $device->webhook_url,
                $this->webhookPayload($device, $message),
                config('gateway.webhook_secret') ?: null,
            );
        }
    }

    /** Update delivery/read status for an outgoing message by its WhatsApp id. */
    private function handleStatus(array $payload): void
    {
        $waId = $payload['wa_message_id'] ?? null;
        $status = $payload['status'] ?? null;

        if (! $waId || ! $status) {
            return;
        }

        $message = Message::where('wa_message_id', $waId)->where('direction', 'out')->first();
        if (! $message) {
            return;
        }

        $updates = [];
        if ($status === 'delivered' && ! $message->delivered_at) {
            $updates = ['status' => 'delivered', 'delivered_at' => now()];
        } elseif ($status === 'read') {
            $updates = ['status' => 'read', 'read_at' => now()];
            $updates['delivered_at'] = $message->delivered_at ?? now();
        }

        if ($updates !== []) {
            $message->update($updates);
        }
    }

    private function webhookPayload(Device $device, Message $message): array
    {
        return [
            'device_id' => $device->id,
            'device' => $device->name,
            'from' => $message->from,
            'to' => $message->to,
            'type' => $message->type,
            'message' => $message->body,
            'media_url' => $message->media_url,
            'mime' => $message->mime,
            'filename' => $message->filename,
            'latitude' => $message->latitude,
            'longitude' => $message->longitude,
            'meta' => $message->meta,
            'wa_message_id' => $message->wa_message_id,
            'timestamp' => $message->created_at?->toIso8601String(),
        ];
    }
}
