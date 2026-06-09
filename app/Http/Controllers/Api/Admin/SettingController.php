<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Super-admin global settings (subscription mode, trial length). */
class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subscription_enabled' => ['sometimes', 'boolean'],
            'default_trial_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],
        ]);

        if (array_key_exists('subscription_enabled', $data)) {
            Setting::put('subscription_enabled', (bool) $data['subscription_enabled']);
        }
        if (array_key_exists('default_trial_days', $data)) {
            Setting::put('default_trial_days', (int) $data['default_trial_days']);
        }

        return response()->json($this->payload());
    }

    private function payload(): array
    {
        return [
            'subscription_enabled' => Setting::subscriptionEnabled(),
            'default_trial_days' => Setting::defaultTrialDays(),
        ];
    }
}
