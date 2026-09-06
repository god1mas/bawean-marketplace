<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-base leading-6 text-ink">
    <main class="mx-auto w-full max-w-lg px-4 py-8 sm:px-6 sm:py-12">
        <a href="/" class="inline-flex min-h-11 items-center font-semibold text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Bawean Marketplace</a>
        <h1 class="mt-6 text-2xl font-bold leading-8 sm:text-3xl">Masuk ke akun</h1>
        <p class="mt-2 text-muted">Gunakan nomor WhatsApp yang Anda daftarkan.</p>
        @if (session('status'))
            <p role="status" class="mt-4">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mt-6 border-l-4 border-danger p-4 focus-visible:outline-2 focus-visible:outline-danger">
                <h2 class="font-semibold">Periksa kembali isian Anda</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->messages() as $field => $messages)
                        <li><a href="#{{ $field }}" class="text-danger underline">{{ $messages[0] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5"
            x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf
            <div>
                <label for="phone" class="mb-2 block font-medium">Nomor WhatsApp</label>
                <input id="phone" name="phone" type="tel" autocomplete="username" inputmode="tel" required maxlength="64"
                    value="{{ is_string(old('phone')) ? old('phone') : '' }}"
                    aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                    aria-describedby="phone-help{{ $errors->has('phone') ? ' phone-error' : '' }}"
                    class="min-h-12 w-full rounded-md border border-border px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                <p id="phone-help" class="mt-1 text-sm text-muted">Format 08 atau +628. Spasi dan tanda hubung diperbolehkan.</p>
                @error('phone')<p id="phone-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="mb-2 block font-medium">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @if ($errors->has('password')) aria-describedby="password-error" @endif
                    class="min-h-12 w-full rounded-md border border-border px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                @error('password')<p id="password-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>
            <button type="submit" x-bind:disabled="submitting" class="min-h-12 w-full rounded-lg bg-primary-700 px-4 py-3 font-semibold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 disabled:cursor-wait disabled:opacity-60">
                <span x-text="submitting ? 'Memproses…' : 'Masuk'">Masuk</span>
            </button>
        </form>
        <a href="{{ route('password.request') }}" class="mt-4 inline-flex min-h-11 items-center text-primary-700 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Lupa kata sandi?</a>
        <p class="mt-6 text-muted">Belum punya akun? <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Daftar akun</a></p>
    </main>
</body>
</html>
