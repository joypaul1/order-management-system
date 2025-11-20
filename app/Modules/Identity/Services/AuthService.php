<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\RefreshToken;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AuthService
{
    public function __construct(protected JwtService $jwtService)
    {
    }
    public function getJwtService(): JwtService
    {
        return $this->jwtService;
    }
    public function login(string $email, string $password): array
    {
        // return response()->json($email,$password);

        $user = User::with('roles')->where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password) || !$user->isActive()) {
            throw new \RuntimeException('Invalid credentials or inactive user');
        }

        $accessToken = $this->jwtService->generateAccessToken($user);

        $refreshToken = RefreshToken::create([
            'user_id' => $user->id,
            'token' => bin2hex(random_bytes(40)),
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken->token,
            'user' => $user,
        ];
    }
}
