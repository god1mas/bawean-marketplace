@php use App\Enums\SellerOperationalStatus; @endphp
<x-layouts.app :title="'Moderasi '.$seller->display_name" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-6xl">
        <x-admin-navigation class="mb-6" />
        @if(session('status'))<x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
        @if($errors->any())<x-ui.alert variant="error" class="mb-6">{{ $errors->first() }}</x-ui.alert>@endif
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <main class="min-w-0">
                <p class="text-sm font-semibold text-primary-700">Detail moderasi penjual</p>
                <h1 class="mt-1 break-words text-2xl font-bold">{{ $seller->display_name }}</h1>
                <dl class="mt-5 grid gap-3 rounded-md border border-border p-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-muted">Pemilik akun</dt><dd class="break-words font-semibold">{{ $seller->user?->name }}</dd></div>
                    <div><dt class="text-sm text-muted">Status akun</dt><dd>{{ $seller->user?->status->value }}</dd></div>
                    <div><dt class="text-sm text-muted">Tipe penjual</dt><dd>{{ $seller->seller_type->value }}</dd></div>
                    <div><dt class="text-sm text-muted">Verifikasi</dt><dd>{{ $seller->verification_status->value }}</dd></div>
                    <div><dt class="text-sm text-muted">Operasional</dt><dd>{{ $seller->operational_status->label() }}</dd></div>
                    <div><dt class="text-sm text-muted">Lokasi</dt><dd class="break-words">{{ $seller->village }}, {{ $seller->district }}</dd></div>
                    <div><dt class="text-sm text-muted">Semua produk</dt><dd>{{ $seller->products_count }}</dd></div>
                    <div><dt class="text-sm text-muted">Produk aktif tanpa moderasi</dt><dd>{{ $seller->active_products_count }}</dd></div>
                </dl>
                <section class="mt-8"><h2 class="text-xl font-bold">Laporan terkait</h2>@forelse($seller->reports as $report)<p class="mt-2 text-sm"><a href="{{ route('admin.reports.show', $report) }}">{{ $report->report_number }}</a> · {{ $report->status->label() }}</p>@empty<p class="mt-2 text-muted">Belum ada laporan terkait.</p>@endforelse</section>
                <section class="mt-8"><h2 class="text-xl font-bold">Riwayat moderasi</h2>@forelse($seller->moderationActions->sortByDesc('id') as $entry)<article class="mt-3 border-t border-border pt-3"><p class="font-semibold">{{ str($entry->action)->replace('_', ' ') }}</p><p class="text-sm text-muted">{{ $entry->admin?->name }} · {{ $entry->created_at->translatedFormat('d M Y, H.i') }} WIB</p>@if($entry->reason_code)<p class="mt-1 break-words text-sm">Alasan: {{ $entry->reason_code->value }} · {{ $entry->reason_code->label() }}</p>@endif @if($entry->subject_message)<p class="mt-1 break-words text-sm">Pesan untuk subjek: {{ $entry->subject_message }}</p>@endif @if($entry->note)<p class="mt-1 break-words text-sm">Catatan internal: {{ $entry->note }}</p>@endif</article>@empty<p class="mt-2 text-muted">Belum ada tindakan.</p>@endforelse</section>
            </main>
            <aside class="min-w-0 rounded-md border border-border bg-surface p-4" aria-label="Tindakan moderasi penjual">
                <h2 class="text-lg font-bold">Tindakan</h2>
                <form method="POST" action="{{ $seller->operational_status === SellerOperationalStatus::Active ? route('admin.sellers.suspend', $seller) : route('admin.sellers.restore', $seller) }}" class="mt-5 space-y-3" onsubmit="return confirm(@js($seller->operational_status === SellerOperationalStatus::Active ? 'Tangguhkan kemampuan penjual ini?' : 'Pulihkan kemampuan penjual ini?'))">
                    @csrf @method('PATCH')
                    <x-ui.label for="reason_code" required>Alasan kebijakan</x-ui.label>
                    <x-ui.select id="reason_code" name="reason_code" required><option value="">Pilih alasan</option>@foreach($reasonCodes as $reason)<option value="{{ $reason->value }}">{{ $reason->label() }}</option>@endforeach</x-ui.select>
                    <x-ui.label for="subject_message" required>Pesan untuk penjual</x-ui.label>
                    <x-ui.textarea id="subject_message" name="subject_message" required maxlength="600" />
                    <x-ui.label for="note">Catatan internal</x-ui.label>
                    <x-ui.textarea id="note" name="note" maxlength="2000" />
                    <input type="hidden" name="confirmation" value="1">
                    <x-ui.button type="submit" :variant="$seller->operational_status === SellerOperationalStatus::Active ? 'danger' : 'secondary'">{{ $seller->operational_status === SellerOperationalStatus::Active ? 'Tangguhkan penjual' : 'Pulihkan penjual' }}</x-ui.button>
                </form>
                @if($seller->seller_type === App\Enums\SellerType::Merchant && $seller->verification_status === App\Enums\SellerVerificationStatus::Verified)
                    <form method="POST" action="{{ route('admin.sellers.revoke-verification', $seller) }}" class="mt-6 space-y-3 border-t border-border pt-5" onsubmit="return confirm('Cabut verifikasi merchant ini?')">
                        @csrf @method('PATCH')
                        <h3 class="font-semibold">Cabut verifikasi merchant</h3>
                        <x-ui.label for="revoke_reason_code" required>Alasan kebijakan</x-ui.label>
                        <x-ui.select id="revoke_reason_code" name="reason_code" required><option value="">Pilih alasan</option>@foreach($reasonCodes as $reason)<option value="{{ $reason->value }}">{{ $reason->label() }}</option>@endforeach</x-ui.select>
                        <x-ui.label for="revoke_subject_message" required>Pesan untuk merchant</x-ui.label>
                        <x-ui.textarea id="revoke_subject_message" name="subject_message" required maxlength="600" />
                        <x-ui.label for="revoke_note">Catatan internal</x-ui.label>
                        <x-ui.textarea id="revoke_note" name="note" maxlength="2000" />
                        <input type="hidden" name="confirmation" value="1">
                        <x-ui.button type="submit" variant="danger">Cabut verifikasi</x-ui.button>
                    </form>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
