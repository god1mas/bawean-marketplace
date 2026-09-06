<?php

namespace App\Providers;

use App\Services\Identity\IndonesianMobileNumber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
    }
}
