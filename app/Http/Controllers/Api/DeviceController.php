<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\GatewayService;
use App\Services\MessageDispatcher;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(private readonly GatewayService $gateway) {}

    public function index(Request $request): Collection
    {
        return $request->user()->devices()->latest()->get();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'webhook_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $device = $request->user()->devices()->create($data);

        return response()->json($device, 201);
    }

    public function show(Request $request, Device $device): Device
    {
        $this->authorizeDevice($request, $device);

        return $device;
    }

    public function update(Request $request, Device $device): Device
    {
        $this->authorizeDevice($request, $device);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'webhook_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $device->update($data);

        return $device;
    }

    public function destroy(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        $this->silently(fn () => $this->gateway->logout($device->id));
        $device->delete();

        return response()->json(['message' => 'Device deleted']);
    }

    /** Trigger the gateway to open a WhatsApp session (produces a QR to scan). */
    public function connect(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        try {
            $state = $this->gateway->start($device->id);
        } catch (\Throwable $e) {
            return $this->gatewayUnavailable($e);
        }

        $device->update(['status' => $state['status'] ?? 'connecting']);

        return response()->json($state);
    }

    /** Live QR + connection status (frontend polls this while the modal is open). */
    public function qr(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        try {
            $state = $this->gateway->status($device->id);

            return response()->json([
                'status' => $state['status'] ?? $device->status,
                'qr' => $state['qr'] ?? $device->qr,
                'phone' => $state['phone'] ?? $device->phone,
            ]);
        } catch (\Throwable $e) {
            // Gateway down — return whatever we have stored.
            return response()->json([
                'status' => $device->status,
                'qr' => $device->qr,
                'phone' => $device->phone,
            ]);
        }
    }

    public function disconnect(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        $this->silently(fn () => $this->gateway->logout($device->id));
        $device->update(['status' => 'disconnected', 'qr' => null, 'phone' => null]);

        return response()->json(['message' => 'Disconnected', 'status' => 'disconnected']);
    }

    public function regenerateToken(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        $device->update(['api_token' => Device::generateToken()]);

        return response()->json(['api_token' => $device->api_token]);
    }

    /** Connected WhatsApp account info (name, number, profile picture). */
    public function profile(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        if ($device->status !== 'connected') {
            return response()->json(['message' => 'Device tidak terhubung.'], 409);
        }

        try {
            return response()->json($this->gateway->profile($device->id));
        } catch (\Throwable $e) {
            return $this->gatewayUnavailable($e);
        }
    }

    /** Check whether one or more numbers are registered on WhatsApp. */
    public function checkNumber(Request $request, Device $device): JsonResponse
    {
        $this->authorizeDevice($request, $device);

        $data = $request->validate([
            'number' => ['required_without:numbers', 'string', 'max:30'],
            'numbers' => ['sometimes', 'array', 'min:1'],
            'numbers.*' => ['string', 'max:30'],
        ]);

        if ($device->status !== 'connected') {
            return response()->json(['message' => 'Device tidak terhubung.'], 409);
        }

        $input = $data['numbers'] ?? [$data['number']];
        $numbers = array_values(array_filter(array_map(
            fn ($n) => \App\Support\PhoneNumber::normalize((string) $n),
            $input
        )));

        try {
            return response()->json(['results' => $this->gateway->check($device->id, $numbers)]);
        } catch (\Throwable $e) {
            return $this->gatewayUnavailable($e);
        }
    }

    /**
     * Fonnte-style send from the dashboard (uses the session, not the device token).
     *
     * Supports: many numbers (1 per line, `number|name|var1|var2` personalisation),
     * media upload (image/video/audio/document) OR media URL, location, country
     * code, random delay range, and scheduling. One recipient & no schedule sends
     * immediately; otherwise it becomes a queued broadcast.
     */
    public function send(
        Request $request,
        MessageDispatcher $dispatcher,
        \App\Services\BroadcastService $broadcasts,
        \App\Services\MediaUploader $uploader,
        Device $device
    ): JsonResponse {
        $this->authorizeDevice($request, $device);

        $data = $request->validate([
            'target' => ['required', 'string', 'max:200000'],
            'message' => ['nullable', 'string'],
            'type' => ['nullable', 'in:text,image,video,audio,document,location'],
            'url' => ['nullable', 'url', 'max:2048'],
            'file' => ['nullable', 'file', 'max:65536'], // 64 MB
            'filename' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'country_code' => ['nullable', 'string', 'max:5'],
            'delay_min' => ['nullable', 'integer', 'min:0', 'max:600'],
            'delay_max' => ['nullable', 'integer', 'min:0', 'max:600'],
            'schedule' => ['nullable', 'date'],
        ]);

        $scheduled = ! empty($data['schedule']);

        if ($device->status !== 'connected' && ! $scheduled) {
            return response()->json([
                'status' => false,
                'message' => 'Device tidak terhubung. Hubungkan device terlebih dahulu.',
            ], 409);
        }

        // ---- Resolve the message spec (media upload / URL / location / text) ----
        $spec = ['type' => $data['type'] ?? 'text'];

        if ($request->hasFile('file')) {
            $info = $uploader->store($request->file('file'), $device->user_id, $request);
            $spec['type'] = $info['type'];
            $spec['url'] = $info['url'];
            $spec['filename'] = $info['filename'];
            $spec['mimetype'] = $info['mimetype'];
        } elseif (! empty($data['url'])) {
            if ($spec['type'] === 'text') {
                $spec['type'] = 'document';
            }
            $spec['url'] = $data['url'];
            if (! empty($data['filename'])) {
                $spec['filename'] = $data['filename'];
            }
        }

        if ($spec['type'] === 'location') {
            $spec['latitude'] = $data['latitude'] ?? null;
            $spec['longitude'] = $data['longitude'] ?? null;
        }

        if ($spec['type'] === 'text' && empty($data['message'])) {
            return response()->json(['status' => false, 'message' => 'Isi pesan atau lampirkan media.'], 422);
        }

        // ---- Parse recipients (Fonnte format: number|name|var1|var2) ------------
        $recipients = \App\Support\TargetList::parse($data['target'], $data['country_code'] ?? null);

        if ($recipients === []) {
            return response()->json(['status' => false, 'message' => 'Nomor tujuan tidak valid'], 422);
        }

        $delayMin = (int) ($data['delay_min'] ?? 0);
        $delayMax = max($delayMin, (int) ($data['delay_max'] ?? $delayMin));

        // ---- Single immediate send ----------------------------------------------
        if (count($recipients) === 1 && ! $scheduled) {
            $r = $recipients[0];
            $spec['text'] = \App\Support\Template::render(
                (string) ($data['message'] ?? ''),
                array_merge(['name' => $r['name'] ?? ''], $r['vars'])
            );

            $result = $dispatcher->send($device, $r['target'], $spec);

            return response()->json([
                'status' => $result['sent'],
                'message' => $result['sent'] ? 'Pesan terkirim' : 'Gagal mengirim pesan',
                'error' => $result['error'],
                'wa_message_id' => $result['message']->wa_message_id,
            ], $result['sent'] ? 200 : 502);
        }

        // ---- Bulk / scheduled -> broadcast --------------------------------------
        $broadcast = $broadcasts->create($device, $spec, $data['message'] ?? '', $recipients, [
            'delay_min' => $delayMin ?: 3,
            'delay_max' => $delayMax ?: 8,
            'scheduled_at' => $data['schedule'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'message' => $scheduled
                ? "Broadcast ke {$broadcast->total} nomor dijadwalkan"
                : "Broadcast ke {$broadcast->total} nomor sedang diproses",
            'broadcast_id' => $broadcast->id,
            'total' => $broadcast->total,
            'scheduled_at' => $broadcast->scheduled_at?->toIso8601String(),
            'queued' => true,
        ], 202);
    }

    private function authorizeDevice(Request $request, Device $device): void
    {
        abort_if($device->user_id !== $request->user()->id, 403, 'Forbidden');
    }

    private function silently(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            // best-effort: gateway may be offline
        }
    }

    private function gatewayUnavailable(\Throwable $e): JsonResponse
    {
        return response()->json([
            'message' => 'Gateway tidak dapat dihubungi. Pastikan service gateway (Node.js) berjalan.',
            'error' => $e->getMessage(),
        ], 502);
    }
}
