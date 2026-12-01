<?php

namespace App\DTO\Districts;

use App\Http\Requests\Districts\SetUserDistrictRequest;

class SetUserDistrictDto
{
    public function __construct(public readonly ?int $districtId) {}

    public static function fromRequest(SetUserDistrictRequest $request): self
    {
        return new self($request->validated('district_id'));
    }
}
