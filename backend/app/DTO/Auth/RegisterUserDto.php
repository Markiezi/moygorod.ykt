<?php

namespace App\DTO\Auth;

use App\Http\Requests\Auth\RegisterRequest;

class RegisterUserDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
    ) {}

    public static function fromRequest(RegisterRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['email'], $data['password']);
    }
}
