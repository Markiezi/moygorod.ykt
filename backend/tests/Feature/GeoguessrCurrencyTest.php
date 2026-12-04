<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoguessrCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_in_player_can_earn_currency_once_per_yakutia_round(): void
    {
        $user = User::factory()->create();

        $roundResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/games/geoguessr/rounds')
            ->assertOk()
            ->assertJsonStructure(['round_id', 'scene', 'clue', 'map_bounds'])
            ->assertJsonMissingPath('location');

        $roundId = $roundResponse->json('round_id');

        $guess = [
            'round_id' => $roundId,
            'latitude' => 62.0278,
            'longitude' => 129.7042,
        ];

        $firstResult = $this->postJson('/api/games/geoguessr/guess', $guess)
            ->assertOk()
            ->assertJsonStructure(['location', 'coordinates', 'distance_meters', 'score', 'diamonds_earned', 'diamonds']);

        $diamonds = $firstResult->json('diamonds');
        $this->assertGreaterThanOrEqual(1, $diamonds);
        $this->assertLessThanOrEqual(10, $firstResult->json('diamonds_earned'));
        $this->assertGreaterThan(100, $firstResult->json('coordinates.0'));
        $this->assertGreaterThan(50, $firstResult->json('coordinates.1'));

        $this->postJson('/api/games/geoguessr/guess', $guess)
            ->assertOk()
            ->assertJsonPath('diamonds', $diamonds)
            ->assertJsonPath('diamonds_earned', $firstResult->json('diamonds_earned'));

        $this->assertSame($diamonds, $user->fresh()->diamonds);
        $this->assertDatabaseCount('currency_transactions', 1);
        $this->assertDatabaseHas('currency_transactions', [
            'user_id' => $user->id,
            'source' => 'geoguessr',
            'amount' => $firstResult->json('diamonds_earned'),
        ]);
    }

    public function test_geoguessr_rewards_are_limited_to_one_round_per_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $firstRound = $this->postJson('/api/games/geoguessr/rounds')->assertOk()->json('round_id');
        $firstResult = $this->postJson('/api/games/geoguessr/guess', [
            'round_id' => $firstRound,
            'latitude' => 62.0278,
            'longitude' => 129.7042,
        ])->assertOk();

        $secondRound = $this->postJson('/api/games/geoguessr/rounds')->assertOk()->json('round_id');
        $this->postJson('/api/games/geoguessr/guess', [
            'round_id' => $secondRound,
            'latitude' => 62.0278,
            'longitude' => 129.7042,
        ])->assertOk()
            ->assertJsonPath('diamonds_earned', 0)
            ->assertJsonPath('diamonds', $firstResult->json('diamonds'));

        $this->assertDatabaseCount('currency_transactions', 1);
        $this->assertSame($firstResult->json('diamonds'), $user->fresh()->diamonds);
    }

    public function test_game_rounds_require_authentication_and_guesses_are_validated(): void
    {
        $this->postJson('/api/games/geoguessr/rounds')->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/games/geoguessr/guess', [
                'round_id' => 'not-a-uuid',
                'latitude' => 120,
                'longitude' => 181,
            ])
            ->assertUnprocessable();
    }

    public function test_a_round_cannot_be_submitted_by_another_player(): void
    {
        $owner = User::factory()->create();
        $player = User::factory()->create();

        $roundId = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/games/geoguessr/rounds')
            ->assertOk()
            ->json('round_id');

        $this->actingAs($player, 'sanctum')
            ->postJson('/api/games/geoguessr/guess', [
                'round_id' => $roundId,
                'latitude' => 62,
                'longitude' => 129,
            ])
            ->assertNotFound();

        $this->assertSame(0, $owner->fresh()->diamonds);
        $this->assertSame(0, $player->fresh()->diamonds);
    }

    public function test_guesses_outside_yakutia_are_rejected(): void
    {
        $user = User::factory()->create();
        $roundId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/games/geoguessr/rounds')
            ->assertOk()
            ->json('round_id');

        $this->postJson('/api/games/geoguessr/guess', [
            'round_id' => $roundId,
            'latitude' => 50,
            'longitude' => 129,
        ])->assertUnprocessable();

        $this->assertSame(0, $user->fresh()->diamonds);
    }
}
