<?php

namespace App\Http\Controllers\Api;

use App\DTO\Proposals\CreateProposalDto;
use App\DTO\Proposals\ProposalSearchDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Proposals\ProposalIndexRequest;
use App\Http\Requests\Proposals\StoreProposalRequest;
use App\Models\Proposal;
use App\Services\ProposalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProposalController extends Controller
{
    public function index(ProposalIndexRequest $request, ProposalService $proposalService): JsonResponse
    {
        $filters = ProposalSearchDto::fromRequest($request);

        return response()->json(['data' => $proposalService->index($filters)]);
    }

    public function store(StoreProposalRequest $request, ProposalService $proposalService): JsonResponse
    {
        $data = CreateProposalDto::fromRequest($request);
        $proposal = $proposalService->store($request->user(), $data);

        return response()->json([
            'id' => $proposal->id,
            'title' => $proposal->title,
            'status' => $proposal->status,
        ], 201);
    }

    public function mine(Request $request, ProposalService $proposalService): JsonResponse
    {
        return response()->json(['data' => $proposalService->mine($request->user())]);
    }

    public function storeDraft(StoreProposalRequest $request, ProposalService $proposalService): JsonResponse
    {
        $proposal = $proposalService->store($request->user(), CreateProposalDto::fromRequest($request), 'draft');

        return response()->json(['data' => $proposal], 201);
    }

    public function update(
        StoreProposalRequest $request,
        Proposal $proposal,
        ProposalService $proposalService,
    ): JsonResponse {
        $updated = $proposalService->update($request->user(), $proposal, CreateProposalDto::fromRequest($request));

        return response()->json(['data' => $updated]);
    }

    public function submit(Request $request, Proposal $proposal, ProposalService $proposalService): JsonResponse
    {
        return response()->json([
            'data' => $proposalService->submit($request->user(), $proposal),
        ]);
    }
}
