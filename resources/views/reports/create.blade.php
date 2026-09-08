<x-layouts.app title="Laporkan produk" robots="noindex,nofollow">
    <div class="mx-auto max-w-2xl">
        <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-muted">
            <a href="{{ route('marketplace.product', $product->slug) }}" class="font-semibold text-primary-700 hover:underline">{{ $product->title }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Laporkan</span>
        </nav>

        <h1 class="text-2xl font-bold text-ink">Laporkan produk</h1>
        <p class="mt-2 text-muted">Sampaikan masalah yang Anda temukan. Laporan tidak otomatis menyatakan produk melanggar atau langsung menghapusnya.</p>

        @guest
            <x-ui.alert class="mt-6" variant="info" title="Pelaporan tanpa akun">
                Tanpa login, Anda dapat melaporkan dugaan barang ilegal atau berbahaya. Alasan lain memerlukan akun aktif.
            </x-ui.alert>
        @endguest

        <x-ui.form-errors :bag="$errors" class="mt-6" />

        <form method="POST" action="{{ route('reports.store', $product) }}" enctype="multipart/form-data" class="mt-6 space-y-5">
            @csrf
            <div>
                <x-ui.label for="reason" required>Alasan laporan</x-ui.label>
                <x-ui.select id="reason" required :invalid="$errors->has('reason')"
                    :aria-describedby="$errors->has('reason') ? 'reason-error' : null">
                    <option value="">Pilih alasan</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.validation-error id="reason-error" :messages="$errors->get('reason')" />
            </div>

            <div>
                <x-ui.label for="evidence_files">Bukti pendukung (opsional)</x-ui.label>
                <x-ui.input id="evidence_files" name="evidence_files[]" type="file" multiple accept="image/jpeg,image/png,application/pdf"
                    :invalid="$errors->has('evidence_files') || $errors->has('evidence_files.*')"
                    aria-describedby="evidence-help evidence-error" />
                <x-ui.hint id="evidence-help">Maksimal 3 file JPEG, PNG, atau PDF; masing-masing maksimal 5 MB. Bukti disimpan privat.</x-ui.hint>
                <x-ui.validation-error id="evidence-error" :messages="array_merge($errors->get('evidence_files'), $errors->get('evidence_files.*'))" />
            </div>

            <div>
                <x-ui.label for="description" required>Penjelasan</x-ui.label>
                <x-ui.textarea id="description" required maxlength="2000" :invalid="$errors->has('description')"
                    :aria-describedby="'description-help'.($errors->has('description') ? ' description-error' : '')"
                    :value="is_string(old('description')) ? old('description') : ''" />
                <x-ui.hint id="description-help">Jelaskan informasi yang terlihat pada listing, minimal 20 karakter. Jangan menyertakan kata sandi atau data pribadi.</x-ui.hint>
                <x-ui.validation-error id="description-error" :messages="$errors->get('description')" />
            </div>

            @guest
                <div>
                    <x-ui.label for="reporter_contact">Kontak tindak lanjut (opsional)</x-ui.label>
                    <x-ui.input id="reporter_contact" maxlength="150" :value="is_string(old('reporter_contact')) ? old('reporter_contact') : ''"
                        :invalid="$errors->has('reporter_contact')" :aria-describedby="$errors->has('reporter_contact') ? 'reporter-contact-error' : null" />
                    <x-ui.validation-error id="reporter-contact-error" :messages="$errors->get('reporter_contact')" />
                </div>

                <div>
                    <x-ui.label for="challenge_answer" required>Verifikasi: berapa {{ $challenge }}?</x-ui.label>
                    <x-ui.input id="challenge_answer" type="number" required inputmode="numeric" autocomplete="off"
                        :invalid="$errors->has('challenge_answer')" :aria-describedby="'challenge-help'.($errors->has('challenge_answer') ? ' challenge-error' : '')" />
                    <x-ui.hint id="challenge-help">Jawaban hanya digunakan untuk mencegah pengiriman otomatis.</x-ui.hint>
                    <x-ui.validation-error id="challenge-error" :messages="$errors->get('challenge_answer')" />
                </div>
            @endguest

            <div>
                <label for="report_accuracy" class="flex items-start gap-3 text-sm text-ink">
                    <x-ui.checkbox id="report_accuracy" required :checked="old('report_accuracy') !== null"
                        :invalid="$errors->has('report_accuracy')" :aria-describedby="$errors->has('report_accuracy') ? 'report-accuracy-error' : null" />
                    <span>Saya membuat laporan ini berdasarkan informasi yang saya ketahui.</span>
                </label>
                <x-ui.validation-error id="report-accuracy-error" :messages="$errors->get('report_accuracy')" />
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-ui.action-link href="{{ route('marketplace.product', $product->slug) }}" variant="ghost">Batal</x-ui.action-link>
                <x-ui.button type="submit" variant="danger">Kirim laporan</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.app>
