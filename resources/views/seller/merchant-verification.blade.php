@php
    use App\Enums\VerificationRequestStatus;

    $statusVariant = match ($verificationRequest?->status) {
        VerificationRequestStatus::Approved => 'success',
        VerificationRequestStatus::RevisionRequired => 'warning',
        VerificationRequestStatus::Rejected => 'danger',
        default => 'neutral',
    };
@endphp

<x-layouts.app title="Pengajuan merchant" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-3xl">
        <x-ui.section-heading description="Ajukan data usaha dan bukti pendukung untuk pemeriksaan manual.">
            Upgrade merchant
        </x-ui.section-heading>

        <x-ui.alert variant="info" class="mt-6" title="Pemeriksaan dilakukan manual">
            Bukti mendukung informasi pengajuan dan tidak menjamin persetujuan. NIB tidak wajib dan kami tidak meminta KTP.
        </x-ui.alert>

        @if ($verificationRequest)
            <section class="mt-6 border-y border-border py-5" aria-labelledby="verification-status-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="verification-status-title" class="font-semibold text-ink">Status pengajuan {{ $verificationRequest->request_number }}</h2>
                        <p class="mt-1 text-sm text-muted">Dikirim {{ $verificationRequest->submitted_at->translatedFormat('d M Y, H.i') }} WIB</p>
                    </div>
                    <x-ui.badge :variant="$statusVariant">{{ $verificationRequest->status->label() }}</x-ui.badge>
                </div>

                @if ($verificationRequest->admin_note && in_array($verificationRequest->status, [VerificationRequestStatus::RevisionRequired, VerificationRequestStatus::Rejected], true))
                    <p class="mt-4 rounded-sm border border-border bg-surface p-3 text-sm text-ink">
                        <span class="font-semibold">Catatan pemeriksaan:</span> {{ $verificationRequest->admin_note }}
                    </p>
                @endif

                @if ($verificationRequest->evidences->isNotEmpty())
                    <h3 class="mt-5 text-sm font-semibold text-ink">Bukti yang tersimpan</h3>
                    <ul class="mt-2 divide-y divide-border border-y border-border">
                        @foreach ($verificationRequest->evidences as $evidence)
                            <li class="flex min-w-0 flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-medium text-ink">{{ $evidence->original_filename }}</p>
                                    <p class="text-xs text-muted">{{ $evidence->category->label() }} · {{ Number::fileSize($evidence->size) }}</p>
                                </div>
                                <x-ui.action-link href="{{ route('seller.merchant-verification.evidence', $evidence) }}">Unduh bukti</x-ui.action-link>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        @if ($maySubmit)
            <x-ui.form-errors :bag="$errors" class="mt-6" />

            <form method="POST" action="{{ route('seller.merchant-verification.store') }}" enctype="multipart/form-data" class="mt-7 space-y-6">
                @csrf

                <fieldset class="grid gap-5 md:grid-cols-2">
                    <legend class="col-span-full text-lg font-semibold text-ink">Data usaha</legend>

                    <div>
                        <x-ui.label for="business_name" required>Nama usaha</x-ui.label>
                        <x-ui.input id="business_name" required maxlength="150" autocomplete="organization"
                            :value="old('business_name', $seller->display_name)" :invalid="$errors->has('business_name')"
                            aria-describedby="{{ $errors->has('business_name') ? 'business-name-error' : '' }}" />
                        <x-ui.validation-error id="business-name-error" :messages="$errors->get('business_name')" />
                    </div>

                    <div>
                        <x-ui.label for="owner_name" required>Nama penanggung jawab</x-ui.label>
                        <x-ui.input id="owner_name" required maxlength="120" autocomplete="name"
                            :value="old('owner_name', auth()->user()->name)" :invalid="$errors->has('owner_name')"
                            aria-describedby="{{ $errors->has('owner_name') ? 'owner-name-error' : '' }}" />
                        <x-ui.validation-error id="owner-name-error" :messages="$errors->get('owner_name')" />
                    </div>

                    <div>
                        <x-ui.label for="business_category" required>Kategori usaha</x-ui.label>
                        <x-ui.input id="business_category" required maxlength="100" :value="old('business_category')"
                            :invalid="$errors->has('business_category')"
                            aria-describedby="business-category-help{{ $errors->has('business_category') ? ' business-category-error' : '' }}" />
                        <x-ui.hint id="business-category-help">Contoh: kuliner, kerajinan, jasa, atau hasil laut.</x-ui.hint>
                        <x-ui.validation-error id="business-category-error" :messages="$errors->get('business_category')" />
                    </div>

                    <div>
                        <x-ui.label for="business_number">NIB / nomor izin usaha (opsional)</x-ui.label>
                        <x-ui.input id="business_number" maxlength="100" :value="old('business_number')"
                            :invalid="$errors->has('business_number')"
                            aria-describedby="business-number-help{{ $errors->has('business_number') ? ' business-number-error' : '' }}" />
                        <x-ui.hint id="business-number-help">Kosongkan jika usaha belum memiliki NIB atau nomor izin.</x-ui.hint>
                        <x-ui.validation-error id="business-number-error" :messages="$errors->get('business_number')" />
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.label for="business_description" required>Deskripsi usaha</x-ui.label>
                        <x-ui.textarea id="business_description" required maxlength="5000" :value="old('business_description')"
                            :invalid="$errors->has('business_description')"
                            aria-describedby="business-description-help{{ $errors->has('business_description') ? ' business-description-error' : '' }}" />
                        <x-ui.hint id="business-description-help">Jelaskan produk, layanan, dan kegiatan usaha yang dijalankan.</x-ui.hint>
                        <x-ui.validation-error id="business-description-error" :messages="$errors->get('business_description')" />
                    </div>
                </fieldset>

                <fieldset class="grid gap-5 md:grid-cols-2">
                    <legend class="col-span-full text-lg font-semibold text-ink">Lokasi dan kontak usaha</legend>

                    <div>
                        <x-ui.label for="district" required>Kecamatan</x-ui.label>
                        <x-ui.select id="district" required :invalid="$errors->has('district')"
                            aria-describedby="{{ $errors->has('district') ? 'merchant-district-error' : '' }}">
                            <option value="">Pilih kecamatan</option>
                            @foreach (['Sangkapura', 'Tambak'] as $district)
                                <option value="{{ $district }}" @selected(old('district', $seller->district) === $district)>{{ $district }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.validation-error id="merchant-district-error" :messages="$errors->get('district')" />
                    </div>

                    <div>
                        <x-ui.label for="village" required>Desa</x-ui.label>
                        <x-ui.input id="village" required maxlength="100" :value="old('village', $seller->village)"
                            :invalid="$errors->has('village')"
                            aria-describedby="{{ $errors->has('village') ? 'merchant-village-error' : '' }}" />
                        <x-ui.validation-error id="merchant-village-error" :messages="$errors->get('village')" />
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.label for="address" required>Alamat usaha</x-ui.label>
                        <x-ui.input id="address" required maxlength="255" :value="old('address', $seller->address_text)"
                            :invalid="$errors->has('address')"
                            aria-describedby="address-help{{ $errors->has('address') ? ' merchant-address-error' : '' }}" />
                        <x-ui.hint id="address-help">Alamat ini dipakai untuk pemeriksaan dan tidak ditampilkan sebagai alamat publik.</x-ui.hint>
                        <x-ui.validation-error id="merchant-address-error" :messages="$errors->get('address')" />
                    </div>

                    <div class="md:col-span-2">
                        <x-ui.label for="whatsapp_number" required>Nomor WhatsApp usaha</x-ui.label>
                        <x-ui.input id="whatsapp_number" type="tel" required maxlength="20" autocomplete="tel"
                            :value="old('whatsapp_number', $seller->whatsapp_number)" :invalid="$errors->has('whatsapp_number')"
                            aria-describedby="merchant-whatsapp-help{{ $errors->has('whatsapp_number') ? ' merchant-whatsapp-error' : '' }}" />
                        <x-ui.hint id="merchant-whatsapp-help">Nomor digunakan admin bila perlu mengklarifikasi pengajuan.</x-ui.hint>
                        <x-ui.validation-error id="merchant-whatsapp-error" :messages="$errors->get('whatsapp_number')" />
                    </div>
                </fieldset>

                <fieldset class="space-y-5">
                    <legend class="text-lg font-semibold text-ink">Bukti usaha</legend>

                    <div>
                        <x-ui.label for="evidence_category" required>Kategori bukti</x-ui.label>
                        <x-ui.select id="evidence_category" required :invalid="$errors->has('evidence_category')"
                            aria-describedby="evidence-category-help{{ $errors->has('evidence_category') ? ' evidence-category-error' : '' }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($evidenceTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('evidence_category') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.hint id="evidence-category-help">Kategori menjelaskan jenis bukti, bukan menyatakan bukti sudah sah atau terverifikasi.</x-ui.hint>
                        <x-ui.validation-error id="evidence-category-error" :messages="$errors->get('evidence_category')" />
                    </div>

                    <div>
                        <x-ui.label for="evidence_files" required>File bukti</x-ui.label>
                        <x-ui.input id="evidence_files" name="evidence_files[]" type="file" required multiple
                            accept="image/jpeg,image/png,application/pdf" :invalid="$errors->has('evidence_files') || $errors->has('evidence_files.*')"
                            aria-describedby="evidence-files-help{{ $errors->has('evidence_files') || $errors->has('evidence_files.*') ? ' evidence-files-error' : '' }}" />
                        <x-ui.hint id="evidence-files-help">Unggah 1–6 file JPEG, PNG, atau PDF. Maksimal 5 MB per file. File disimpan privat.</x-ui.hint>
                        <x-ui.validation-error id="evidence-files-error" :messages="array_merge($errors->get('evidence_files'), $errors->get('evidence_files.*'))" />
                    </div>
                </fieldset>

                <x-ui.button type="submit" class="w-full sm:w-auto">Kirim pengajuan merchant</x-ui.button>
            </form>
        @elseif ($verificationRequest?->status === VerificationRequestStatus::RevisionRequired)
            <x-ui.alert variant="warning" class="mt-6" title="Perbaikan akan tersedia pada tahap review">
                Pengajuan ini tetap tersimpan beserta riwayat pemeriksaannya. Fitur kirim ulang akan menggunakan pengajuan yang sama.
            </x-ui.alert>
        @endif
    </div>
</x-layouts.app>
