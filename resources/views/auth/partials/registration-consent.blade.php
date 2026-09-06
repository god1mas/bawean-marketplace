<div id="consent-help" class="mb-3 text-sm text-muted">
    <p class="font-semibold">Placeholder pengembangan — belum final.</p>
    <p class="mt-1">Syarat & Ketentuan serta Kebijakan Privasi belum tersedia. Persetujuan ini hanya untuk pengujian pendaftaran, bukan persetujuan terhadap dokumen legal final.</p>
</div>
<label for="consent" class="flex min-h-11 cursor-pointer items-start gap-3 py-2">
    <x-ui.checkbox id="consent" required :checked="(bool) old('consent')"
        aria-describedby="consent-help{{ $errors->has('consent') ? ' consent-error' : '' }}"
        :invalid="$errors->has('consent')" class="mt-1" />
    <span>Saya menyetujui penggunaan formulir ini untuk pengujian pendaftaran dan memahami bahwa dokumen persetujuan masih belum final.</span>
</label>
<x-ui.validation-error id="consent-error" :messages="$errors->get('consent')" />
