<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\District;
use App\Models\Initiative;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class VotingSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_an_email_verification_notification(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Новый житель',
            'email' => 'new-resident@example.test',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
        ])->assertCreated();

        $user = User::query()->where('email', 'new-resident@example.test')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_is_required_and_a_resident_can_update_their_single_ballot(): void
    {
        $user = User::factory()->unverified()->create();
        $district = $this->createDistrict();
        $initiative = $this->createInitiative();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'support'])
            ->assertForbidden();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->getJson($verificationUrl)->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);

        $user->forceFill([
            'district_id' => $district->id,
            'residency_verified_at' => now(),
        ])->save();
        $this->actingAs($user->fresh(), 'sanctum');

        $this->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'support'])
            ->assertOk()
            ->assertJson(['support' => 100, 'total' => 1, 'my_choice' => 'support']);

        $this->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'support'])
            ->assertOk();

        $this->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'against'])
            ->assertOk()
            ->assertJson(['support' => 0, 'against' => 100, 'total' => 1, 'my_choice' => 'against']);

        $this->assertDatabaseCount('ballots', 1);
        $this->assertDatabaseHas('ballots', [
            'user_id' => $user->id,
            'initiative_id' => $initiative->id,
            'choice' => 'against',
        ]);
    }

    public function test_expired_initiatives_do_not_accept_votes_even_if_status_is_active(): void
    {
        $user = User::factory()->create();
        $district = $this->createDistrict();
        $user->forceFill([
            'district_id' => $district->id,
            'residency_verified_at' => now(),
        ])->save();
        $initiative = $this->createInitiative(['closed_on' => now()->subDay()->toDateString()]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'support'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('ballots', 0);
    }

    public function test_results_can_be_filtered_by_the_district_recorded_with_each_ballot(): void
    {
        $central = $this->createDistrict();
        $north = $this->createDistrict('north');
        $initiative = $this->createInitiative();
        $supporter = $this->createVerifiedResident($central);
        $opponent = $this->createVerifiedResident($north);

        $this->actingAs($supporter, 'sanctum')
            ->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'support'])
            ->assertOk();
        $this->actingAs($opponent, 'sanctum')
            ->postJson("/api/initiatives/{$initiative->slug}/ballots", ['choice' => 'against'])
            ->assertOk();

        $this->getJson("/api/initiatives/{$initiative->slug}?district_id={$central->id}")
            ->assertOk()
            ->assertJson(['support' => 100, 'against' => 0, 'total' => 1]);
        $this->getJson("/api/initiatives/{$initiative->slug}?district_id={$north->id}")
            ->assertOk()
            ->assertJson(['support' => 0, 'against' => 100, 'total' => 1]);
    }

    public function test_moderators_can_view_aggregate_ballot_totals_without_voter_identity(): void
    {
        $district = $this->createDistrict();
        $initiative = $this->createInitiative();
        $resident = $this->createVerifiedResident($district);
        $anotherResident = $this->createVerifiedResident($district);
        Ballot::query()->create([
            'user_id' => $resident->id,
            'initiative_id' => $initiative->id,
            'district_id' => $district->id,
            'choice' => 'support',
        ]);
        Ballot::query()->create([
            'user_id' => $anotherResident->id,
            'initiative_id' => $initiative->id,
            'district_id' => $district->id,
            'choice' => 'against',
        ]);
        $moderator = User::factory()->create();
        $moderator->forceFill(['role' => 'moderator'])->save();

        $this->actingAs($resident, 'sanctum')
            ->getJson("/api/moderation/initiatives/{$initiative->slug}/ballots")
            ->assertForbidden();

        Log::shouldReceive('info')->once()->with('Moderator viewed initiative ballot totals', [
            'moderator_id' => $moderator->id,
            'initiative_id' => $initiative->id,
        ]);

        $this->actingAs($moderator, 'sanctum')
            ->getJson("/api/moderation/initiatives/{$initiative->slug}/ballots")
            ->assertOk()
            ->assertJsonPath('data.support', 1)
            ->assertJsonPath('data.against', 1)
            ->assertJsonPath('data.abstain', 0)
            ->assertJsonMissingPath('data.account_id')
            ->assertJsonMissingPath('data.name')
            ->assertJsonPath('meta.total', 2);
    }

    private function createInitiative(array $overrides = []): Initiative
    {
        return Initiative::query()->create(array_merge([
            'slug' => 'community-park',
            'title_ru' => 'Парк района',
            'title_sah' => 'Дьокуускай парк',
            'summary_ru' => 'Инициатива жителей',
            'summary_sah' => 'Олохтоохтор инициатива',
            'image' => 'park',
            'status' => 'active',
            'featured' => false,
            'support_count' => 0,
            'against_count' => 0,
            'abstain_count' => 0,
            'closed_on' => null,
        ], $overrides));
    }

    private function createDistrict(string $slug = 'central'): District
    {
        return District::query()->create([
            'slug' => $slug,
            'name_ru' => $slug,
            'name_sah' => 'Орто уокурук',
            'is_active' => true,
        ]);
    }

    private function createVerifiedResident(District $district): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'district_id' => $district->id,
            'residency_verified_at' => now(),
        ])->save();

        return $user;
    }
}
