<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Broadcast;
use App\Models\Device;
use App\Services\BroadcastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Dashboard broadcast manager — create bulk / scheduled sends, optionally from a
 * CSV file, and track their progress. Authenticated via the Sanctum session.
 */
class BroadcastController extends Controller
{
    /** Column names accepted as the recipient phone number (case-insensitive). */
    private const TARGET_COLUMNS = ['target', 'number', 'phone', 'nomor', 'no', 'no_hp', 'hp', 'msisdn', 'whatsapp', 'wa'];

    private const MEDIA_TYPES = ['image', 'video', 'audio', 'document'];

    public function index(Request $request): JsonResponse
    {
        $broadcasts = $request->user()->broadcasts()
            ->with('device:id,name')
            ->latest()
            ->paginate(15);

        return response()->json($broadcasts);
    }

    public function store(Request $request, BroadcastService $service): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'integer'],
            'name' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:text,image,video,audio,document,location'],
            'message' => ['nullable', 'string'],
            'url' => ['nullable', 'url', 'max:2048'],
            'filename' => ['nullable', 'string', 'max:255'],
            'mimetype' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delay_min' => ['nullable', 'integer', 'min:0', 'max:120'],
            'delay_max' => ['nullable', 'integer', 'min:0', 'max:300'],
            'schedule' => ['nullable', 'date'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:5120'],
            'recipients' => ['nullable', 'array'],
            'recipients.*.target' => ['required_with:recipients', 'string', 'max:30'],
            'recipients.*.name' => ['nullable', 'string', 'max:255'],
            'recipients.*.vars' => ['nullable', 'array'],
        ]);

        $device = $request->user()->devices()->find($data['device_id']);
        if (! $device) {
            return response()->json(['message' => 'Device tidak ditemukan'], 404);
        }

        $recipients = $request->hasFile('file')
            ? $this->parseCsv($request->file('file'))
            : ($data['recipients'] ?? []);

        if ($recipients === []) {
            return response()->json([
                'message' => 'Tidak ada penerima. Unggah CSV atau kirim array "recipients".',
            ], 422);
        }

        $type = $data['type'] ?? 'text';
        if ($type === 'text' && empty($data['message'])) {
            return response()->json(['message' => 'Field "message" wajib diisi untuk pesan teks'], 422);
        }
        if (in_array($type, self::MEDIA_TYPES, true) && empty($data['url'])) {
            return response()->json(['message' => "Field \"url\" wajib diisi untuk type \"{$type}\""], 422);
        }

        $spec = $this->buildSpec($data, $type);

        $broadcast = $service->create($device, $spec, $data['message'] ?? null, $recipients, [
            'name' => $data['name'] ?? null,
            'delay_min' => $data['delay_min'] ?? 3,
            'delay_max' => $data['delay_max'] ?? 8,
            'scheduled_at' => $data['schedule'] ?? null,
        ]);

        return response()->json($broadcast->fresh(), 201);
    }

    public function show(Request $request, Broadcast $broadcast): JsonResponse
    {
        $this->authorizeBroadcast($request, $broadcast);

        return response()->json([
            'broadcast' => $broadcast->load('device:id,name'),
            'recipients' => $broadcast->recipients()->latest('id')->paginate(50),
        ]);
    }

    /** Cancel a queued/scheduled/processing broadcast. */
    public function destroy(Request $request, Broadcast $broadcast): JsonResponse
    {
        $this->authorizeBroadcast($request, $broadcast);

        if (in_array($broadcast->status, ['queued', 'scheduled', 'processing'], true)) {
            $broadcast->update(['status' => 'canceled']);
        }

        return response()->json(['message' => 'Broadcast dibatalkan', 'status' => $broadcast->status]);
    }

    private function buildSpec(array $data, string $type): array
    {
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
            $spec['latitude'] = $data['latitude'] ?? null;
            $spec['longitude'] = $data['longitude'] ?? null;
        }

        return $spec;
    }

    /**
     * Parse a CSV into recipients. The first row is the header. One column must
     * be a phone number (see TARGET_COLUMNS); a `name` column feeds {name};
     * every other column becomes a {placeholder} variable.
     *
     * @return array<int, array{target: string, name: ?string, vars: array}>
     */
    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return [];
        }

        // Detect delimiter from the first line (Indonesian Excel often uses ';').
        $firstLine = fgets($handle) ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = null;
        $targetKey = null;
        $recipients = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($header === null) {
                $header = array_map(fn ($c) => strtolower(trim((string) $c)), $row);
                foreach ($header as $col) {
                    if (in_array($col, self::TARGET_COLUMNS, true)) {
                        $targetKey = $col;
                        break;
                    }
                }
                // No recognised header → treat first column as the number, no header row.
                if ($targetKey === null) {
                    $targetKey = '__col0';
                    $recipients[] = $this->rowToRecipient([$row[0] ?? ''], ['__col0'], '__col0');
                    $header = ['__col0'];
                }

                continue;
            }

            $recipients[] = $this->rowToRecipient($row, $header, $targetKey);
        }

        fclose($handle);

        return array_values(array_filter($recipients, fn ($r) => $r !== null && $r['target'] !== ''));
    }

    /** @return array{target: string, name: ?string, vars: array}|null */
    private function rowToRecipient(array $row, array $header, string $targetKey): ?array
    {
        $assoc = [];
        foreach ($header as $i => $col) {
            $assoc[$col] = isset($row[$i]) ? trim((string) $row[$i]) : '';
        }

        $target = $assoc[$targetKey] ?? '';
        if ($target === '') {
            return null;
        }

        $name = $assoc['name'] ?? null;

        // Everything except the target/name column becomes a template variable.
        $vars = $assoc;
        unset($vars[$targetKey], $vars['name']);

        return ['target' => $target, 'name' => $name, 'vars' => $vars];
    }

    private function authorizeBroadcast(Request $request, Broadcast $broadcast): void
    {
        abort_if($broadcast->user_id !== $request->user()->id, 403, 'Forbidden');
    }
}
