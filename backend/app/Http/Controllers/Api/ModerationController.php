<?php

namespace App\Http\Controllers\Api;

use App\DTO\Moderation\ReviewSubmissionDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Moderation\ReviewSubmissionRequest;
use App\Models\Initiative;
use App\Models\Proposal;
use App\Models\VolunteerSignup;
use App\Services\ModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ModerationController extends Controller
{
    public function proposals(Request $request, ModerationService $moderationService): JsonResponse
    {
        $filters = $request->validate(['status' => ['nullable', 'in:pending,revision_requested,approved,rejected']]);

        return response()->json(['data' => $moderationService->proposals($filters['status'] ?? 'pending')]);
    }

    public function volunteers(Request $request, ModerationService $moderationService): JsonResponse
    {
        $filters = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']]);

        return response()->json(['data' => $moderationService->volunteerSignups($filters['status'] ?? 'pending')]);
    }

    public function reviewProposal(
        ReviewSubmissionRequest $request,
        Proposal $proposal,
        ModerationService $moderationService,
    ): JsonResponse {
        $data = ReviewSubmissionDto::fromRequest($request);

        return response()->json([
            'data' => $moderationService->reviewProposal($proposal, $request->user(), $data),
        ]);
    }

    public function reviewVolunteer(
        ReviewSubmissionRequest $request,
        VolunteerSignup $signup,
        ModerationService $moderationService,
    ): JsonResponse {
        $data = ReviewSubmissionDto::fromRequest($request);

        return response()->json([
            'data' => $moderationService->reviewVolunteerSignup($signup, $request->user(), $data),
        ]);
    }

    public function ballots(Request $request, Initiative $initiative): JsonResponse
    {
        Log::info('Moderator viewed initiative ballot totals', [
            'moderator_id' => $request->user()->id,
            'initiative_id' => $initiative->getKey(),
        ]);
        $countsByChoice = $initiative->ballots()
            ->selectRaw('choice, COUNT(*) as aggregate')
            ->groupBy('choice')
            ->pluck('aggregate', 'choice');
        $counts = [
            'support' => (int) $countsByChoice->get('support', 0),
            'against' => (int) $countsByChoice->get('against', 0),
            'abstain' => (int) $countsByChoice->get('abstain', 0),
        ];

        return response()->json([
            'data' => $counts,
            'meta' => ['total' => array_sum($counts)],
        ]);
    }
}
