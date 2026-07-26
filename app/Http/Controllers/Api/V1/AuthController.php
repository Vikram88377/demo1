<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    use ApiResponseTrait;

    public function register(
        RegisterRequest $request
    ): JsonResponse {
        $user = DB::transaction(function () use ($request) {
            return User::create(
                $request->validated()
            );
        });

        $token = $user->createToken(
            $request->userAgent() ?: 'api-client'
        )->plainTextToken;

        return $this->successResponse(
            data: [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Registration completed successfully.',
            statusCode: 201
        );
    }

    public function login(
        LoginRequest $request
    ): JsonResponse {
        $credentials = $request->only([
            'email',
            'password',
        ]);

        if (! Auth::attempt($credentials)) {
            return $this->errorResponse(
                message: 'Invalid email or password.',
                statusCode: 401
            );
        }

        /** @var User $user */
        $user = Auth::user();

        $token = $user->createToken(
            $request->input(
                'device_name',
                'api-client'
            )
        )->plainTextToken;

        return $this->successResponse(
            data: [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Login successful.'
        );
    }

    public function profile(
        Request $request
    ): JsonResponse {
        return $this->successResponse(
            data: new UserResource($request->user()),
            message: 'Profile fetched successfully.'
        );
    }

    public function logout(
        Request $request
    ): JsonResponse {
        $request->user()
            ->currentAccessToken()
            ?->delete();

        return $this->successResponse(
            data: null,
            message: 'Logout successful.'
        );
    }

    public function logoutAll(
        Request $request
    ): JsonResponse {
        $request->user()
            ->tokens()
            ->delete();

        return $this->successResponse(
            data: null,
            message: 'Logged out from all devices successfully.'
        );
    }
}