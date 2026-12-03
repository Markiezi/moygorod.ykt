<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_link_is_one_time_and_revokes_existing_api_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->createToken('existing');

        $this->postJson('/api/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('message', 'Если аккаунт с таким адресом существует, письмо для сброса пароля отправлено.');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token, $user): bool {
            $token = $notification->token;
            $url = $notification->toMail($user)->actionUrl;
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            return parse_url($url, PHP_URL_PATH) === '/reset-password'
                && ($query['token'] ?? null) === $token
                && ($query['email'] ?? null) === $user->email;
        });
        $this->assertNotNull($token);

        $payload = [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-safe-password',
            'password_confirmation' => 'new-safe-password',
        ];

        $this->postJson('/api/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check('new-safe-password', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/reset-password', $payload)->assertUnprocessable();
    }

    public function test_password_reset_token_expires_after_the_configured_hour(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->travel(61)->minutes();

        $this->postJson('/api/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-safe-password',
            'password_confirmation' => 'new-safe-password',
        ])->assertUnprocessable();
    }

    public function test_forgot_password_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();
        $known = User::factory()->create();
        $first = $this->postJson('/api/forgot-password', ['email' => $known->email])
            ->assertOk()
            ->json('message');
        $repeatKnown = $this->postJson('/api/forgot-password', ['email' => $known->email])
            ->assertOk()
            ->json('message');
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])
            ->assertOk()
            ->json('message');

        $this->assertSame($first, $repeatKnown);
        $this->assertSame($repeatKnown, $unknown);
    }
}
