<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\GatewayService;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public, token-authenticated number checker.
 *
 *   POST /api/check-number
 *   Header: Authorization: <device_api_token>
 *   Body:   number=08123  (or numbers[]=...)
 *
 * Returns whether each number is registered on WhatsApp.
 */
class NumberController extends Controller
{
    public function check(Request $request, GatewayService $gateway): JsonResponse
    {
        $device = Device::with('user')->where('api_token', $this->resolveToken($request))->first();

        if (! $device) {
            return response()->json(['status' => false, 'message' => 'Invalid token'], 401);
        }

        if ($device->user && ($reason = $device->user->accessDenialReason()) !== null) {
            return response()->json(['status' => false, 'message' => $reason], 402);
        }

        $data = $request->validate([
            'number' => ['required_without:numbers', 'string', 'max:30'],
            'numbers' => ['sometimes', 'array', 'min:1'],
            'numbers.*' => ['string', 'max:30'],
        ]);

        if ($device->status !== 'connected') {
            return response()->json([
                'status' => false,
                'message' => 'Device tidak terhubung.',
            ], 409);
        }

        $input = $data['numbers'] ?? [$data['number']];
        $numbers = array_values(array_filter(array_map(
            fn ($n) => PhoneNumber::normalize((string) $n),
            $input
        )));

        try {
            $results = $gateway->check($device->id, $numbers);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal memeriksa nomor',
                'error' => $e->getMessage(),
            ], 502);
        }

        return response()->json(['status' => true, 'results' => $results]);
    }

    private function resolveToken(Request $request): ?string
    {
        $header = $request->header('Authorization');

        if ($header) {
            return trim(preg_replace('/^Bearer\s+/i', '', $header));
        }

        return $request->input('token');
    }
}
