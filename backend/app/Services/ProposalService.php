<?php

namespace App\Services;

use App\DTO\Proposals\CreateProposalDto;
use App\DTO\Proposals\ProposalSearchDto;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProposalService
{
    public function __construct(private readonly LocalProposalClassifier $classifier) {}

    public function index(ProposalSearchDto $filters): array
    {
        $query = Proposal::query()->where('status', 'approved')->latest();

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

    public function store(User $user, CreateProposalDto $data, string $status = 'pending'): Proposal
    {
        $classification = $this->classifier->classify($data->title, $data->body);
        $proposal = Proposal::create([
            'user_id' => $user->id,
            'district_id' => $user->district_id,
            'title' => $data->title,
            'category' => $data->category,
            'place' => $data->place,
            'body' => $data->body,
            'status' => $status,
            'ai_suggested_category' => $classification['category'],
            'ai_classification_status' => $classification['status'],
        ]);

        foreach ($data->photos as $photo) {
            $path = $photo->store('proposals', 'public');
            $proposal->photos()->create([
                'path' => Storage::disk('public')->url($path),
            ]);
        }

        return $proposal;
    }

    public function mine(User $user): array
    {
        return Proposal::query()
            ->where('user_id', $user->id)
            ->with('photos:id,proposal_id,path')
            ->latest()
            ->get()
            ->all();
    }

    public function update(User $user, Proposal $proposal, CreateProposalDto $data): Proposal
    {
        return DB::transaction(function () use ($user, $proposal, $data): Proposal {
            $proposal = Proposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if ($proposal->user_id !== $user->id) {
                throw new AuthorizationException('Нельзя редактировать чужое предложение.');
            }

            if (! in_array($proposal->status, ['draft', 'revision_requested'], true)) {
                throw new ConflictHttpException('Редактировать можно только черновик или предложение, возвращённое на доработку.');
            }

            if ($proposal->photos()->count() + count($data->photos) > 4) {
                throw ValidationException::withMessages([
                    'photos' => 'К предложению можно прикрепить не больше 4 фотографий.',
                ]);
            }

            $classification = $this->classifier->classify($data->title, $data->body);
            $proposal->update([
                'title' => $data->title,
                'category' => $data->category,
                'place' => $data->place,
                'body' => $data->body,
                'status' => 'draft',
                'ai_suggested_category' => $classification['category'],
                'ai_classification_status' => $classification['status'],
            ]);

            foreach ($data->photos as $photo) {
                $path = $photo->store('proposals', 'public');
                $proposal->photos()->create(['path' => Storage::disk('public')->url($path)]);
            }

            return $proposal->refresh()->load('photos:id,proposal_id,path');
        });
    }

    public function submit(User $user, Proposal $proposal): Proposal
    {
        return DB::transaction(function () use ($user, $proposal): Proposal {
            $proposal = Proposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if ($proposal->user_id !== $user->id) {
                throw new AuthorizationException('Нельзя отправить чужое предложение.');
            }

            if (! in_array($proposal->status, ['draft', 'revision_requested'], true)) {
                throw new ConflictHttpException('Это предложение нельзя повторно отправить на модерацию.');
            }

            $proposal->update([
                'status' => 'pending',
                'reviewer_id' => null,
                'reviewed_at' => null,
                'moderation_note' => null,
            ]);

            return $proposal->refresh();
        });
    }
}
