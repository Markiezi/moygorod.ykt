<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fundraising\BindDemoCardRequest;
use App\Http\Requests\Fundraising\CreateDemoDonationRequest;
use App\Models\FundraisingDonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FundraisingController extends Controller
{
    private const CAMPAIGN_SLUG = 'accessible-yard-demo';

    private const GOAL = 1000000;

    public function show(): JsonResponse
    {
        $donations = FundraisingDonation::query()
            ->where('campaign_slug', self::CAMPAIGN_SLUG)
            ->where('status', 'simulated');

        return response()->json([
            'demo_enabled' => (bool) config('services.demo_features.enabled'),
            'goal' => self::GOAL,
            'raised' => (clone $donations)->sum('amount'),
            'donations_count' => $donations->count(),
        ]);
    }

    public function bindDemoCard(BindDemoCardRequest $request): JsonResponse
    {
        abort_unless(config('services.demo_features.enabled'), 404);

        $user = $request->user();
        $user->forceFill([
            'demo_card_brand' => $request->validated('brand'),
            'demo_card_last_four' => $request->validated('last_four'),
            'demo_card_bound_at' => now(),
        ])->save();

        return response()->json([
            'demo_card' => [
                'brand' => $user->demo_card_brand,
                'last_four' => $user->demo_card_last_four,
                'bound_at' => $user->demo_card_bound_at->toISOString(),
            ],
        ]);
    }

    public function donate(CreateDemoDonationRequest $request): JsonResponse
    {
        abort_unless(config('services.demo_features.enabled'), 404);

        $user = $request->user();
        if (! $user->demo_card_bound_at) {
            return response()->json(['message' => 'Сначала привяжите тестовую карту.'], 422);
        }

        $donation = FundraisingDonation::query()->create([
            'user_id' => $user->id,
            'campaign_slug' => self::CAMPAIGN_SLUG,
            'amount' => $request->validated('amount'),
            'status' => 'simulated',
        ]);

        return response()->json([
            'donation' => [
                'id' => $donation->id,
                'amount' => $donation->amount,
                'status' => $donation->status,
            ],
            'campaign' => $this->campaignTotals(),
        ], 201);
    }

    private function campaignTotals(): array
    {
        $donations = FundraisingDonation::query()
            ->where('campaign_slug', self::CAMPAIGN_SLUG)
            ->where('status', 'simulated');

        return [
            'goal' => self::GOAL,
            'raised' => (clone $donations)->sum('amount'),
            'donations_count' => $donations->count(),
        ];
    }
}
