<?php

namespace App\Http\Middleware;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class JwtAuthenticate
{
    public function __construct(protected JwtService $jwtService)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization');

        if (! $header || ! str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $token = substr($header, 7);

        try {
            $payload = $this->jwtService->decodeToken($token);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $userId = $payload['sub'] ?? null;

        if (! $userId) {
            return response()->json(['message' => 'Invalid token payload'], 401);
        }

        $user = User::with('roles')->find($userId);

        if (! $user || ! $user->isActive()) {
            return response()->json(['message' => 'User inactive or not found'], 401);
        }

        Auth::login($user);

        return $next($request);
    }
}
