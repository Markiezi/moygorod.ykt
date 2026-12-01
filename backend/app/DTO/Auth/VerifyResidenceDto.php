<?php

namespace App\DTO\Auth;

use App\Http\Requests\Auth\VerifyResidenceRequest;

class VerifyResidenceDto
{
    public function __construct(public readonly string $reference) {}

    public static function fromRequest(VerifyResidenceRequest $request): self
    {
        return new self($request->validated('reference'));
    }
}
