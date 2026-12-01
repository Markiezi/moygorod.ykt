<?php

namespace App\Http\Controllers\Api;

use App\DTO\Moderation\ReviewSubmissionDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Moderation\ReviewSubmissionRequest;
use App\Models\Proposal;
use App\Models\VolunteerSignup;
use App\Services\ModerationService;
use Illuminate\Http\JsonResponse;

class ModerationController extends Controller
{
    public function proposals(ModerationService $moderationService): JsonResponse
    {
        return response()->json(['data' => $moderationService->pendingProposals()]);
    }

    public function volunteers(ModerationService $moderationService): JsonResponse
    {
        return response()->json(['data' => $moderationService->pendingVolunteerSignups()]);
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
}
