<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $reset ? 'Reset kata sandi' : 'Lupa kata sandi' }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-base leading-6 text-ink">
    <main class="mx-auto w-full max-w-lg px-4 py-8 sm:px-6 sm:py-12">
        <a href="/" class="inline-flex min-h-11 items-center font-semibold text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Bawean Marketplace</a>
        <h1 class="mt-6 text-2xl font-bold leading-8">{{ $reset ? 'Reset kata sandi' : 'Lupa kata sandi' }}</h1>
        <p class="mt-2 text-muted">{{ $reset ? 'Masukkan token pemulihan dan kata sandi baru.' : 'Masukkan nomor WhatsApp yang terdaftar.' }}</p>
        @if (! $reset && app(\App\Services\Identity\PasswordRecoveryNotifier::class) instanceof \App\Services\Identity\DisabledPasswordRecoveryNotifier)
            <p class="mt-4 text-muted">Pengiriman instruksi pemulihan belum tersedia.</p>
        @endif
        @if (session('status'))<p role="status" class="mt-4">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mt-6 border-l-4 border-danger p-4 focus-visible:outline-2 focus-visible:outline-danger">
                <h2 class="font-semibold">Periksa kembali isian Anda</h2>
                <ul class="mt-2 list-disc pl-5">
                    @foreach ($errors->messages() as $field => $messages)
                        <li><a href="#{{ $field }}" class="text-danger underline">{{ $messages[0] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route($reset ? 'password.update' : 'password.send') }}" class="mt-6 space-y-5"
            x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf
            @php
                $fields = ['phone' => ['Nomor WhatsApp', 'tel', 'tel']];
                if ($reset) {
                    $fields += ['recovery_token' => ['Token pemulihan', 'text', 'off'], 'password' => ['Kata sandi baru', 'password', 'new-password'], 'password_confirmation' => ['Konfirmasi kata sandi', 'password', 'new-password']];
                }
            @endphp
            @foreach ($fields as $field => [$label, $type, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-2 block font-medium">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
                        @if ($field === 'phone') value="{{ is_string(old('phone')) ? old('phone') : '' }}" maxlength="64" @endif
                        @if ($field === 'recovery_token') minlength="64" maxlength="64" spellcheck="false" autocapitalize="none" @endif
                        @if ($type === 'password') minlength="12" maxlength="72" @endif
                        aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                        aria-describedby="{{ $field }}-help{{ $errors->has($field) ? ' '.$field.'-error' : '' }}"
                        class="min-h-12 w-full rounded-md border border-border px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                    <p id="{{ $field }}-help" class="mt-1 text-sm text-muted">{{ match ($field) {
                        'phone' => 'Format 08 atau +628. Spasi dan tanda hubung diperbolehkan.',
                        'recovery_token' => 'Tempel token dari instruksi pemulihan. Jangan bagikan token ini.',
                        'password' => 'Minimal 12 karakter dengan huruf dan angka, maksimal 72 byte.',
                        default => 'Ketik ulang kata sandi baru.',
                    } }}</p>
                    @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <button type="submit" x-bind:disabled="submitting" class="min-h-12 w-full rounded-lg bg-primary-700 px-4 py-3 font-semibold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 disabled:opacity-60">
                {{ $reset ? 'Simpan kata sandi baru' : 'Minta instruksi pemulihan' }}
            </button>
        </form>
        @if (! $reset)
            <a href="{{ route('password.reset') }}" class="mt-4 inline-flex min-h-11 items-center text-primary-700 underline">Sudah memiliki token pemulihan?</a>
        @endif
        <p><a href="{{ route('login') }}" class="mt-4 inline-flex min-h-11 items-center text-primary-700 underline">Kembali ke halaman masuk</a></p>
    </main>
</body>
</html>
