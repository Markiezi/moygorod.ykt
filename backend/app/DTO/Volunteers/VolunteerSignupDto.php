<?php

namespace App\DTO\Volunteers;

use App\Http\Requests\Volunteers\StoreVolunteerRequest;

class VolunteerSignupDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $message,
    ) {}

    public static function fromRequest(StoreVolunteerRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['email'], $data['message']);
    }
}
