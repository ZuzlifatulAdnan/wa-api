<?php

namespace App\Services;

use App\Jobs\ProcessBroadcast;
use App\Models\Broadcast;
use App\Models\Device;
use App\Support\PhoneNumber;
use Illuminate\Support\Carbon;

/**
 * Creates broadcasts (bulk / scheduled sends) and queues them for processing.
 * Used by both the public send endpoint and the dashboard CSV importer.
 */
class BroadcastService
{
    /**
     * @param  array  $spec        Per-message spec: type, url, filename, mimetype, latitude, longitude
     * @param  array  $recipients  List of ['target' => , 'name' => , 'vars' => []]
     * @param  array  $opts        name, delay_min, delay_max, scheduled_at (Carbon|string|null)
     */
    public function create(Device $device, array $spec, ?string $message, array $recipients, array $opts = []): Broadcast
    {
        $scheduledAt = $this->parseSchedule($opts['scheduled_at'] ?? null);
        $isScheduled = $scheduledAt && $scheduledAt->isFuture();

        $broadcast = Broadcast::create([
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'name' => $opts['name'] ?? null,
            'type' => $spec['type'] ?? 'text',
            'message' => $message,
            'media_url' => $spec['url'] ?? null,
            'filename' => $spec['filename'] ?? null,
            'mimetype' => $spec['mimetype'] ?? null,
            'latitude' => $spec['latitude'] ?? null,
            'longitude' => $spec['longitude'] ?? null,
            'delay_min' => (int) ($opts['delay_min'] ?? 3),
            'delay_max' => (int) ($opts['delay_max'] ?? 8),
            'status' => $isScheduled ? 'scheduled' : 'queued',
            'total' => count($recipients),
            'scheduled_at' => $scheduledAt,
        ]);

        $now = now();
        $rows = [];
        foreach ($recipients as $r) {
            $target = PhoneNumber::normalize((string) ($r['target'] ?? ''));
            if ($target === '') {
                continue;
            }
            $rows[] = [
                'broadcast_id' => $broadcast->id,
                'target' => $target,
                'name' => $r['name'] ?? null,
                'vars' => isset($r['vars']) && $r['vars'] ? json_encode($r['vars'], JSON_UNESCAPED_UNICODE) : null,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            $broadcast->recipients()->insert($chunk);
        }

        // Correct the total in case some targets were empty/invalid.
        $broadcast->update(['total' => count($rows)]);

        if (! $isScheduled) {
            ProcessBroadcast::dispatch($broadcast->id);
        }

        return $broadcast;
    }

    private function parseSchedule(mixed $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return $value instanceof Carbon ? $value : Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
