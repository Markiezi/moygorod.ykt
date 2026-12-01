<?php

namespace App\DTO\Initiatives;

use App\Http\Requests\Initiatives\VoteInitiativeRequest;

class VoteInitiativeDto
{
    public function __construct(public readonly string $choice) {}

    public static function fromRequest(VoteInitiativeRequest $request): self
    {
        return new self($request->validated('choice'));
    }
}
