<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CurrencyTransaction;
use App\Models\User;
use App\Services\GeoguessrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GameController extends Controller
{
    private const BONUS_OFFERS = [
        'first-order-discount',
        'eve-subscription',
        'wb-first-order',
        'bonus-4',
        'bonus-5',
        'bonus-6',
    ];

    private const BONUS_PRICE = 1000;

    private const MINI_GAME_REWARD = 10;

    private const MATCH_BOARD = [
        'circle', 'circle', 'circle', 'square',
        'triangle', 'square', 'star', 'circle',
        'square', 'triangle', 'circle', 'star',
        'star', 'circle', 'triangle', 'square',
    ];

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

    public function redeemBonus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'offer_id' => ['required', 'string', Rule::in(self::BONUS_OFFERS)],
        ]);

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $source = 'bonus_shop:'.$data['offer_id'];
            $existing = CurrencyTransaction::query()
                ->where('user_id', $user->id)
                ->where('source', $source)
                ->first();

            if ($existing) {
                return response()->json([
                    'code' => $existing->event_id,
                    'diamonds' => $user->diamonds,
                ]);
            }

            if ($user->diamonds < self::BONUS_PRICE) {
                throw ValidationException::withMessages([
                    'offer_id' => ['Недостаточно алмазов, чтобы получить этот бонус.'],
                ]);
            }

            $user->decrement('diamonds', self::BONUS_PRICE);
            $code = 'YKT-'.strtoupper(Str::random(8));

            CurrencyTransaction::query()->create([
                'user_id' => $user->id,
                'source' => $source,
                'event_id' => $code,
                'amount' => -self::BONUS_PRICE,
            ]);

            return response()->json([
                'code' => $code,
                'diamonds' => $user->fresh()->diamonds,
            ]);
        });
    }

    public function claimMiniGameReward(Request $request): JsonResponse
    {
        $data = $request->validate([
            'game_id' => ['required', 'string', Rule::in(['city-quiz', 'three-in-row'])],
            'answer' => ['required_if:game_id,city-quiz', 'string'],
            'selection' => ['required_if:game_id,three-in-row', 'array', 'size:3'],
            'selection.*' => ['required', 'integer', 'distinct', 'between:0,15'],
        ]);

        $correct = $data['game_id'] === 'city-quiz'
            ? $data['answer'] === 'lena'
            : $this->isValidMatch($data['selection']);

        if (!$correct) {
            return response()->json([
                'correct' => false,
                'diamonds_earned' => 0,
                'diamonds' => $request->user()->diamonds,
            ]);
        }

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $source = 'mini-game:'.$data['game_id'];
            $earnedToday = CurrencyTransaction::query()
                ->where('user_id', $user->id)
                ->where('source', $source)
                ->whereDate('created_at', now()->toDateString())
                ->exists();

            if ($earnedToday) {
                return response()->json([
                    'correct' => true,
                    'diamonds_earned' => 0,
                    'diamonds' => $user->diamonds,
                ]);
            }

            $user->increment('diamonds', self::MINI_GAME_REWARD);
            CurrencyTransaction::query()->create([
                'user_id' => $user->id,
                'source' => $source,
                'event_id' => $source.':'.$user->id.':'.now()->toDateString(),
                'amount' => self::MINI_GAME_REWARD,
            ]);

            return response()->json([
                'correct' => true,
                'diamonds_earned' => self::MINI_GAME_REWARD,
                'diamonds' => $user->fresh()->diamonds,
            ]);
        });
    }

    private function isValidMatch(array $selection): bool
    {
        sort($selection);
        $rows = array_unique(array_map(static fn ($index): int => intdiv((int) $index, 4), $selection));
        if (count($rows) !== 1) {
            return false;
        }

        $firstColumn = $selection[0] % 4;
        $sameShape = self::MATCH_BOARD[$selection[0]] === self::MATCH_BOARD[$selection[1]]
            && self::MATCH_BOARD[$selection[1]] === self::MATCH_BOARD[$selection[2]];

        return $sameShape
            && $selection[1] % 4 === $firstColumn + 1
            && $selection[2] % 4 === $firstColumn + 2;
    }
}
