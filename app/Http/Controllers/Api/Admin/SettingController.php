<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Super-admin global settings: subscription mode, site branding
 * (name/logo/favicon) and the payment gateway (Xendit / Midtrans).
 */
class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            // Subscription
            'subscription_enabled' => ['sometimes', 'boolean'],
            'default_trial_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],

            // Branding (text)
            'site_name' => ['sometimes', 'nullable', 'string', 'max:60'],
            'site_tagline' => ['sometimes', 'nullable', 'string', 'max:160'],
            'site_footer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand_color' => ['sometimes', 'nullable', 'string', 'regex:/^#([0-9a-fA-F]{6})$/'],

            // Payment gateway
            'payment_provider' => ['sometimes', Rule::in(['none', 'xendit', 'midtrans'])],
            'payment_mode' => ['sometimes', Rule::in(['sandbox', 'production'])],
            'payment_currency' => ['sometimes', 'string', 'max:3'],
            'xendit_secret_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'xendit_callback_token' => ['sometimes', 'nullable', 'string', 'max:255'],
            'midtrans_server_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'midtrans_client_key' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        foreach ($data as $key => $value) {
            $this->persist($key, $value);
        }

        return response()->json($this->payload());
    }

    /** Upload the site logo (replaces the previous one). */
    public function uploadLogo(Request $request): JsonResponse
    {
        return $this->storeImage($request, 'site_logo_path', [
            'file' => ['required', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
        ]);
    }

    /** Upload the favicon (replaces the previous one). */
    public function uploadFavicon(Request $request): JsonResponse
    {
        return $this->storeImage($request, 'site_favicon_path', [
            'file' => ['required', 'image', 'mimes:png,ico,svg,webp', 'max:512'],
        ]);
    }

    public function deleteLogo(): JsonResponse
    {
        $this->forgetImage('site_logo_path');

        return response()->json($this->payload());
    }

    public function deleteFavicon(): JsonResponse
    {
        $this->forgetImage('site_favicon_path');

        return response()->json($this->payload());
    }

    /* --------------------------------------------------------------------- */

    private function storeImage(Request $request, string $key, array $rules): JsonResponse
    {
        $request->validate($rules);

        // Remove the previous file so we don't leak orphans on the disk.
        $this->forgetImage($key, refreshCache: false);

        $path = $request->file('file')->store('branding', 'public');
        Setting::put($key, $path);

        return response()->json($this->payload());
    }

    private function forgetImage(string $key, bool $refreshCache = true): void
    {
        $old = Setting::get($key);
        if ($old && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }
        if ($refreshCache || $old) {
            Setting::put($key, null);
        }
    }

    private function persist(string $key, mixed $value): void
    {
        match (true) {
            $key === 'subscription_enabled' => Setting::put($key, (bool) $value),
            $key === 'default_trial_days' => Setting::put($key, (int) $value),
            default => Setting::put($key, is_string($value) ? trim($value) : $value),
        };
    }

    /**
     * Full settings payload for the admin UI. Secrets are returned to the
     * super-admin (who manages them) but never via the public branding route.
     */
    private function payload(): array
    {
        return array_merge(
            [
                'subscription_enabled' => Setting::subscriptionEnabled(),
                'default_trial_days' => Setting::defaultTrialDays(),
            ],
            [
                'site_name' => Setting::siteName(),
                'site_tagline' => Setting::siteTagline(),
                'site_footer' => Setting::siteFooter(),
                'brand_color' => Setting::brandColor(),
                'logo_url' => Setting::logoUrl(),
                'favicon_url' => Setting::faviconUrl(),
            ],
            Setting::paymentConfig(),
        );
    }
}
