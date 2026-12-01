<?php

namespace App\Services;

use App\DTO\Proposals\CreateProposalDto;
use App\DTO\Proposals\ProposalSearchDto;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class ProposalService
{
    public function index(ProposalSearchDto $filters): array
    {
        $query = Proposal::query()->latest();

        if (! empty($filters->query)) {
            $term = '%'.$filters->query.'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('title', 'ilike', $term)
                    ->orWhere('place', 'ilike', $term)
                    ->orWhere('body', 'ilike', $term);
            });
        }

        return $query->limit(5)
            ->get(['id', 'title', 'category', 'place', 'created_at'])
            ->all();
    }

    public function store(User $user, CreateProposalDto $data): Proposal
    {
        $proposal = Proposal::create([
            'user_id' => $user->id,
            'title' => $data->title,
            'category' => $data->category,
            'place' => $data->place,
            'body' => $data->body,
        ]);

        foreach ($data->photos as $photo) {
            $path = $photo->store('proposals', 'public');
            $proposal->photos()->create([
                'path' => Storage::disk('public')->url($path),
            ]);
        }

        return $proposal;
    }
}
