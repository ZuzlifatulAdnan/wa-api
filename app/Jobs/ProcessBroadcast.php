<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Services\MessageDispatcher;
use App\Support\Template;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Processes a broadcast: renders the template per recipient, sends each message
 * through the gateway, and paces sends with a random delay (anti-ban).
 *
 * Requires a running queue worker (`php artisan queue:work` / `composer dev`).
 */
class ProcessBroadcast implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Broadcasts can run for a long time — never time the job out. */
    public int $timeout = 0;

    public int $tries = 1;

    public function __construct(public int $broadcastId) {}

    public function handle(MessageDispatcher $dispatcher): void
    {
        $broadcast = Broadcast::with('device')->find($this->broadcastId);

        if (! $broadcast || in_array($broadcast->status, ['completed', 'canceled'], true)) {
            return;
        }

        $device = $broadcast->device;

        if (! $device || $device->status !== 'connected') {
            $broadcast->update(['status' => 'failed']);

            return;
        }

        $broadcast->update(['status' => 'processing', 'started_at' => $broadcast->started_at ?? now()]);

        $pending = $broadcast->recipients()->where('status', 'pending')->get();

        foreach ($pending as $recipient) {
            // Allow cancellation mid-run.
            if ($broadcast->fresh()->status === 'canceled') {
                return;
            }

            $spec = $broadcast->spec();
            $spec['text'] = Template::render((string) $broadcast->message, $recipient->placeholders());

            $result = $dispatcher->send($device, $recipient->target, $spec, $broadcast->id);

            if ($result['sent']) {
                $recipient->update([
                    'status' => 'sent',
                    'wa_message_id' => $result['message']->wa_message_id,
                    'sent_at' => now(),
                    'error' => null,
                ]);
                $broadcast->increment('sent');
            } else {
                $recipient->update(['status' => 'failed', 'error' => $result['error']]);
                $broadcast->increment('failed');
            }

            // Pace the next send unless this was the last recipient.
            $this->pause($broadcast);
        }

        $broadcast->update(['status' => 'completed', 'completed_at' => now()]);
    }

    private function pause(Broadcast $broadcast): void
    {
        $min = max(0, (int) $broadcast->delay_min);
        $max = max($min, (int) $broadcast->delay_max);
        $seconds = $min === $max ? $min : random_int($min, $max);

        if ($seconds > 0) {
            sleep($seconds);
        }
    }

    public function failed(\Throwable $e): void
    {
        Broadcast::where('id', $this->broadcastId)->update(['status' => 'failed']);
    }
}
