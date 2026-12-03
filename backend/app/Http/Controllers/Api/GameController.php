<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeoguessrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function start(Request $request, GeoguessrService $geoguessr): JsonResponse
    {
        return response()->json($geoguessr->startRound($request->user()));
    }

    public function guess(Request $request, GeoguessrService $geoguessr): JsonResponse
    {
        $data = $request->validate([
            'round_id' => ['required', 'uuid'],
            'latitude' => ['required', 'numeric', 'between:55,73'],
            'longitude' => ['required', 'numeric', 'between:105,160'],
        ]);

        return response()->json($geoguessr->submitGuess(
            $request->user(),
            $data['round_id'],
            (float) $data['latitude'],
            (float) $data['longitude'],
        ));
    }
}
