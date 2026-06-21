<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/**
 * Public, unauthenticated branding endpoint. Drives the SPA shell, login and
 * register pages (site name, tagline, logo, favicon, accent colour). It must
 * never expose payment secrets — only whether a gateway is available.
 */
class BrandingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(array_merge(
            Setting::publicBranding(),
            [
                'payment_enabled' => Setting::paymentEnabled(),
                'payment_provider' => Setting::paymentEnabled() ? Setting::paymentProvider() : 'none',
            ],
        ));
    }
}
