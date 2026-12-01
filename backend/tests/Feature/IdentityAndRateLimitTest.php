<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentityAndRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_unconfigured_residency_provider_fails_closed(): void
    {
        $district = District::query()->create([
            'slug' => 'central',
            'name_ru' => 'Центральный округ',
            'name_sah' => 'Орто уокурук',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['district_id' => $district->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/me/residency-verification', ['reference' => 'temporary-code'])
            ->assertServiceUnavailable();

        $this->assertNull($user->fresh()->residency_verified_at);
    }

    public function test_login_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'unknown@example.test',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }
}
