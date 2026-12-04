<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiniGameRewardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_correct_quiz_answer_awards_currency_only_once_per_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/games/mini-games/claim', [
            'game_id' => 'city-quiz',
            'answer' => 'kolyma',
        ])->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('diamonds_earned', 0);

        $this->postJson('/api/games/mini-games/claim', [
            'game_id' => 'city-quiz',
            'answer' => 'lena',
        ])->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('diamonds_earned', 10)
            ->assertJsonPath('diamonds', 10);

        $this->postJson('/api/games/mini-games/claim', [
            'game_id' => 'city-quiz',
            'answer' => 'lena',
        ])->assertOk()
            ->assertJsonPath('diamonds_earned', 0)
            ->assertJsonPath('diamonds', 10);

        $this->assertDatabaseCount('currency_transactions', 1);
        $this->assertSame(10, $user->fresh()->diamonds);
    }

    public function test_three_in_a_row_requires_a_matching_horizontal_line(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/games/mini-games/claim', [
            'game_id' => 'three-in-row',
            'selection' => [0, 4, 8],
        ])->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('diamonds_earned', 0);

        $this->postJson('/api/games/mini-games/claim', [
            'game_id' => 'three-in-row',
            'selection' => [0, 1, 2],
        ])->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('diamonds_earned', 10);

        $this->assertDatabaseCount('currency_transactions', 1);
        $this->assertSame(10, $user->fresh()->diamonds);
    }
}
