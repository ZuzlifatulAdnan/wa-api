<?php

namespace App\Console\Commands;

use App\Jobs\ProcessBroadcast;
use App\Models\Broadcast;
use Illuminate\Console\Command;

class DispatchScheduledBroadcasts extends Command
{
    protected $signature = 'broadcasts:dispatch-due';

    protected $description = 'Queue scheduled broadcasts whose scheduled_at time has arrived';

    public function handle(): int
    {
        $due = Broadcast::where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $broadcast) {
            $broadcast->update(['status' => 'queued']);
            ProcessBroadcast::dispatch($broadcast->id);
        }

        $this->info("Dispatched {$due->count()} scheduled broadcast(s).");

        return self::SUCCESS;
    }
}
