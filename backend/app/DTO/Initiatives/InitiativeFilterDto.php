<?php

namespace App\DTO\Initiatives;

use App\Http\Requests\Initiatives\InitiativeFilterRequest;

class InitiativeFilterDto
{
    public function __construct(public readonly ?int $districtId) {}

    public static function fromRequest(InitiativeFilterRequest $request): self
    {
        $districtId = $request->validated('district_id');

        return new self($districtId === null ? null : (int) $districtId);
    }
}
