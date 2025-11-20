<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\RefreshToken;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(protected AuthService $authService)
    {
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role'     => 'nullable|string|in:customer,vendor,admin',
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $roleSlug = $data['role'] ?? 'customer';
        $role     = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        return response()->json($user, 201);
    }

    public function login(Request $request)
    {


        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);
        // return response()->json($request->all());


        try {
            $result = $this->authService->login($data['email'], $data['password']);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages([
                'email' => [$e->getMessage()],
            ]);
        }

        return response()->json($result);
    }

    public function refresh(Request $request)
    {
        $data = $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $token = RefreshToken::where('token', $data['refresh_token'])
            ->where('is_revoked', false)
            ->where('expires_at', '>', now())
            ->first();

        if (! $token) {
            return response()->json(['message' => 'Invalid refresh token'], 401);
        }

        $user = $token->user()->with('roles')->first();

        if (! $user || ! $user->isActive()) {
            return response()->json(['message' => 'User inactive or not found'], 401);
        }

        $accessToken = $this->authService->getJwtService()->generateAccessToken($user);

        return response()->json([
            'access_token'  => $accessToken,
            'refresh_token' => $token->token,
            'user'          => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $data = $request->validate([
            'refresh_token' => 'nullable|string',
        ]);

        if (! empty($data['refresh_token'])) {
            RefreshToken::where('token', $data['refresh_token'])
                ->update(['is_revoked' => true]);
        }
        return response()->json(['message' => 'Logged out']);
    }
}
