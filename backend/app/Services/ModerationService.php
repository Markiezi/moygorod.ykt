<?php

namespace App\Services;

use App\DTO\Moderation\ReviewSubmissionDto;
use App\Models\Proposal;
use App\Models\User;
use App\Models\VolunteerSignup;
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
        $this->ensurePending($proposal->status);

        $proposal->update([
            'status' => $data->status,
            'reviewer_id' => $reviewer->id,
            'reviewed_at' => now(),
            'moderation_note' => $data->note,
        ]);

        return $proposal->refresh();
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
}
