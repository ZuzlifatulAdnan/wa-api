<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Simple global key/value settings store (JSON values), cached forever and
 * invalidated on write. Used for the subscription toggle, trial length, etc.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting.$key", function () use ($key, $default) {
            $row = static::query()->where('key', $key)->first();

            return $row ? json_decode($row->value, true) : $default;
        });
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        Cache::forget("setting.$key");
    }

    /** Is paid/subscription mode turned on for the whole app? */
    public static function subscriptionEnabled(): bool
    {
        return (bool) static::get('subscription_enabled', false);
    }

    /** Number of free trial days granted to new sign-ups (0 = none). */
    public static function defaultTrialDays(): int
    {
        return (int) static::get('default_trial_days', 0);
    }
}
