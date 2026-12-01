<?php

namespace App\DTO\Auth;

use App\Http\Requests\Auth\LoginEmailRequest;

class LoginEmailDto
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
    ) {}

    public static function fromRequest(LoginEmailRequest $request): self
    {
        $data = $request->validated();

        return new self($data['email'], $data['password']);
    }
}
