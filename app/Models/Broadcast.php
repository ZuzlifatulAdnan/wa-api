<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Broadcast extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'name',
        'type',
        'message',
        'media_url',
        'filename',
        'mimetype',
        'latitude',
        'longitude',
        'delay_min',
        'delay_max',
        'status',
        'total',
        'sent',
        'failed',
        'scheduled_at',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(BroadcastRecipient::class);
    }

    /** The per-message spec (without target) sent to the gateway. */
    public function spec(): array
    {
        return array_filter([
            'type' => $this->type,
            'url' => $this->media_url,
            'filename' => $this->filename,
            'mimetype' => $this->mimetype,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ], fn ($v) => $v !== null);
    }
}
