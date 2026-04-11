<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if (!filled($plainTextToken)) {
            return response()->json(['message' => 'Kimlik doğrulaması gerekli.'], 401);
        }

        $apiToken = ApiToken::query()->with('user')->where('token_hash', hash('sha256', $plainTextToken))->first();

        if ($apiToken === null || $apiToken->user?->is_admin !== true || $apiToken->isExpired()) {
            return response()->json(['message' => 'Kimlik doğrulaması gerekli.'], 401);
        }

        $apiToken->forceFill(['last_used_at' => now()])->saveQuietly();

        Auth::setUser($apiToken->user);
        $request->attributes->set('apiToken', $apiToken);

        return $next($request);
    }
}
