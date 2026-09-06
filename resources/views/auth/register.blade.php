<x-layouts.app title="Daftar akun" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-lg">
        <h1 class="text-2xl font-bold leading-8 text-ink md:text-3xl md:leading-10">Daftar akun</h1>
        <p class="mt-2 text-muted">Gunakan nomor ponsel yang dapat menerima pesan WhatsApp.</p>

        <x-ui.form-errors :bag="$errors" class="mt-6" />

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-5"
            x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf
            @foreach ([
                'name' => ['Nama lengkap', 'text', 'name', 100],
                'phone' => ['Nomor WhatsApp', 'tel', 'tel', 64],
                'email' => ['Email (opsional)', 'email', 'email', 150],
            ] as $field => [$label, $type, $autocomplete, $maxlength])
                @php
                    $help = match ($field) {
                        'phone' => 'Format 08 atau +628. Spasi dan tanda hubung diperbolehkan.',
                        'email' => 'Boleh dikosongkan. Nomor WhatsApp tetap menjadi identitas utama akun.',
                        default => 'Nama yang akan digunakan pada akun Anda.',
                    };
                @endphp
                <div>
                    <x-ui.label :for="$field" :required="$field !== 'email'">{{ $label }}</x-ui.label>
                    <x-ui.input :id="$field" :type="$type" :autocomplete="$autocomplete" :maxlength="$maxlength"
                        :required="$field !== 'email'"
                        :value="is_string(old($field)) ? old($field) : ''"
                        :invalid="$errors->has($field)"
                        :aria-describedby="$field.'-help'.($errors->has($field) ? ' '.$field.'-error' : '')" />
                    <x-ui.hint :id="$field.'-help'">{{ $help }}</x-ui.hint>
                    <x-ui.validation-error :id="$field.'-error'" :messages="$errors->get($field)" />
                </div>
            @endforeach

            <fieldset class="space-y-4">
                <legend class="font-semibold">Lokasi akun</legend>
                <p id="location-help" class="mt-2 text-sm text-muted">Lokasi umum Anda, bukan alamat lengkap atau lokasi publik penjual.</p>
                <div>
                    <x-ui.label for="district" required>Kecamatan</x-ui.label>
                    <x-ui.select id="district" required
                        aria-describedby="location-help{{ $errors->has('district') ? ' district-error' : '' }}"
                        :invalid="$errors->has('district')">
                        <option value="">Pilih kecamatan</option>
                        @foreach (['Sangkapura', 'Tambak'] as $district)
                            <option value="{{ $district }}" @selected(old('district') === $district)>{{ $district }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.validation-error id="district-error" :messages="$errors->get('district')" />
                </div>
                <div>
                    <x-ui.label for="village" required>Desa</x-ui.label>
                    <x-ui.input id="village" required maxlength="100"
                        :value="is_string(old('village')) ? old('village') : ''"
                        :invalid="$errors->has('village')"
                        :aria-describedby="'location-help'.($errors->has('village') ? ' village-error' : '')" />
                    <x-ui.validation-error id="village-error" :messages="$errors->get('village')" />
                </div>
            </fieldset>

            @foreach (['password' => 'Kata sandi', 'password_confirmation' => 'Konfirmasi kata sandi'] as $field => $label)
                <div>
                    <x-ui.label :for="$field" required>{{ $label }}</x-ui.label>
                    <x-ui.input :id="$field" type="password" autocomplete="new-password" required minlength="12" maxlength="72"
                        :invalid="$errors->has($field)"
                        :aria-describedby="'password-help'.($errors->has($field) ? ' '.$field.'-error' : '')" />
                    @if ($field === 'password')
                        <x-ui.hint id="password-help">Minimal 12 karakter, mengandung huruf dan angka. Maksimal 72 byte; simbol atau emoji dapat memakai lebih dari satu byte.</x-ui.hint>
                    @endif
                    <x-ui.validation-error :id="$field.'-error'" :messages="$errors->get($field)" />
                </div>
            @endforeach

            <div>
                <x-ui.divider class="mb-5" />
                @include('auth.partials.registration-consent')
            </div>
            <x-ui.button type="submit" class="w-full" x-bind:disabled="submitting">
                <span x-text="submitting ? 'Membuat akun…' : 'Buat akun'">Buat akun</span>
            </x-ui.button>
        </form>
        <p class="mt-6 text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">Masuk</a></p>
    </div>
</x-layouts.app>
