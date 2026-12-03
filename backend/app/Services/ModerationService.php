<?php

namespace App\Services;

use App\DTO\Moderation\ReviewSubmissionDto;
use App\Models\Initiative;
use App\Models\Proposal;
use App\Models\User;
use App\Models\VolunteerSignup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ModerationService
{
    public function proposals(string $status): array
    {
        return Proposal::query()
            ->where('status', $status)
            ->addSelect([
                'possible_duplicate_id' => DB::table('proposals as duplicate')
                    ->select('duplicate.id')
                    ->whereRaw('LOWER(TRIM(duplicate.title)) = LOWER(TRIM(proposals.title))')
                    ->whereColumn('duplicate.id', '!=', 'proposals.id')
                    ->whereIn('duplicate.status', ['pending', 'approved'])
                    ->oldest('duplicate.id')
                    ->limit(1),
            ])
            ->with([
                'user:id,name,email',
                'district:id,name_ru,name_sah',
                'photos:id,proposal_id,path',
            ])
            ->oldest('created_at')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function volunteerSignups(string $status): array
    {
        return VolunteerSignup::query()
            ->where('status', $status)
            ->addSelect([
                'possible_duplicate_id' => DB::table('volunteer_signups as duplicate')
                    ->select('duplicate.id')
                    ->whereRaw('LOWER(TRIM(duplicate.email)) = LOWER(TRIM(volunteer_signups.email))')
                    ->whereColumn('duplicate.id', '!=', 'volunteer_signups.id')
                    ->whereIn('duplicate.status', ['pending', 'approved'])
                    ->oldest('duplicate.id')
                    ->limit(1),
            ])
            ->with(['district:id,name_ru,name_sah'])
            ->oldest('created_at')
            ->orderBy('id')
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

        if (! in_array($data->status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Для волонтёрской заявки доступны только одобрение или отклонение.',
            ]);
        }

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
