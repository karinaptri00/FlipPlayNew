<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        // Akun baru selalu berperan "user"
        $user = User::create($request->validated())->refresh();

        return $this->tokenResponse($this->guard()->login($user), 201);
    }

    public function login(LoginRequest $request)
    {
        $token = $this->guard()->attempt($request->validated());

        if (! $token) {
            return response()->json(['message' => 'Email or password is incorrect.'], 401);
        }

        return $this->tokenResponse($token);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    public function logout()
    {
        $this->guard()->logout();

        return response()->json(['message' => 'Logged out.']);
    }

    private function guard(): JWTGuard
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');

        return $guard;
    }

    private function tokenResponse(string $token, int $status = 200)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->guard()->factory()->getTTL() * 60,
            'user' => new UserResource($this->guard()->user()),
        ], $status);
    }
}
