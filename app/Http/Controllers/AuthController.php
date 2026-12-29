<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponseTrait;

    public function register(RegisterRequest $request): JsonResponse
    {
        // `role` is never read from the request: the default ("user") applies.
        $user = User::create($request->validated());

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $user->createToken('auth_token')->plainTextToken,
        ], __('messages.registered'), 201);
    }

    /**
     * Same endpoint for admins and borrowers: the response includes the role.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->validated('phone'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return $this->errorResponse(__('messages.invalid_credentials'), 401);
        }

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $user->createToken('auth_token')->plainTextToken,
        ], __('messages.logged_in'));
    }

    public function logout(Request $request): JsonResponse
    {
        // Delete only the token used for this request.
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, __('messages.logged_out'));
    }
}
