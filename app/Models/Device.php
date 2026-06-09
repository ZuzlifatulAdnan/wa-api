<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Device extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'status',
        'api_token',
        'qr',
        'webhook_url',
        'last_connected_at',
    ];

    /** The QR blob is large; keep it out of default JSON (served via its own endpoint). */
    protected $hidden = ['qr'];

    protected function casts(): array
    {
        return [
            'last_connected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Device $device): void {
            if (empty($device->api_token)) {
                $device->api_token = static::generateToken();
            }
            if (empty($device->status)) {
                $device->status = 'disconnected';
            }
        });
    }

    public static function generateToken(): string
    {
        do {
            $token = Str::random(48);
        } while (static::where('api_token', $token)->exists());

        return $token;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function broadcasts(): HasMany
    {
        return $this->hasMany(Broadcast::class);
    }
}
