<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class MessageController extends Controller
{
    public function index(Request $request): LengthAwarePaginator
    {
        $request->validate([
            'device_id' => ['nullable', 'integer'],
            'direction' => ['nullable', 'in:in,out'],
        ]);

        $deviceIds = $request->user()->devices()->pluck('id');

        return Message::whereIn('device_id', $deviceIds)
            ->when($request->filled('device_id'), fn ($q) => $q->where('device_id', $request->integer('device_id')))
            ->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->string('direction')))
            ->with('device:id,name')
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }
}
