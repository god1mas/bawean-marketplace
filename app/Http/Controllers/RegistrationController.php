<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $attributes = $request->safe()->only(['name', 'phone', 'email', 'district', 'village']);
        // Client input is always a plaintext literal, even when it resembles a hash.
        $attributes['password'] = Hash::make($request->validated('password'));
        $user = new User($attributes);
        $user->role = UserRole::Member;
        $user->status = UserStatus::Active;
        $user->consent_at = now();

        try {
            // A single insert is atomic; the database enforces uniqueness during races.
            $user->save();
        } catch (UniqueConstraintViolationException) {
            // Do not log the SQL bindings containing account information/password hash.
            throw ValidationException::withMessages([
                'phone' => 'Nomor WhatsApp atau email tidak dapat digunakan. Periksa kembali data Anda.',
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect('/')->with('status', 'Akun berhasil dibuat. Anda sudah masuk.');
    }
}
