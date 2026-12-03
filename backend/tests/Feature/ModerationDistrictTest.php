<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Initiative;
use App\Models\Proposal;
use App\Models\User;
use App\Models\VolunteerSignup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationDistrictTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_moderators_can_publish_submitted_proposals(): void
    {
        $resident = User::factory()->create();
        $proposal = $this->createProposal($resident);

        $this->actingAs($resident, 'sanctum')
            ->getJson('/api/moderation/proposals')
            ->assertForbidden();

        $this->patchJson("/api/moderation/proposals/{$proposal->id}/review", [
            'status' => 'approved',
            'note' => 'Попытка без роли модератора.',
        ])->assertForbidden();

        $this->getJson('/api/proposals')->assertOk()->assertJsonCount(0, 'data');

        $moderator = User::factory()->create();
        $moderator->role = 'moderator';
        $moderator->save();

        $this->actingAs($moderator, 'sanctum')
            ->patchJson("/api/moderation/proposals/{$proposal->id}/review", [
                'status' => 'approved',
                'note' => 'Проверено.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->getJson('/api/proposals')
            ->assertOk()
            ->assertJsonPath('data.0.id', $proposal->id);

        $initiative = Initiative::query()->where('slug', 'like', "proposal-{$proposal->id}-%")->firstOrFail();
        $this->getJson('/api/initiatives')
            ->assertOk()
            ->assertJsonPath('data.0.slug', $initiative->slug)
            ->assertJsonPath('data.0.title.ru', $proposal->title)
            ->assertJsonPath('data.0.status', 'active');
    }

    public function test_changing_profile_district_invalidates_residency_verification(): void
    {
        $district = $this->createDistrict('central');
        $nextDistrict = $this->createDistrict('north');
        $user = User::factory()->create();
        $user->forceFill([
            'district_id' => $district->id,
            'residency_verified_at' => now(),
        ])->save();

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/me/district', ['district_id' => $nextDistrict->id])
            ->assertOk();

        $this->assertNull($user->fresh()->residency_verified_at);
        $this->assertSame($nextDistrict->id, $user->fresh()->district_id);
    }

    public function test_volunteer_signups_are_reviewed_before_moderator_approval(): void
    {
        $this->postJson('/api/volunteers', [
            'name' => 'Житель',
            'email' => 'volunteer@example.test',
            'message' => 'Готов помочь соседям.',
        ])->assertCreated();

        $signup = VolunteerSignup::query()->firstOrFail();
        $this->assertSame('pending', $signup->status);

        $moderator = User::factory()->create();
        $moderator->role = 'moderator';
        $moderator->save();

        $this->actingAs($moderator, 'sanctum')
            ->patchJson("/api/moderation/volunteers/{$signup->id}/review", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_moderators_can_filter_volunteer_signups_and_identify_duplicate_emails(): void
    {
        VolunteerSignup::query()->create([
            'name' => 'Demo One',
            'email' => 'same@example.test',
            'message' => 'Готов помочь.',
            'status' => 'pending',
        ]);
        VolunteerSignup::query()->create([
            'name' => 'Demo Two',
            'email' => ' SAME@example.test ',
            'message' => 'Могу помочь.',
            'status' => 'pending',
        ]);

        $moderator = User::factory()->create();
        $moderator->forceFill(['role' => 'moderator'])->save();

        $this->actingAs($moderator, 'sanctum')
            ->getJson('/api/moderation/volunteers?status=pending')
            ->assertOk()
            ->assertJsonPath('data.0.possible_duplicate_id', 2)
            ->assertJsonPath('data.1.possible_duplicate_id', 1);
    }

    public function test_volunteer_submissions_are_rate_limited(): void
    {
        $payload = [
            'name' => 'Демо волонтёр',
            'email' => 'demo@example.test',
            'message' => 'Готов помочь соседям.',
        ];

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson('/api/volunteers', $payload)->assertCreated();
        }

        $this->postJson('/api/volunteers', $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('volunteer_signups', 3);
    }

    private function createProposal(User $user): Proposal
    {
        return Proposal::query()->create([
            'user_id' => $user->id,
            'title' => 'Освещение во дворе',
            'category' => 'lighting',
            'place' => 'Северный квартал',
            'body' => 'Добавить освещение у пешеходной дорожки.',
            'status' => 'pending',
        ]);
    }

    private function createDistrict(string $slug): District
    {
        return District::query()->create([
            'slug' => $slug,
            'name_ru' => $slug,
            'name_sah' => $slug,
            'is_active' => true,
        ]);
    }
}
