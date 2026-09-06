<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Apply after auth on protected web routes only.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            throw new AuthenticationException;
        }

        // Do not trust a user instance cached before an account status change.
        $user = $request->user()->fresh();
        if ($user !== null && ! $user->trashed() && $user->status === UserStatus::Active) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'phone' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
        ]);
    }
}
