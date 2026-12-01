<?php

namespace App\Http\Controllers\Api;

use App\DTO\Auth\LoginEmailDto;
use App\DTO\Auth\RegisterUserDto;
use App\DTO\Auth\VerifyResidenceDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginEmailRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\VerifyResidenceRequest;
use App\Services\AuthService;
use App\Services\ResidentIdentityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, AuthService $authService): JsonResponse
    {
        $data = RegisterUserDto::fromRequest($request);

        return response()->json($authService->register($data), 201);
    }

    public function login(LoginEmailRequest $request, AuthService $authService): JsonResponse
    {
        $data = LoginEmailDto::fromRequest($request);
        $result = $authService->login($data);

        if (! $result) {
            return response()->json([
                'message' => 'Неверная почта или пароль.',
            ], 422);
        }

        return response()->json($result);
    }

    public function me(Request $request, AuthService $authService): JsonResponse
    {
        return response()->json([
            'user' => $authService->userData($request->user()),
        ]);
    }

    public function logout(Request $request, AuthService $authService): JsonResponse
    {
        $authService->logout($request->user());

        return response()->json(['ok' => true]);
    }

    public function sendVerificationNotification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Электронная почта уже подтверждена.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Письмо для подтверждения отправлено.']);
    }

    public function verifyResidence(
        VerifyResidenceRequest $request,
        ResidentIdentityService $identityService,
    ): JsonResponse {
        $data = VerifyResidenceDto::fromRequest($request);

        return response()->json($identityService->verify($request->user(), $data));
    }
}
