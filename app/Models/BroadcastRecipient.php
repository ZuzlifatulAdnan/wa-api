<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastRecipient extends Model
{
    protected $fillable = [
        'broadcast_id',
        'target',
        'name',
        'vars',
        'status',
        'wa_message_id',
        'error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'vars' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    /** Variables available to the message template: {name} + any CSV columns. */
    public function placeholders(): array
    {
        return array_merge(['name' => $this->name ?? ''], $this->vars ?? []);
    }
}
