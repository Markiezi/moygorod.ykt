<?php

namespace App\Http\Controllers\Api;

use App\DTO\Initiatives\InitiativeFilterDto;
use App\DTO\Initiatives\VoteInitiativeDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Initiatives\InitiativeFilterRequest;
use App\Http\Requests\Initiatives\VoteInitiativeRequest;
use App\Models\Initiative;
use App\Services\InitiativeService;
use Illuminate\Http\JsonResponse;

class InitiativeController extends Controller
{
    public function index(
        InitiativeFilterRequest $request,
        InitiativeService $initiativeService,
    ): JsonResponse {
        $filters = InitiativeFilterDto::fromRequest($request);
        $userId = $request->user('sanctum')?->id;

        return response()->json(['data' => $initiativeService->index($userId, $filters)]);
    }

    public function show(
        InitiativeFilterRequest $request,
        Initiative $initiative,
        InitiativeService $initiativeService,
    ): JsonResponse {
        $filters = InitiativeFilterDto::fromRequest($request);
        $userId = $request->user('sanctum')?->id;

        return response()->json($initiativeService->show($initiative, $userId, $filters));
    }

    public function vote(VoteInitiativeRequest $request, Initiative $initiative, InitiativeService $initiativeService): JsonResponse
    {
        $data = VoteInitiativeDto::fromRequest($request);

        $result = $initiativeService->vote($initiative, $request->user(), $data);

        if ($result === null) {
            return response()->json([
                'message' => 'Голосование по этой инициативе уже завершено.',
            ], 422);
        }

        return response()->json($result);
    }
}
