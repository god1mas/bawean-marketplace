<x-layouts.app title="Masuk" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-lg">
        <h1 class="text-2xl font-bold leading-8 text-ink md:text-3xl md:leading-10">Masuk ke akun</h1>
        <p class="mt-2 text-muted">Gunakan nomor WhatsApp yang Anda daftarkan.</p>

        <x-ui.form-errors :bag="$errors" class="mt-6" />

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5"
            x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf
            <div>
                <x-ui.label for="phone" required>Nomor WhatsApp</x-ui.label>
                <x-ui.input id="phone" type="tel" autocomplete="username" inputmode="tel" required maxlength="64"
                    :value="is_string(old('phone')) ? old('phone') : ''"
                    :invalid="$errors->has('phone')"
                    :aria-describedby="$errors->has('phone') ? 'phone-help phone-error' : 'phone-help'" />
                <x-ui.hint id="phone-help">Format 08 atau +628. Spasi dan tanda hubung diperbolehkan.</x-ui.hint>
                <x-ui.validation-error id="phone-error" :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-ui.label for="password" required>Kata sandi</x-ui.label>
                <x-ui.input id="password" type="password" autocomplete="current-password" required
                    :invalid="$errors->has('password')"
                    :aria-describedby="$errors->has('password') ? 'password-error' : null" />
                <x-ui.validation-error id="password-error" :messages="$errors->get('password')" />
            </div>
            <x-ui.button type="submit" class="w-full" x-bind:disabled="submitting">
                <span x-text="submitting ? 'Memproses…' : 'Masuk'">Masuk</span>
            </x-ui.button>
        </form>

        <x-ui.action-link href="{{ route('password.request') }}" variant="ghost" class="mt-3 px-0">Lupa kata sandi?</x-ui.action-link>
        <p class="mt-4 text-muted">Belum punya akun? <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">Daftar akun</a></p>
    </div>
</x-layouts.app>
