<?php

namespace App\Http\Controllers\Api;

use App\DTO\Volunteers\VolunteerSignupDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Volunteers\StoreVolunteerRequest;
use App\Services\VolunteerService;
use Illuminate\Http\JsonResponse;

class VolunteerController extends Controller
{
    public function store(StoreVolunteerRequest $request, VolunteerService $volunteerService): JsonResponse
    {
        $data = VolunteerSignupDto::fromRequest($request);

        $volunteerService->register($data);

        return response()->json(['ok' => true], 201);
    }
}
