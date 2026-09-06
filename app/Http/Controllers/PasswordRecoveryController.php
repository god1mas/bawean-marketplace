<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecoveryRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\Identity\PasswordRecovery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Timebox;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    public function create(): View
    {
        return view('auth.recovery', ['reset' => false]);
    }

    public function request(RecoveryRequest $request, PasswordRecovery $recovery): RedirectResponse
    {
        (new Timebox)->call(fn () => $recovery->request($request->validated('phone')), 200000);

        return redirect()->route('password.request')->with('status', 'Jika data sesuai, instruksi pemulihan akan dikirim.');
    }

    public function edit(): View
    {
        return view('auth.recovery', ['reset' => true]);
    }

    public function update(ResetPasswordRequest $request, PasswordRecovery $recovery): RedirectResponse
    {
        $valid = (new Timebox)->call(fn () => $recovery->reset(
            $request->validated('phone'), $request->validated('recovery_token'), $request->validated('password'),
        ), 200000);

        if (! $valid) {
            return redirect()->route('password.reset')->withErrors([
                'recovery_token' => 'Token pemulihan tidak valid atau sudah kedaluwarsa.',
            ])->onlyInput('phone');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk kembali.');
    }
}
