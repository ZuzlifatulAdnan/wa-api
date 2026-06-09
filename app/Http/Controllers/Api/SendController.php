<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\BroadcastService;
use App\Services\MessageDispatcher;
use App\Support\PhoneNumber;
use App\Support\Template;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Public, Fonnte-style send endpoint — authenticated by the device API token.
 *
 *   POST /api/send
 *   Header:  Authorization: <device_api_token>     (or form field `token`)
 *   Body:    target, message, [type], [url], [filename], [latitude], [longitude],
 *            [delay], [schedule], [name], [recipients]
 *
 * Behaviour:
 *  - 1 target, no schedule         -> sent immediately (synchronous, returns wa_message_id)
 *  - many targets / CSV / schedule -> queued as a broadcast (returns broadcast_id)
 */
class SendController extends Controller
{
    private const MEDIA_TYPES = ['image', 'video', 'audio', 'document'];

    public function send(
        Request $request,
        MessageDispatcher $dispatcher,
        BroadcastService $broadcasts
    ): JsonResponse {
        $device = Device::with('user')->where('api_token', $this->resolveToken($request))->first();

        if (! $device) {
            return response()->json(['status' => false, 'message' => 'Invalid token'], 401);
        }

        if ($device->user && ($reason = $device->user->accessDenialReason()) !== null) {
            return response()->json(['status' => false, 'message' => $reason], 402);
        }

        $validator = Validator::make($request->all(), [
            'target' => ['required_without:recipients', 'string', 'max:10000'],
            'recipients' => ['sometimes', 'array', 'min:1'],
            'recipients.*.target' => ['required', 'string', 'max:30'],
            'recipients.*.name' => ['nullable', 'string', 'max:255'],
            'recipients.*.vars' => ['nullable', 'array'],
            'type' => ['nullable', 'in:text,image,video,audio,document,location'],
            'message' => ['nullable', 'string'],
            'url' => ['nullable', 'url', 'max:2048'],
            'filename' => ['nullable', 'string', 'max:255'],
            'mimetype' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delay' => ['nullable', 'integer', 'min:0', 'max:30'],
            'delay_min' => ['nullable', 'integer', 'min:0', 'max:120'],
            'delay_max' => ['nullable', 'integer', 'min:0', 'max:300'],
            'name' => ['nullable', 'string', 'max:255'],
            'schedule' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if ($error = $this->validateForType($data)) {
            return response()->json(['status' => false, 'message' => $error], 422);
        }

        $recipients = $this->resolveRecipients($data);

        if ($recipients === []) {
            return response()->json(['status' => false, 'message' => 'Tidak ada nomor tujuan yang valid'], 422);
        }

        $scheduled = ! empty($data['schedule']);
        $spec = $this->buildSpec($data);
        $message = $data['message'] ?? null;

        // ---- Immediate single send (Fonnte-compatible response) -------------
        if (count($recipients) === 1 && ! $scheduled) {
            if ($device->status !== 'connected') {
                return $this->notConnected();
            }

            $r = $recipients[0];
            $spec['text'] = Template::render((string) $message, $this->placeholders($r));

            $result = $dispatcher->send($device, $r['target'], $spec);
            $msg = $result['message'];

            if (! $result['sent']) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal mengirim pesan',
                    'error' => $result['error'],
                ], 502);
            }

            return response()->json([
                'status' => true,
                'message' => 'Pesan terkirim',
                'id' => $msg->id,
                'target' => $msg->to,
                'wa_message_id' => $msg->wa_message_id,
            ]);
        }

        // ---- Bulk / scheduled -> broadcast ----------------------------------
        if (! $scheduled && $device->status !== 'connected') {
            return $this->notConnected();
        }

        $broadcast = $broadcasts->create($device, $spec, $message, $recipients, [
            'delay_min' => $data['delay_min'] ?? 3,
            'delay_max' => $data['delay_max'] ?? 8,
            'scheduled_at' => $data['schedule'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'message' => $scheduled ? 'Broadcast dijadwalkan' : 'Broadcast sedang diproses',
            'broadcast_id' => $broadcast->id,
            'total' => $broadcast->total,
            'scheduled_at' => $broadcast->scheduled_at?->toIso8601String(),
            'queued' => true,
        ], 202);
    }

    /** Build the per-message spec (everything except the rendered text). */
    private function buildSpec(array $data): array
    {
        $type = $data['type'] ?? 'text';
        $spec = ['type' => $type];

        if (in_array($type, self::MEDIA_TYPES, true)) {
            $spec['url'] = $data['url'];
        }
        if ($type === 'document' && ! empty($data['filename'])) {
            $spec['filename'] = $data['filename'];
        }
        if (! empty($data['mimetype'])) {
            $spec['mimetype'] = $data['mimetype'];
        }
        if ($type === 'location') {
            $spec['latitude'] = $data['latitude'];
            $spec['longitude'] = $data['longitude'];
        }
        if (! empty($data['delay'])) {
            $spec['delay'] = (int) $data['delay'] * 1000; // seconds -> ms (typing indicator)
        }

        return $spec;
    }

    /** @return string|null  An error message if the body is invalid for its type. */
    private function validateForType(array $data): ?string
    {
        $type = $data['type'] ?? 'text';

        if ($type === 'text' && empty($data['message'])) {
            return 'Field "message" wajib diisi untuk pesan teks';
        }
        if (in_array($type, self::MEDIA_TYPES, true) && empty($data['url'])) {
            return "Field \"url\" wajib diisi untuk type \"{$type}\"";
        }
        if ($type === 'location' && (! isset($data['latitude']) || ! isset($data['longitude']))) {
            return 'Field "latitude" dan "longitude" wajib diisi untuk type "location"';
        }

        return null;
    }

    /** @return array<int, array{target: string, name: ?string, vars: array}> */
    private function resolveRecipients(array $data): array
    {
        if (! empty($data['recipients'])) {
            return collect($data['recipients'])
                ->map(fn ($r) => [
                    'target' => PhoneNumber::normalize((string) $r['target']),
                    'name' => $r['name'] ?? null,
                    'vars' => $r['vars'] ?? [],
                ])
                ->filter(fn ($r) => $r['target'] !== '')
                ->values()
                ->all();
        }

        $name = $data['name'] ?? null;

        return collect(PhoneNumber::parseList((string) ($data['target'] ?? '')))
            ->map(fn ($num) => ['target' => $num, 'name' => $name, 'vars' => []])
            ->all();
    }

    private function placeholders(array $recipient): array
    {
        return array_merge(['name' => $recipient['name'] ?? ''], $recipient['vars'] ?? []);
    }

    private function notConnected(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => 'Device tidak terhubung. Hubungkan device terlebih dahulu.',
        ], 409);
    }

    private function resolveToken(Request $request): ?string
    {
        $header = $request->header('Authorization');

        if ($header) {
            return trim(preg_replace('/^Bearer\s+/i', '', $header));
        }

        return $request->input('token');
    }
}
