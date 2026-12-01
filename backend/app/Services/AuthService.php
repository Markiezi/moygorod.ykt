<?php

namespace App\Services;

use App\DTO\Auth\LoginEmailDto;
use App\DTO\Auth\RegisterUserDto;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function register(RegisterUserDto $data): array
    {
        $user = User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        return $this->authenticatedUserResponse($user);
    }

    public function login(LoginEmailDto $data): ?array
    {
        $user = User::query()->where('email', $data->email)->first();

        if (! $user || ! Hash::check($data->password, $user->password)) {
            return null;
        }

        return $this->authenticatedUserResponse($user);
    }

    public function userData(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    private function authenticatedUserResponse(User $user): array
    {
        return [
            'token' => $user->createToken('web')->plainTextToken,
            'user' => $this->userData($user),
        ];
    }
}
