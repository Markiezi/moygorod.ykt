<?php

namespace App\DTO\News;

use App\Http\Requests\News\NewsIndexRequest;

class NewsFilterDto
{
    public function __construct(
        public readonly ?string $query,
        public readonly ?string $topic,
        public readonly string $sort,
    ) {}

    public static function fromRequest(NewsIndexRequest $request): self
    {
        $data = $request->validated();

        return new self(
            $data['q'] ?? null,
            $data['topic'] ?? null,
            $data['sort'] ?? 'newest',
        );
    }
}
