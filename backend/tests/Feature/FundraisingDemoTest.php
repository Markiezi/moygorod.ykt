<?php

namespace Tests\Feature;

use App\Models\FundraisingDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundraisingDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_donation_requires_a_bound_test_card_and_updates_campaign_totals(): void
    {
        config()->set('services.demo_features.enabled', true);
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/fundraising/donations', ['amount' => 1000])->assertUnprocessable();

        $this->putJson('/api/me/demo-card', [
            'brand' => 'mir',
            'last_four' => '1234',
            'card_number' => 'not-stored',
            'cvv' => 'not-stored',
        ])->assertUnprocessable();

        $this->putJson('/api/me/demo-card', [
            'brand' => 'mir',
            'last_four' => '1234',
        ])->assertOk()
            ->assertJsonPath('demo_card.brand', 'mir')
            ->assertJsonPath('demo_card.last_four', '1234');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'demo_card_brand' => 'mir',
            'demo_card_last_four' => '1234',
        ]);

        $this->postJson('/api/fundraising/donations', ['amount' => 1250])
            ->assertCreated()
            ->assertJsonPath('donation.status', 'simulated')
            ->assertJsonPath('campaign.raised', 1250)
            ->assertJsonPath('campaign.donations_count', 1);

        $this->assertDatabaseHas('fundraising_donations', [
            'user_id' => $user->id,
            'amount' => 1250,
            'status' => 'simulated',
        ]);
        $this->assertSame(1, FundraisingDonation::query()->count());
    }

    public function test_demo_payment_features_are_disabled_when_configured_off(): void
    {
        config()->set('services.demo_features.enabled', false);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/me/demo-card', ['brand' => 'mir', 'last_four' => '1234'])
            ->assertNotFound();
    }

    public function test_card_binding_only_accepts_four_test_digits(): void
    {
        config()->set('services.demo_features.enabled', true);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/me/demo-card', ['brand' => 'mir', 'last_four' => '12345'])
            ->assertUnprocessable();

        $this->assertDatabaseMissing('users', ['id' => $user->id, 'demo_card_last_four' => '12345']);
    }
}
