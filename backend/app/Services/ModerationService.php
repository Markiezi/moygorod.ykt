<?php

namespace App\Services;

use App\DTO\Moderation\ReviewSubmissionDto;
use App\Models\Initiative;
use App\Models\Proposal;
use App\Models\User;
use App\Models\VolunteerSignup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ModerationService
{
    public function pendingProposals(): array
    {
        return Proposal::query()
            ->where('status', 'pending')
            ->with([
                'user:id,name,email',
                'district:id,name_ru,name_sah',
                'photos:id,proposal_id,path',
            ])
            ->oldest()
            ->get()
            ->all();
    }

    public function pendingVolunteerSignups(): array
    {
        return VolunteerSignup::query()
            ->where('status', 'pending')
            ->with(['district:id,name_ru,name_sah'])
            ->oldest()
            ->get()
            ->all();
    }

    public function reviewProposal(Proposal $proposal, User $reviewer, ReviewSubmissionDto $data): Proposal
    {
        return DB::transaction(function () use ($proposal, $reviewer, $data): Proposal {
            $proposal = Proposal::query()
                ->whereKey($proposal->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePending($proposal->status);

            $proposal->update([
                'status' => $data->status,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
                'moderation_note' => $data->note,
            ]);

            if ($data->status === 'approved') {
                $this->publishAsInitiative($proposal);
            }

            return $proposal->refresh();
        });
    }

    public function reviewVolunteerSignup(
        VolunteerSignup $signup,
        User $reviewer,
        ReviewSubmissionDto $data,
    ): VolunteerSignup {
        $this->ensurePending($signup->status);

        $signup->update([
            'status' => $data->status,
            'reviewer_id' => $reviewer->id,
            'reviewed_at' => now(),
            'moderation_note' => $data->note,
        ]);

        return $signup->refresh();
    }

    private function ensurePending(string $status): void
    {
        if ($status !== 'pending') {
            throw new ConflictHttpException('Эта заявка уже рассмотрена.');
        }
    }

    private function publishAsInitiative(Proposal $proposal): void
    {
        $slug = 'proposal-'.$proposal->id.'-'.(Str::limit(Str::slug($proposal->title), 200, '') ?: 'initiative');
        $summary = Str::limit(Str::squish($proposal->body), 255);
        $images = [
            'improvement' => 'roads',
            'lighting' => 'lighting',
            'transport' => 'roads',
            'care' => 'people',
        ];

        Initiative::query()->create([
            'slug' => $slug,
            'title_ru' => $proposal->title,
            'title_sah' => $proposal->title,
            'summary_ru' => $summary,
            'summary_sah' => $summary,
            'image' => $images[$proposal->category] ?? 'lighting',
            'status' => 'active',
            'district_id' => $proposal->district_id,
        ]);
    }
}
