<?php

namespace App\Http\Controllers\Api;

use App\DTO\Volunteers\VolunteerSignupDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Volunteers\StoreVolunteerRequest;
use App\Http\Requests\Volunteers\VolunteerResponseRequest;
use App\Models\VolunteerSignup;
use App\Services\VolunteerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VolunteerController extends Controller
{
    public function store(StoreVolunteerRequest $request, VolunteerService $volunteerService): JsonResponse
    {
        $data = VolunteerSignupDto::fromRequest($request);

        $volunteerService->register($data);

        return response()->json(['ok' => true], 201);
    }

    public function mine(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->volunteerSignups()
                ->get(['activity', 'status'])
                ->map(fn (VolunteerSignup $signup) => [
                    'activity' => $signup->activity,
                    'status' => $signup->status,
                ]),
        ]);
    }

    public function respond(
        VolunteerResponseRequest $request,
        VolunteerService $volunteerService,
    ): JsonResponse {
        $user = $request->user();
        if (! $user->name || $user->age === null) {
            return response()->json(['message' => 'Сначала заполните ФИО и возраст в профиле.'], 422);
        }

        $signup = $volunteerService->respondForOpportunity($user, $request->validated('activity'));

        return response()->json([
            'data' => ['activity' => $signup->activity, 'status' => $signup->status],
        ], $signup->wasRecentlyCreated ? 201 : 200);
    }
}
