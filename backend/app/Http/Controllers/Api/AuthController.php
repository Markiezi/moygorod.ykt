<?php

namespace App\Http\Controllers\Api;

use App\DTO\Auth\LoginEmailDto;
use App\DTO\Auth\RegisterUserDto;
use App\DTO\Auth\VerifyResidenceDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginEmailRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyResidenceRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\ResidentIdentityService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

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

    public function loginWithDemoGosuslugi(AuthService $authService): JsonResponse
    {
        abort_unless(config('services.demo_features.enabled'), 404);

        return response()->json($authService->loginWithDemoGosuslugi());
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'Если аккаунт с таким адресом существует, письмо для сброса пароля отправлено.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return response()->json(['message' => 'Ссылка недействительна или срок её действия истёк.'], 422);
        }

        return response()->json(['message' => 'Пароль изменён. Теперь войдите с новым паролем.']);
    }

    public function me(Request $request, AuthService $authService): JsonResponse
    {
        return response()->json([
            'user' => $authService->userData($request->user()),
        ]);
    }

    public function updateProfile(
        UpdateProfileRequest $request,
        AuthService $authService,
    ): JsonResponse {
        $user = $request->user();
        $user->fill($request->validated())->save();

        return response()->json([
            'user' => $authService->userData($user),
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
