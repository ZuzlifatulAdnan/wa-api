<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Broadcast;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $devices = $user->devices()->get(['id', 'status']);
        $deviceIds = $devices->pluck('id');

        $messages = Message::whereIn('device_id', $deviceIds);
        $today = Message::whereIn('device_id', $deviceIds)->whereDate('created_at', today());

        return response()->json([
            'devices' => [
                'total' => $devices->count(),
                'connected' => $devices->where('status', 'connected')->count(),
            ],
            'messages' => [
                'total' => (clone $messages)->count(),
                'sent' => (clone $messages)->where('direction', 'out')->whereIn('status', ['sent', 'delivered', 'read'])->count(),
                'received' => (clone $messages)->where('direction', 'in')->count(),
                'failed' => (clone $messages)->where('status', 'failed')->count(),
                'today' => $today->count(),
            ],
            'broadcasts' => [
                'total' => Broadcast::whereIn('device_id', $deviceIds)->count(),
                'processing' => Broadcast::whereIn('device_id', $deviceIds)->where('status', 'processing')->count(),
                'scheduled' => Broadcast::whereIn('device_id', $deviceIds)->where('status', 'scheduled')->count(),
            ],
        ]);
    }
}
