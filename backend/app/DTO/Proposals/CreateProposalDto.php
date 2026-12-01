<?php

namespace App\DTO\Proposals;

use App\Http\Requests\Proposals\StoreProposalRequest;
use Illuminate\Http\UploadedFile;

class CreateProposalDto
{
    /**
     * @param  list<UploadedFile>  $photos
     */
    public function __construct(
        public readonly string $title,
        public readonly string $category,
        public readonly ?string $place,
        public readonly string $body,
        public readonly array $photos,
    ) {}

    public static function fromRequest(StoreProposalRequest $request): self
    {
        $data = $request->validated();

        return new self(
            $data['title'],
            $data['category'],
            $data['place'] ?? null,
            $data['body'],
            $data['photos'] ?? [],
        );
    }
}
