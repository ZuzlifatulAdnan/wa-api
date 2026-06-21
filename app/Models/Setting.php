<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Simple global key/value settings store (JSON values), cached forever and
 * invalidated on write. Used for the subscription toggle, trial length,
 * site branding (name/logo/favicon) and the payment gateway configuration.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Keys whose values are secret and must never be exposed publicly. */
    public const SECRET_KEYS = [
        'xendit_secret_key',
        'xendit_callback_token',
        'midtrans_server_key',
        'midtrans_client_key',
    ];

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

    /* ---------------------------------------------------------------------
     | Branding
     * ------------------------------------------------------------------- */

    public static function siteName(): string
    {
        return (string) (static::get('site_name') ?: config('app.name', 'WA-API'));
    }

    public static function siteTagline(): string
    {
        return (string) static::get('site_tagline', 'Gateway WhatsApp API milikmu sendiri');
    }

    public static function siteFooter(): string
    {
        return (string) static::get('site_footer', '');
    }

    /** Public URL for the logo (or null to fall back to the default mark). */
    public static function logoUrl(): ?string
    {
        $path = static::get('site_logo_path');

        return $path ? static::assetUrl($path) : null;
    }

    /** Public URL for the favicon (or null to fall back to the default). */
    public static function faviconUrl(): ?string
    {
        $path = static::get('site_favicon_path');

        return $path ? static::assetUrl($path) : null;
    }

    /** Brand accent colour used across buttons / highlights. */
    public static function brandColor(): string
    {
        return (string) static::get('brand_color', '#10b981');
    }

    /**
     * Root-relative public URL (e.g. /storage/branding/x.png). Relative on
     * purpose so it resolves against whatever host/port actually serves the
     * app (localhost:8000 in dev, the real domain in prod).
     */
    private static function assetUrl(string $path): string
    {
        return '/storage/'.ltrim($path, '/');
    }

    /**
     * Branding payload safe to expose to anonymous visitors (login/register,
     * SPA shell). Never includes payment secrets.
     *
     * @return array<string, mixed>
     */
    public static function publicBranding(): array
    {
        return [
            'site_name' => static::siteName(),
            'site_tagline' => static::siteTagline(),
            'site_footer' => static::siteFooter(),
            'logo_url' => static::logoUrl(),
            'favicon_url' => static::faviconUrl(),
            'brand_color' => static::brandColor(),
        ];
    }

    /* ---------------------------------------------------------------------
     | Payment gateway
     * ------------------------------------------------------------------- */

    /** Active provider: 'none' | 'xendit' | 'midtrans'. */
    public static function paymentProvider(): string
    {
        return (string) static::get('payment_provider', 'none');
    }

    /** Environment: 'sandbox' | 'production'. */
    public static function paymentMode(): string
    {
        return static::get('payment_mode') === 'production' ? 'production' : 'sandbox';
    }

    public static function paymentEnabled(): bool
    {
        return in_array(static::paymentProvider(), ['xendit', 'midtrans'], true);
    }

    /**
     * Full payment config for admin editing (includes secrets).
     *
     * @return array<string, mixed>
     */
    public static function paymentConfig(): array
    {
        return [
            'payment_provider' => static::paymentProvider(),
            'payment_mode' => static::paymentMode(),
            'payment_currency' => (string) static::get('payment_currency', 'IDR'),
            'xendit_secret_key' => (string) static::get('xendit_secret_key', ''),
            'xendit_callback_token' => (string) static::get('xendit_callback_token', ''),
            'midtrans_server_key' => (string) static::get('midtrans_server_key', ''),
            'midtrans_client_key' => (string) static::get('midtrans_client_key', ''),
        ];
    }
}
