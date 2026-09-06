<x-layouts.app :title="$reset ? 'Reset kata sandi' : 'Lupa kata sandi'" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-lg">
        <h1 class="text-2xl font-bold leading-8 text-ink md:text-3xl md:leading-10">{{ $reset ? 'Reset kata sandi' : 'Lupa kata sandi' }}</h1>
        <p class="mt-2 text-muted">{{ $reset ? 'Masukkan token pemulihan dan kata sandi baru.' : 'Masukkan nomor WhatsApp yang terdaftar.' }}</p>

        @if (! $reset && app(\App\Services\Identity\PasswordRecoveryNotifier::class) instanceof \App\Services\Identity\DisabledPasswordRecoveryNotifier)
            <p class="mt-4 text-sm text-muted">Pengiriman instruksi pemulihan belum tersedia.</p>
        @endif

        <x-ui.form-errors :bag="$errors" class="mt-6" />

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
                @php
                    $help = match ($field) {
                        'phone' => 'Format 08 atau +628. Spasi dan tanda hubung diperbolehkan.',
                        'recovery_token' => 'Tempel token dari instruksi pemulihan. Jangan bagikan token ini.',
                        'password' => 'Minimal 12 karakter dengan huruf dan angka, maksimal 72 byte.',
                        default => 'Ketik ulang kata sandi baru.',
                    };
                @endphp
                <div>
                    <x-ui.label :for="$field" required>{{ $label }}</x-ui.label>
                    <x-ui.input :id="$field" :type="$type" :autocomplete="$autocomplete" required
                        :value="$field === 'phone' && is_string(old('phone')) ? old('phone') : null"
                        :maxlength="$field === 'phone' ? 64 : ($field === 'recovery_token' ? 64 : 72)"
                        :minlength="$field === 'recovery_token' ? 64 : ($type === 'password' ? 12 : null)"
                        :spellcheck="$field === 'recovery_token' ? 'false' : null"
                        :autocapitalize="$field === 'recovery_token' ? 'none' : null"
                        :invalid="$errors->has($field)"
                        :aria-describedby="$field.'-help'.($errors->has($field) ? ' '.$field.'-error' : '')" />
                    <x-ui.hint :id="$field.'-help'">{{ $help }}</x-ui.hint>
                    <x-ui.validation-error :id="$field.'-error'" :messages="$errors->get($field)" />
                </div>
            @endforeach
            <x-ui.button type="submit" class="w-full" x-bind:disabled="submitting">
                {{ $reset ? 'Simpan kata sandi baru' : 'Minta instruksi pemulihan' }}
            </x-ui.button>
        </form>

        @if (! $reset)
            <x-ui.action-link href="{{ route('password.reset') }}" variant="ghost" class="mt-3 px-0">Sudah memiliki token pemulihan?</x-ui.action-link>
        @endif
        <p><a href="{{ route('login') }}" class="mt-2 inline-flex min-h-11 items-center text-primary-700 underline">Kembali ke halaman masuk</a></p>
    </div>
</x-layouts.app>
