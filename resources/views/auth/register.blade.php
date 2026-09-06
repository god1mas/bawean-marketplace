<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Daftar akun — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-base leading-6 text-ink">
    <main class="mx-auto w-full max-w-lg px-4 py-8 sm:px-6 sm:py-12">
        <a href="/" class="inline-flex min-h-11 items-center font-semibold text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Bawean Marketplace</a>
        <h1 class="mt-6 text-2xl font-bold leading-8 sm:text-3xl">Daftar akun</h1>
        <p class="mt-2 text-muted">Gunakan nomor ponsel yang dapat menerima pesan WhatsApp.</p>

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

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-5"
            x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf
            @foreach ([
                'name' => ['Nama lengkap', 'text', 'name', 100],
                'phone' => ['Nomor WhatsApp', 'tel', 'tel', 64],
                'email' => ['Email (opsional)', 'email', 'email', 150],
            ] as $field => [$label, $type, $autocomplete, $maxlength])
                <div>
                    <label for="{{ $field }}" class="mb-2 block font-medium">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                        value="{{ is_string(old($field)) ? old($field) : '' }}" maxlength="{{ $maxlength }}" @required($field !== 'email')
                        aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                        aria-describedby="{{ $field }}-help{{ $errors->has($field) ? ' '.$field.'-error' : '' }}"
                        class="min-h-12 w-full rounded-md border border-border px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                    <p id="{{ $field }}-help" class="mt-1 text-sm text-muted">{{ match ($field) {
                        'phone' => 'Format 08 atau +628. Spasi dan tanda hubung diperbolehkan.',
                        'email' => 'Boleh dikosongkan. Nomor WhatsApp tetap menjadi identitas utama akun.',
                        default => 'Nama yang akan digunakan pada akun Anda.',
                    } }}</p>
                    @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <fieldset class="space-y-4">
                <legend class="font-semibold">Lokasi akun</legend>
                <p id="location-help" class="mt-2 text-sm text-muted">Lokasi umum Anda, bukan alamat lengkap atau lokasi publik penjual.</p>
                <div>
                    <label for="district" class="mb-2 block font-medium">Kecamatan</label>
                    <select id="district" name="district" required aria-describedby="location-help{{ $errors->has('district') ? ' district-error' : '' }}"
                        aria-invalid="{{ $errors->has('district') ? 'true' : 'false' }}"
                        class="min-h-12 w-full rounded-md border border-border bg-white px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                        <option value="">Pilih kecamatan</option>
                        @foreach (['Sangkapura', 'Tambak'] as $district)
                            <option value="{{ $district }}" @selected(old('district') === $district)>{{ $district }}</option>
                        @endforeach
                    </select>
                    @error('district')<p id="district-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="village" class="mb-2 block font-medium">Desa</label>
                    <input id="village" name="village" type="text" required maxlength="100" value="{{ is_string(old('village')) ? old('village') : '' }}"
                        aria-describedby="location-help{{ $errors->has('village') ? ' village-error' : '' }}" aria-invalid="{{ $errors->has('village') ? 'true' : 'false' }}"
                        class="min-h-12 w-full rounded-md border border-border px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                    @error('village')<p id="village-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
            </fieldset>

            @foreach (['password' => 'Kata sandi', 'password_confirmation' => 'Konfirmasi kata sandi'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="mb-2 block font-medium">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password" required minlength="12" maxlength="72"
                        aria-describedby="password-help{{ $errors->has($field) ? ' '.$field.'-error' : '' }}" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                        class="min-h-12 w-full rounded-md border border-border px-3 py-2 focus:border-primary-700 focus:outline-2 focus:outline-offset-2 focus:outline-primary-700 aria-invalid:border-danger">
                    @if ($field === 'password')<p id="password-help" class="mt-1 text-sm text-muted">Minimal 12 karakter, mengandung huruf dan angka. Maksimal 72 byte; simbol atau emoji dapat memakai lebih dari satu byte.</p>@endif
                    @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div class="border-t border-border pt-5">
                @include('auth.partials.registration-consent')
            </div>
            <button type="submit" x-bind:disabled="submitting" class="min-h-12 w-full rounded-lg bg-primary-700 px-4 py-3 font-semibold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 disabled:cursor-wait disabled:opacity-60">
                <span x-text="submitting ? 'Membuat akun…' : 'Buat akun'">Buat akun</span>
            </button>
        </form>
        <p class="mt-6 text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Masuk</a></p>
    </main>
</body>
</html>
