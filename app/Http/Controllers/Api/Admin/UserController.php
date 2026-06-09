<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Super-admin user management. */
class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->withCount('devices')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->string('q');
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
            })
            ->latest()
            ->paginate(20);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', Rule::in(['user', 'super_admin'])],
            'is_active' => ['nullable', 'boolean'],
            'subscribed_until' => ['nullable', 'date'],
            'plan' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'] ?? 'user',
            'is_active' => $data['is_active'] ?? true,
            'subscribed_until' => $data['subscribed_until'] ?? null,
            'plan' => $data['plan'] ?? null,
        ]);

        return response()->json($user, 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->loadCount('devices'));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['sometimes', Rule::in(['user', 'super_admin'])],
            'is_active' => ['sometimes', 'boolean'],
            'subscribed_until' => ['nullable', 'date'],
            'plan' => ['nullable', 'string', 'max:50'],
        ]);

        // Don't let the last super admin demote/disable themselves into lockout.
        if ($user->id === $request->user()->id) {
            unset($data['role'], $data['is_active']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json($user->fresh());
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak bisa menghapus akun sendiri.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User dihapus']);
    }

    /** Grant / extend / clear a subscription. */
    public function subscription(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'until' => ['nullable', 'date'],
            'plan' => ['nullable', 'string', 'max:50'],
            'clear' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['clear'])) {
            $user->update(['subscribed_until' => null, 'plan' => null]);

            return response()->json($user->fresh());
        }

        if (! empty($data['until'])) {
            $user->subscribed_until = Carbon::parse($data['until']);
        } elseif (! empty($data['days'])) {
            // Extend from the later of now / current expiry.
            $base = $user->isSubscribed() ? $user->subscribed_until : now();
            $user->subscribed_until = $base->copy()->addDays($data['days']);
        }

        if (array_key_exists('plan', $data)) {
            $user->plan = $data['plan'];
        }

        $user->save();

        return response()->json($user->fresh());
    }
}
