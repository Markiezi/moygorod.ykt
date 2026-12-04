<?php

namespace App\Providers;

use App\Contracts\ResidentIdentityProvider;
use App\Models\User;
use App\Services\LocalResidentIdentityProvider;
use App\Services\UnavailableResidentIdentityProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local') && config('app.debug')) {
            $this->app->bind(
                ResidentIdentityProvider::class,
                fn () => new LocalResidentIdentityProvider(config('residency.local_verification_code')),
            );

            return;
        }

        $this->app->bind(ResidentIdentityProvider::class, UnavailableResidentIdentityProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('moderate', fn (User $user) => in_array($user->role, ['moderator', 'admin'], true));
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim(config('services.frontend_url'), '/')
            .'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]));

        RateLimiter::for('api', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return Limit::perMinute(60)->by($userId ? 'api-user:'.$userId : 'api-ip:'.$request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by('login-ip:'.$request->ip()),
                Limit::perMinute(5)->by('login-email:'.$email),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(3)->by('register-ip:'.$request->ip()),
                Limit::perHour(5)->by('register-ip-hour:'.$request->ip()),
            ];
        });

        RateLimiter::for('vote', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return [
                Limit::perMinute(10)->by('vote-user:'.($userId ?: $request->ip())),
                Limit::perMinute(30)->by('vote-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('verification', function (Request $request) {
            return Limit::perMinute(6)->by('verification-ip:'.$request->ip());
        });

        RateLimiter::for('game', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return Limit::perMinute(30)->by('game-user:'.($userId ?: $request->ip()));
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return [
                Limit::perMinute(3)->by('password-reset-ip:'.$request->ip()),
                Limit::perHour(5)->by('password-reset-email:'.Str::lower((string) $request->input('email'))),
            ];
        });

        RateLimiter::for('proposal-submission', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return [
                Limit::perMinute(5)->by('proposal-ip:'.$request->ip()),
                Limit::perHour(5)->by('proposal-user:'.($userId ?: $request->ip())),
            ];
        });

        RateLimiter::for('volunteer-submission', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();
            $identity = $userId
                ? 'user:'.$userId
                : 'email:'.Str::lower((string) $request->input('email', $request->ip()));

            return [
                Limit::perMinute(3)->by('volunteer-ip:'.$request->ip()),
                Limit::perHour(3)->by('volunteer-identity:'.$identity),
            ];
        });

        RateLimiter::for('fundraising-donation', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return [
                Limit::perMinute(5)->by('fundraising-ip:'.$request->ip()),
                Limit::perHour(20)->by('fundraising-user:'.($userId ?: $request->ip())),
            ];
        });

        RateLimiter::for('demo-card-binding', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return [
                Limit::perMinute(5)->by('demo-card-user:'.($userId ?: $request->ip())),
                Limit::perHour(10)->by('demo-card-ip:'.$request->ip()),
            ];
        });
    }
}
