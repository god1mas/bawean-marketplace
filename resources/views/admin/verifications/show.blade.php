@php
    use App\Enums\VerificationRequestStatus;

    $statusVariant = match ($verificationRequest->status) {
        VerificationRequestStatus::Approved => 'success',
        VerificationRequestStatus::RevisionRequired => 'warning',
        VerificationRequestStatus::Rejected => 'danger',
        default => 'neutral',
    };
@endphp

<x-layouts.app title="Pengajuan {{ $verificationRequest->request_number }}" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-4xl">
        <x-ui.action-link href="{{ route('admin.verifications.index') }}" variant="ghost">Kembali ke antrean</x-ui.action-link>

        <div class="mt-5 flex flex-col gap-3 border-b border-border pb-6 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-primary-700">{{ $verificationRequest->request_number }}</p>
                <h1 class="mt-1 break-words text-2xl font-bold text-ink sm:text-3xl">{{ $verificationRequest->business_name }}</h1>
                <p class="mt-2 text-sm text-muted">
                    Dikirim <time datetime="{{ $verificationRequest->submitted_at->toIso8601String() }}">{{ $verificationRequest->submitted_at->translatedFormat('d M Y, H.i') }} WIB</time>
                </p>
            </div>
            <x-ui.badge :variant="$statusVariant">{{ $verificationRequest->status->label() }}</x-ui.badge>
        </div>

        <x-ui.form-errors :bag="$errors" class="mt-6" />

        <div class="mt-7 grid gap-8 md:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
            <div class="min-w-0 space-y-8">
                <section aria-labelledby="business-data-heading">
                    <h2 id="business-data-heading" class="text-lg font-semibold text-ink">Data usaha</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div><dt class="text-sm text-muted">Penanggung jawab</dt><dd class="mt-1 break-words font-medium text-ink">{{ $verificationRequest->owner_name }}</dd></div>
                        <div><dt class="text-sm text-muted">Pemilik akun</dt><dd class="mt-1 break-words font-medium text-ink">{{ $verificationRequest->sellerProfile?->user?->name ?? 'Tidak tersedia' }}</dd></div>
                        <div><dt class="text-sm text-muted">Kategori usaha</dt><dd class="mt-1 break-words font-medium text-ink">{{ $verificationRequest->business_category }}</dd></div>
                        <div><dt class="text-sm text-muted">NIB/nomor izin</dt><dd class="mt-1 break-words font-medium text-ink">{{ $verificationRequest->business_number ?: 'Tidak dicantumkan' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-sm text-muted">Deskripsi usaha</dt><dd class="mt-1 whitespace-pre-line break-words text-ink">{{ $verificationRequest->business_description }}</dd></div>
                        <div><dt class="text-sm text-muted">Lokasi</dt><dd class="mt-1 break-words font-medium text-ink">{{ $verificationRequest->village }}, {{ $verificationRequest->district }}</dd></div>
                        <div><dt class="text-sm text-muted">Nomor WhatsApp usaha</dt><dd class="mt-1 break-words font-medium text-ink">{{ $verificationRequest->whatsapp_number }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-sm text-muted">Alamat pemeriksaan</dt><dd class="mt-1 break-words text-ink">{{ $verificationRequest->address }}</dd></div>
                    </dl>
                </section>

                <section aria-labelledby="evidence-heading">
                    <h2 id="evidence-heading" class="text-lg font-semibold text-ink">Bukti usaha</h2>
                    <p class="mt-1 text-sm text-muted">File tetap privat dan hanya dibuka melalui akses terotorisasi.</p>
                    <ul class="mt-4 divide-y divide-border border-y border-border">
                        @foreach ($verificationRequest->evidences as $evidence)
                            <li class="flex min-w-0 flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="break-words font-medium text-ink">{{ $evidence->original_filename }}</p>
                                    <p class="mt-1 text-sm text-muted">{{ $evidence->category->label() }} <span aria-hidden="true">&middot;</span> {{ Number::fileSize($evidence->size) }}</p>
                                </div>
                                <x-ui.action-link href="{{ route('admin.verifications.evidence', $evidence) }}">Unduh bukti</x-ui.action-link>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <aside class="min-w-0 space-y-6" aria-labelledby="review-heading">
                <section class="rounded-md border border-border bg-surface p-4">
                    <h2 id="review-heading" class="font-semibold text-ink">Pemeriksaan</h2>
                    @if ($verificationRequest->reviewer)
                        <p class="mt-3 text-sm text-muted">Pemeriksa</p>
                        <p class="break-words font-medium text-ink">{{ $verificationRequest->reviewer->name }}</p>
                    @endif
                    @if ($verificationRequest->reviewing_at)
                        <p class="mt-3 text-sm text-muted">Mulai diperiksa</p>
                        <p class="text-sm font-medium text-ink">{{ $verificationRequest->reviewing_at->translatedFormat('d M Y, H.i') }} WIB</p>
                    @endif
                    @if ($verificationRequest->reviewed_at)
                        <p class="mt-3 text-sm text-muted">Keputusan</p>
                        <p class="text-sm font-medium text-ink">{{ $verificationRequest->reviewed_at->translatedFormat('d M Y, H.i') }} WIB</p>
                    @endif

                    @if ($verificationRequest->status === VerificationRequestStatus::Pending)
                        <form method="POST" action="{{ route('admin.verifications.start', $verificationRequest) }}" class="mt-4">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" class="w-full">Mulai pemeriksaan</x-ui.button>
                        </form>
                    @elseif ($verificationRequest->status === VerificationRequestStatus::Reviewing && $verificationRequest->reviewed_by === auth()->id())
                        <form method="POST" action="{{ route('admin.verifications.approve', $verificationRequest) }}" class="mt-4 space-y-4">
                            @csrf
                            @method('PATCH')
                            <div class="flex items-start gap-3">
                                <x-ui.checkbox id="confirmation" required :invalid="$errors->has('confirmation')" aria-describedby="approval-consequence confirmation-error" />
                                <x-ui.label for="confirmation" class="pt-0.5">Saya telah memeriksa data dan bukti usaha.</x-ui.label>
                            </div>
                            <p id="approval-consequence" class="text-sm text-muted">Persetujuan menjadikan penjual sebagai merchant terverifikasi dan membuka akses penerbitan UMKM.</p>
                            <div>
                                <x-ui.label for="note" required>Catatan persetujuan</x-ui.label>
                                <x-ui.textarea id="note" required maxlength="600" :value="old('note')"
                                    :invalid="$errors->has('note')"
                                    aria-describedby="approval-note-help{{ $errors->has('note') ? ' approval-note-error' : '' }}" />
                                <x-ui.hint id="approval-note-help">Catat dasar singkat persetujuan untuk audit internal.</x-ui.hint>
                                <x-ui.validation-error id="approval-note-error" :messages="$errors->get('note')" />
                            </div>
                            <x-ui.validation-error id="confirmation-error" :messages="$errors->get('confirmation')" />
                            <x-ui.button type="submit" class="w-full">Setujui sebagai Merchant</x-ui.button>
                        </form>
                    @elseif ($verificationRequest->status === VerificationRequestStatus::Reviewing)
                        <x-ui.alert variant="info" class="mt-4">Pengajuan sedang diperiksa oleh admin yang tercatat.</x-ui.alert>
                    @elseif ($verificationRequest->status === VerificationRequestStatus::Approved)
                        <x-ui.alert variant="success" class="mt-4">Pengajuan sudah disetujui dan tidak dapat diproses ulang.</x-ui.alert>
                    @endif
                </section>
            </aside>
        </div>
    </div>
</x-layouts.app>
