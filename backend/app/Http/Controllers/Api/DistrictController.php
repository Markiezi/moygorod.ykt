<?php

namespace App\Http\Controllers\Api;

use App\DTO\Districts\SetUserDistrictDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Districts\ManageDistrictRequest;
use App\Http\Requests\Districts\SetUserDistrictRequest;
use App\Models\District;
use App\Services\DistrictService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DistrictController extends Controller
{
    public function index(DistrictService $districtService): JsonResponse
    {
        return response()->json(['data' => $districtService->index()]);
    }

    public function manageIndex(DistrictService $districtService): JsonResponse
    {
        return response()->json(['data' => $districtService->index(false)]);
    }

    public function setProfileDistrict(
        SetUserDistrictRequest $request,
        DistrictService $districtService,
    ): JsonResponse {
        $data = SetUserDistrictDto::fromRequest($request);

        return response()->json([
            'district' => $districtService->setUserDistrict($request->user(), $data->districtId),
        ]);
    }

    public function store(ManageDistrictRequest $request, DistrictService $districtService): JsonResponse
    {
        return response()->json([
            'data' => $districtService->create($request->validated()),
        ], 201);
    }

    public function update(
        ManageDistrictRequest $request,
        District $district,
        DistrictService $districtService,
    ): JsonResponse {
        return response()->json([
            'data' => $districtService->update($district, $request->validated()),
        ]);
    }

    public function profile(Request $request, DistrictService $districtService): JsonResponse
    {
        return response()->json([
            'district' => $districtService->presentUser($request->user()->load('district')),
        ]);
    }
}
