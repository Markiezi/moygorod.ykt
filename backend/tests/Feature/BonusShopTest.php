<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BonusShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_player_can_redeem_a_bonus_once_and_keep_the_same_code(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['diamonds' => 1000])->save();
        $payload = ['offer_id' => 'first-order-discount'];

        $firstResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/games/bonuses/redeem', $payload)
            ->assertOk()
            ->assertJsonStructure(['code', 'diamonds'])
            ->assertJsonPath('diamonds', 0);

        $this->postJson('/api/games/bonuses/redeem', $payload)
            ->assertOk()
            ->assertJsonPath('code', $firstResponse->json('code'))
            ->assertJsonPath('diamonds', 0);

        $this->assertDatabaseCount('currency_transactions', 1);
        $this->assertDatabaseHas('currency_transactions', [
            'user_id' => $user->id,
            'source' => 'bonus_shop:first-order-discount',
            'event_id' => $firstResponse->json('code'),
            'amount' => -1000,
        ]);
        $this->assertSame(0, $user->fresh()->diamonds);
    }

    public function test_bonus_redemption_requires_authentication_a_valid_offer_and_enough_diamonds(): void
    {
        $payload = ['offer_id' => 'first-order-discount'];
        $this->postJson('/api/games/bonuses/redeem', $payload)->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/games/bonuses/redeem', ['offer_id' => 'unknown-offer'])
            ->assertUnprocessable();
        $this->postJson('/api/games/bonuses/redeem', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('offer_id');

        $this->assertDatabaseCount('currency_transactions', 0);
        $this->assertSame(0, $user->fresh()->diamonds);
    }
}
