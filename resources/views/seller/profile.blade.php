<x-layouts.app title="Profil penjual" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-2xl">
        @if ($profile && ! $profile->trashed())
            <x-ui.section-heading description="Profil ini menjadi identitas penjual untuk listing Anda.">
                Profil penjual aktif
            </x-ui.section-heading>

            <x-ui.surface class="mt-6 space-y-3 p-5">
                <div>
                    <p class="text-sm text-muted">Nama penjual</p>
                    <p class="font-semibold text-ink">{{ $profile->display_name }}</p>
                </div>
                <div>
                    <p class="text-sm text-muted">Lokasi</p>
                    <p class="text-ink">{{ $profile->village }}, {{ $profile->district }}</p>
                </div>
                <x-ui.badge variant="neutral">Penjual pribadi</x-ui.badge>
            </x-ui.surface>
        @elseif ($profile?->trashed())
            <x-ui.state type="forbidden" title="Profil penjual tidak tersedia"
                description="Profil penjual yang pernah dinonaktifkan tidak dapat dibuat ulang dari halaman ini." />
        @else
            <h1 class="text-2xl font-bold leading-8 text-ink md:text-3xl md:leading-10">Aktifkan profil penjual</h1>
            <p class="mt-2 text-muted">Lengkapi informasi publik yang membantu pembeli mengenali dan menghubungi Anda.</p>

            <x-ui.form-errors :bag="$errors" class="mt-6" />

            <form method="POST" action="{{ route('seller.profile.store') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <x-ui.label for="display_name" required>Nama penjual</x-ui.label>
                    <x-ui.input id="display_name" required maxlength="120" autocomplete="organization"
                        :value="is_string(old('display_name')) ? old('display_name') : auth()->user()->name"
                        :invalid="$errors->has('display_name')"
                        aria-describedby="display-name-help{{ $errors->has('display_name') ? ' display-name-error' : '' }}" />
                    <x-ui.hint id="display-name-help">Nama yang akan terlihat oleh pembeli.</x-ui.hint>
                    <x-ui.validation-error id="display-name-error" :messages="$errors->get('display_name')" />
                </div>

                <div>
                    <x-ui.label for="bio">Deskripsi singkat (opsional)</x-ui.label>
                    <x-ui.textarea id="bio" maxlength="2000" :value="is_string(old('bio')) ? old('bio') : ''"
                        :invalid="$errors->has('bio')" aria-describedby="bio-help{{ $errors->has('bio') ? ' bio-error' : '' }}" />
                    <x-ui.hint id="bio-help">Ceritakan jenis barang atau layanan yang Anda tawarkan.</x-ui.hint>
                    <x-ui.validation-error id="bio-error" :messages="$errors->get('bio')" />
                </div>

                <div>
                    <x-ui.label for="whatsapp_number" required>Nomor WhatsApp publik</x-ui.label>
                    <x-ui.input id="whatsapp_number" type="tel" required maxlength="20" autocomplete="tel"
                        :value="is_string(old('whatsapp_number')) ? old('whatsapp_number') : auth()->user()->phone"
                        :invalid="$errors->has('whatsapp_number')"
                        aria-describedby="whatsapp-help{{ $errors->has('whatsapp_number') ? ' whatsapp-error' : '' }}" />
                    <x-ui.hint id="whatsapp-help">Nomor ini akan dipakai untuk kontak pembeli dan disimpan dalam format internasional.</x-ui.hint>
                    <x-ui.validation-error id="whatsapp-error" :messages="$errors->get('whatsapp_number')" />
                </div>

                <fieldset class="space-y-4">
                    <legend class="font-semibold text-ink">Lokasi penjual</legend>
                    <div>
                        <x-ui.label for="district" required>Kecamatan</x-ui.label>
                        <x-ui.select id="district" required :invalid="$errors->has('district')"
                            aria-describedby="{{ $errors->has('district') ? 'district-error' : '' }}">
                            <option value="">Pilih kecamatan</option>
                            @foreach (['Sangkapura', 'Tambak'] as $district)
                                <option value="{{ $district }}" @selected(old('district', auth()->user()->district) === $district)>{{ $district }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.validation-error id="district-error" :messages="$errors->get('district')" />
                    </div>
                    <div>
                        <x-ui.label for="village" required>Desa</x-ui.label>
                        <x-ui.input id="village" required maxlength="100"
                            :value="is_string(old('village')) ? old('village') : auth()->user()->village"
                            :invalid="$errors->has('village')"
                            aria-describedby="{{ $errors->has('village') ? 'village-error' : '' }}" />
                        <x-ui.validation-error id="village-error" :messages="$errors->get('village')" />
                    </div>
                    <div>
                        <x-ui.label for="address_text">Petunjuk alamat (opsional)</x-ui.label>
                        <x-ui.input id="address_text" maxlength="255"
                            :value="is_string(old('address_text')) ? old('address_text') : ''"
                            :invalid="$errors->has('address_text')"
                            aria-describedby="address-help{{ $errors->has('address_text') ? ' address-error' : '' }}" />
                        <x-ui.hint id="address-help">Gunakan petunjuk umum. Hindari alamat rumah yang terlalu rinci.</x-ui.hint>
                        <x-ui.validation-error id="address-error" :messages="$errors->get('address_text')" />
                    </div>
                </fieldset>

                <div>
                    <label for="seller_policy" class="flex items-start gap-3 text-sm leading-6 text-ink">
                        <x-ui.checkbox id="seller_policy" value="1" :checked="old('seller_policy') === '1'"
                            :invalid="$errors->has('seller_policy')" aria-describedby="seller-policy-help{{ $errors->has('seller_policy') ? ' seller-policy-error' : '' }}" />
                        <span>Saya menyetujui kebijakan penjual Bawean Marketplace.</span>
                    </label>
                    <x-ui.hint id="seller-policy-help">Versi pengembangan/non-final. Teks legal final belum disetujui untuk rilis publik.</x-ui.hint>
                    <x-ui.validation-error id="seller-policy-error" :messages="$errors->get('seller_policy')" />
                </div>

                <x-ui.button type="submit" class="w-full">Aktifkan profil penjual</x-ui.button>
            </form>
        @endif
    </div>
</x-layouts.app>
