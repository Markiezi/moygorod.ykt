<?php

namespace App\Http\Controllers\Api;

use App\DTO\Initiatives\VoteInitiativeDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Initiatives\VoteInitiativeRequest;
use App\Models\Initiative;
use App\Services\InitiativeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InitiativeController extends Controller
{
    public function index(Request $request, InitiativeService $initiativeService): JsonResponse
    {
        $userId = $request->user('sanctum')?->id;

        return response()->json(['data' => $initiativeService->index($userId)]);
    }

    public function show(Request $request, Initiative $initiative, InitiativeService $initiativeService): JsonResponse
    {
        $userId = $request->user('sanctum')?->id;

        return response()->json($initiativeService->show($initiative, $userId));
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
