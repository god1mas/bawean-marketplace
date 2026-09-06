<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::guard('web')->attemptWhen(
            $request->safe()->only(['phone', 'password']),
            fn (User $user): bool => $user->status === UserStatus::Active,
        )) {
            return redirect()->route('login')
                ->withErrors(['phone' => 'Nomor WhatsApp atau kata sandi tidak sesuai.'])
                ->onlyInput('phone');
        }

        $request->session()->regenerate();

        return redirect($this->intendedPath($request));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function intendedPath(Request $request): string
    {
        $intended = $request->session()->pull('url.intended');
        if (! is_string($intended) || preg_match('/[\x00-\x20\x7f\\\\]/', rawurldecode($intended))) {
            return '/';
        }

        $parts = parse_url($intended);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return '/';
        }

        if (isset($parts['scheme']) || isset($parts['host'])) {
            $origin = parse_url($request->getSchemeAndHttpHost());
            if (($parts['scheme'] ?? null) !== $origin['scheme']
                || ($parts['host'] ?? null) !== $origin['host']
                || ($parts['port'] ?? null) !== ($origin['port'] ?? null)) {
                return '/';
            }
        }

        $path = $parts['path'] ?? '/';
        $decodedPath = rawurldecode($path);
        if (! str_starts_with($decodedPath, '/') || str_starts_with($decodedPath, '//')
            || in_array(rtrim($decodedPath, '/'), ['/masuk', '/daftar', '/keluar'], true)) {
            return '/';
        }

        // Always emit a local path, even when Laravel stored an absolute intended URL.
        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
