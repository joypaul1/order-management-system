<?php

namespace App\Modules\Identity\Services;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Modules\Identity\Models\User;

class JwtService
{
    protected string $secret;
    protected string $algo;
    protected int $ttl;

    public function __construct()
    {
        $this->secret = (string) config('jwt.secret');
        $this->algo   = (string) config('jwt.algo', 'HS256');
        $this->ttl    = (int) config('jwt.ttl', 3600);

        if ($this->secret === '') {
            throw new \RuntimeException('JWT secret is not configured. Please set JWT_SECRET in .env');
        }
    }

    public function generateAccessToken(User $user): string
    {
        $payload = [
            'sub'   => $user->id,
            'email' => $user->email,
            'roles' => $user->roles->pluck('slug')->toArray(),
            'iat'   => time(),
            'exp'   => time() + $this->ttl,
        ];

        return JWT::encode($payload, $this->secret, $this->algo);
    }

    public function decodeToken(string $token): array
    {
        $decoded = JWT::decode($token, new Key($this->secret, $this->algo));
        return (array) $decoded;
    }
}
