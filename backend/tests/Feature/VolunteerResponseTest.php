<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VolunteerSignup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VolunteerResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_confirms_data_transfer_and_can_only_respond_once_per_activity(): void
    {
        $user = User::factory()->create([
            'name' => 'Мария Иванова Северная',
            'age' => 34,
        ]);
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/me/volunteers', [
            'activity' => 'errands',
            'consent' => true,
        ])->assertCreated()
            ->assertJsonPath('data.activity', 'errands')
            ->assertJsonPath('data.status', 'pending');

        $this->postJson('/api/me/volunteers', [
            'activity' => 'errands',
            'consent' => true,
        ])->assertOk();

        $this->assertDatabaseCount('volunteer_signups', 1);
        $signup = VolunteerSignup::query()->firstOrFail();
        $this->assertSame($user->id, $signup->user_id);
        $this->assertSame($user->name, $signup->name);
        $this->assertSame($user->email, $signup->email);
        $this->assertSame(34, $signup->age);
        $this->assertNotNull($signup->data_consent_at);
    }

    public function test_volunteer_response_requires_explicit_consent_and_complete_profile(): void
    {
        $user = User::factory()->create(['age' => null]);
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/me/volunteers', [
            'activity' => 'yard',
            'consent' => false,
        ])->assertUnprocessable();

        $this->postJson('/api/me/volunteers', [
            'activity' => 'yard',
            'consent' => true,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Сначала заполните ФИО и возраст в профиле.');

        $this->assertDatabaseCount('volunteer_signups', 0);
    }

    public function test_volunteer_response_requires_authentication(): void
    {
        $this->postJson('/api/me/volunteers', [
            'activity' => 'neighbors',
            'consent' => true,
        ])->assertUnauthorized();
    }
}
