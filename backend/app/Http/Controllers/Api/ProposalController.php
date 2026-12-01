<?php

namespace App\Http\Controllers\Api;

use App\DTO\Proposals\CreateProposalDto;
use App\DTO\Proposals\ProposalSearchDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Proposals\ProposalIndexRequest;
use App\Http\Requests\Proposals\StoreProposalRequest;
use App\Services\ProposalService;
use Illuminate\Http\JsonResponse;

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
}
