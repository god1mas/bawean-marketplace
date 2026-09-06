<div id="consent-help" class="mb-3 text-sm text-muted">
    <p class="font-semibold">Placeholder pengembangan — belum final.</p>
    <p class="mt-1">Syarat & Ketentuan serta Kebijakan Privasi belum tersedia. Persetujuan ini hanya untuk pengujian pendaftaran, bukan persetujuan terhadap dokumen legal final.</p>
</div>
<label for="consent" class="flex min-h-11 cursor-pointer items-start gap-3 py-2">
    <input id="consent" name="consent" type="checkbox" value="1" required
        @checked(old('consent'))
        aria-describedby="consent-help{{ $errors->has('consent') ? ' consent-error' : '' }}"
        aria-invalid="{{ $errors->has('consent') ? 'true' : 'false' }}"
        class="mt-1 size-5 shrink-0 accent-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
    <span>Saya menyetujui penggunaan formulir ini untuk pengujian pendaftaran dan memahami bahwa dokumen persetujuan masih belum final.</span>
</label>
@error('consent')
    <p id="consent-error" class="mt-1 text-sm text-danger">{{ $message }}</p>
@enderror
