<?php

namespace App\DTO\Moderation;

use App\Http\Requests\Moderation\ReviewSubmissionRequest;

class ReviewSubmissionDto
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $note,
    ) {}

    public static function fromRequest(ReviewSubmissionRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $data['note'] ?? null);
    }
}
