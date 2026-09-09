<?php

namespace App\Providers;

use App\Enums\AdminLevel;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\ReportEvidence;
use App\Models\User;
use App\Models\VerificationEvidence;
use App\Policies\ProductPolicy;
use App\Policies\ReportEvidencePolicy;
use App\Policies\VerificationEvidencePolicy;
use App\Services\Identity\DisabledPasswordRecoveryNotifier;
use App\Services\Identity\IndonesianMobileNumber;
use App\Services\Identity\PasswordRecoveryNotifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PasswordRecoveryNotifier::class, DisabledPasswordRecoveryNotifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(ReportEvidence::class, ReportEvidencePolicy::class);
        Gate::policy(VerificationEvidence::class, VerificationEvidencePolicy::class);

        foreach (['recovery-request', 'recovery-reset'] as $name) {
            RateLimiter::for($name, function (Request $request): array {
                $phone = $request->input('phone');
                $normalized = is_string($phone) ? IndonesianMobileNumber::normalize($phone) : null;
                $response = fn (Request $request, array $headers) => response(
                    'Terlalu banyak percobaan. Coba lagi sebentar.', 429, $headers,
                );

                return [
                    Limit::perMinute(20)->by('ip:'.hash('sha256', (string) $request->ip()))->response($response),
                    Limit::perMinute(5)->by('identity:'.hash('sha256', ($normalized ?? 'invalid').'|'.$request->ip()))->response($response),
                ];
            });
        }

        Gate::define('access-admin', function (User $user): bool {
            $user = $user->fresh();

            return $user !== null && ! $user->trashed()
                && $user->status === UserStatus::Active
                && $user->role === UserRole::Admin
                && $user->admin_level instanceof AdminLevel;
        });

        Gate::define('moderate-platform', fn (User $user): bool => Gate::forUser($user)->allows('access-admin'));
        Gate::define('access-super-admin', function (User $user): bool {
            $user = $user->fresh();

            return $user !== null && ! $user->trashed()
                && $user->status === UserStatus::Active
                && $user->role === UserRole::Admin
                && $user->admin_level === AdminLevel::SuperAdmin;
        });

        RateLimiter::for('login', function (Request $request): array {
            $phone = $request->input('phone');
            $normalized = is_string($phone) ? IndonesianMobileNumber::normalize($phone) : null;
            $response = fn (Request $request, array $headers) => response(
                'Terlalu banyak percobaan masuk. Coba lagi sebentar.', 429, $headers,
            );

            return [
                Limit::perMinute(20)->by('ip:'.hash('sha256', (string) $request->ip()))->response($response),
                Limit::perMinute(5)->by('account:'.hash('sha256', ($normalized ?? 'invalid').'|'.$request->ip()))->response($response),
            ];
        });
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => response('Terlalu banyak percobaan pendaftaran. Coba lagi sebentar.', 429, $headers)));

        $engagementThrottleResponse = fn (Request $request, array $headers) => response(
            'Terlalu banyak permintaan. Coba lagi sebentar.', 429, $headers,
        );

        RateLimiter::for('product-contact', fn (Request $request) => Limit::perMinute(20)
            ->by(hash('sha256', (string) $request->ip().'|'.$request->route('product')))
            ->response($engagementThrottleResponse));
        RateLimiter::for('engagement', fn (Request $request) => Limit::perMinute(30)
            ->by((string) $request->user()?->getAuthIdentifier())
            ->response($engagementThrottleResponse));
        RateLimiter::for('review', fn (Request $request) => Limit::perMinute(5)
            ->by((string) $request->user()?->getAuthIdentifier())
            ->response($engagementThrottleResponse));
        RateLimiter::for('merchant-verification', fn (Request $request) => Limit::perHour(5)
            ->by((string) $request->user()?->getAuthIdentifier())
            ->response($engagementThrottleResponse));
        RateLimiter::for('report', function (Request $request) use ($engagementThrottleResponse): Limit {
            $actor = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'guest:'.hash('sha256', (string) $request->ip());

            return Limit::perHour($request->user() ? 20 : 5)
                ->by($actor)
                ->response($engagementThrottleResponse);
        });
    }
}
