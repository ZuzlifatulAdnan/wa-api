<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates messaging actions behind subscription rules (when subscription mode is
 * on). Super admins and, when subscription mode is off, all active users pass.
 */
class EnsureCanSend
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($reason = $user->accessDenialReason()) !== null) {
            return response()->json(['status' => false, 'message' => $reason], 402);
        }

        return $next($request);
    }
}
