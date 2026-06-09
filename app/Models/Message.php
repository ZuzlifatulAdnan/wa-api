<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'device_id',
        'broadcast_id',
        'direction',
        'from',
        'to',
        'type',
        'body',
        'media_url',
        'mime',
        'filename',
        'latitude',
        'longitude',
        'meta',
        'status',
        'wa_message_id',
        'delivered_at',
        'read_at',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }
}
