<?php

namespace App\DTO\Proposals;

use App\Http\Requests\Proposals\ProposalIndexRequest;

class ProposalSearchDto
{
    public function __construct(public readonly ?string $query) {}

    public static function fromRequest(ProposalIndexRequest $request): self
    {
        return new self($request->validated('q'));
    }
}
