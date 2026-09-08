<x-layouts.app title="Antrean verifikasi merchant" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-5xl">
        <x-admin-navigation class="mb-6" />
        <x-ui.section-heading description="Periksa pengajuan merchant berdasarkan status dan waktu pengiriman.">
            Antrean verifikasi merchant
        </x-ui.section-heading>

        <form method="GET" action="{{ route('admin.verifications.index') }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="w-full sm:max-w-xs">
                <x-ui.label for="status">Status pengajuan</x-ui.label>
                <x-ui.select id="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">Terapkan filter</x-ui.button>
                @if ($selectedStatus)
                    <x-ui.action-link href="{{ route('admin.verifications.index') }}" variant="ghost">Reset</x-ui.action-link>
                @endif
            </div>
        </form>

        @if ($requests->isEmpty())
            <x-ui.state class="mt-8" title="Belum ada pengajuan" description="Tidak ada pengajuan merchant untuk filter ini." />
        @else
            <div class="mt-7 border-y border-border" aria-label="Daftar pengajuan merchant">
                <div class="hidden grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] gap-4 border-b border-border bg-surface px-4 py-3 text-xs font-semibold uppercase text-muted md:grid">
                    <span>Usaha dan pemohon</span>
                    <span>Status</span>
                    <span>Dikirim</span>
                    <span class="sr-only">Tindakan</span>
                </div>

                @foreach ($requests as $verificationRequest)
                    @php
                        $statusVariant = match ($verificationRequest->status) {
                            App\Enums\VerificationRequestStatus::Approved => 'success',
                            App\Enums\VerificationRequestStatus::RevisionRequired => 'warning',
                            App\Enums\VerificationRequestStatus::Rejected => 'danger',
                            default => 'neutral',
                        };
                    @endphp
                    <article class="grid min-w-0 gap-3 border-b border-border px-4 py-4 last:border-b-0 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center md:gap-4">
                        <div class="min-w-0">
                            <h2 class="break-words font-semibold text-ink">{{ $verificationRequest->business_name }}</h2>
                            <p class="mt-1 break-words text-sm text-muted">
                                {{ $verificationRequest->sellerProfile?->user?->name ?? 'Pemohon tidak tersedia' }}
                                <span aria-hidden="true">&middot;</span>
                                {{ $verificationRequest->request_number }}
                            </p>
                        </div>
                        <div>
                            <span class="mb-1 block text-xs text-muted md:hidden">Status</span>
                            <x-ui.badge :variant="$statusVariant">{{ $verificationRequest->status->label() }}</x-ui.badge>
                            @if ($verificationRequest->reviewer)
                                <p class="mt-1 text-xs text-muted">Pemeriksa: {{ $verificationRequest->reviewer->name }}</p>
                            @endif
                        </div>
                        <div class="text-sm text-muted">
                            <span class="mb-1 block text-xs md:hidden">Dikirim</span>
                            <time datetime="{{ $verificationRequest->submitted_at->toIso8601String() }}">
                                {{ $verificationRequest->submitted_at->translatedFormat('d M Y, H.i') }} WIB
                            </time>
                        </div>
                        <x-ui.action-link href="{{ route('admin.verifications.show', $verificationRequest) }}">Buka</x-ui.action-link>
                    </article>
                @endforeach
            </div>

            <x-pagination :paginator="$requests" class="mt-6" />
        @endif
    </div>
</x-layouts.app>
