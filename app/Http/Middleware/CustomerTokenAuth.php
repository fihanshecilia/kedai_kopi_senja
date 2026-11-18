<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();
        if (! $plainTextToken) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token = ApiToken::with('user')
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->first();

        if (! $token || ($token->expires_at && $token->expires_at->isPast())
            || $token->user->role !== 'pelanggan') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);

        if ($token->user->must_change_password
            && ! $request->routeIs('api.customer.password.update', 'api.customer.password.update.post')) {
            return response()->json([
                'message' => 'Password sementara wajib diganti sebelum menggunakan aplikasi.',
                'password_change_required' => true,
            ], 403);
        }

        return $next($request);
    }
}
