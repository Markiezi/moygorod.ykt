<?php

namespace App\Services;

use App\DTO\Auth\LoginEmailDto;
use App\DTO\Auth\RegisterUserDto;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    public function register(RegisterUserDto $data): array
    {
        $user = User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        event(new Registered($user));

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

    public function loginWithDemoGosuslugi(): array
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'demo-user@gosuslugi.example.test'],
            [
                'name' => 'Анна Демонстрационная Тестовая',
                'age' => 32,
                'identity_provider' => 'gosuslugi_demo',
                'password' => Str::random(48),
            ],
        );
        $user->forceFill([
            'name' => 'Анна Демонстрационная Тестовая',
            'age' => 32,
            'identity_provider' => 'gosuslugi_demo',
        ])->save();

        return $this->authenticatedUserResponse($user);
    }

    public function userData(User $user): array
    {
        $user->loadMissing('district');

        return [
            'name' => $user->name,
            'email' => $user->email,
            'age' => $user->age,
            'identity_provider' => $user->identity_provider,
            'diamonds' => $user->diamonds,
            'demo_card' => $user->demo_card_bound_at
                ? [
                    'brand' => $user->demo_card_brand,
                    'last_four' => $user->demo_card_last_four,
                    'bound_at' => $user->demo_card_bound_at->toISOString(),
                ]
                : null,
            'email_verified' => $user->hasVerifiedEmail(),
            'residency_verified' => $user->residency_verified_at !== null,
            'role' => $user->role,
            'district' => $user->district
                ? [
                    'id' => $user->district->id,
                    'slug' => $user->district->slug,
                    'name' => ['ru' => $user->district->name_ru, 'sah' => $user->district->name_sah],
                ]
                : null,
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
