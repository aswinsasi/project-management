<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success(
            data: [
                'user'  => $user,
                'token' => $token,
            ],
            message: 'User registered successfully.',
            code: 201
        );
    }

    /**
     * POST /api/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return $this->error(
                message: 'Invalid credentials.',
                code: 401
            );
        }

        $user = Auth::user();
        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success(
            data: [
                'user'  => $user,
                'token' => $token,
            ],
            message: 'Login successful.'
        );
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->success(
            message: 'Logged out successfully.'
        );
    }

    /**
     * GET /api/me
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(
            data: $request->user()
        );
    }
}
