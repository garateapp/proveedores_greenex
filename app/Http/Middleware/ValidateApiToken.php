<?php

namespace App\Http\Middleware;

use App\Models\DeviceToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token || ! DeviceToken::where('token', $token)->exists()) {
            return response()->json([
                'message' => 'No autorizado',
            ], 401);
        }

        DeviceToken::where('token', $token)->update(['last_used_at' => now()]);

        return $next($request);
    }
}
