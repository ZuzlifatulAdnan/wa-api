<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyGatewaySecret
{
    /**
     * Protects the internal gateway-event webhook using the shared secret.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! hash_equals((string) config('gateway.secret'), (string) $request->header('x-gateway-secret'))) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
