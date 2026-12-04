<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAndDemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_can_update_full_name_and_age(): void
    {
        $user = User::factory()->create(['age' => null]);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/me/profile', [
                'name' => 'Мария Иванова Северная',
                'age' => 34,
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Мария Иванова Северная')
            ->assertJsonPath('user.age', 34);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Мария Иванова Северная',
            'age' => 34,
        ]);
    }

    public function test_demo_gosuslugi_login_returns_a_clearly_marked_test_identity(): void
    {
        config()->set('services.demo_features.enabled', true);

        $this->postJson('/api/login/gosuslugi-demo')
            ->assertOk()
            ->assertJsonPath('user.identity_provider', 'gosuslugi_demo')
            ->assertJsonPath('user.name', 'Анна Демонстрационная Тестовая')
            ->assertJsonPath('user.age', 32)
            ->assertJsonPath('user.email', 'demo-user@gosuslugi.example.test')
            ->assertJsonStructure(['token', 'user' => ['demo_card']]);
    }

    public function test_demo_gosuslugi_login_is_disabled_when_demo_features_are_off(): void
    {
        config()->set('services.demo_features.enabled', false);

        $this->postJson('/api/login/gosuslugi-demo')->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'demo-user@gosuslugi.example.test']);
    }
}
