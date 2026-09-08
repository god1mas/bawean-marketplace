@php use App\Enums\ReportStatus; @endphp
<x-layouts.app title="Laporan {{ $report->report_number }}" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-4xl">
        <x-ui.action-link href="{{ route('admin.reports.index') }}" variant="ghost">Kembali ke antrean</x-ui.action-link>
        <header class="mt-5 flex flex-col gap-3 border-b border-border pb-6 sm:flex-row sm:justify-between">
            <div><p class="break-all text-sm font-semibold text-primary-700">{{ $report->report_number }}</p><h1 class="mt-1 text-2xl font-bold text-ink">Detail laporan</h1><p class="mt-2 text-sm text-muted">Dikirim {{ $report->created_at->translatedFormat('d M Y, H.i') }} WIB</p></div>
            <x-ui.badge>{{ $report->status->label() }}</x-ui.badge>
        </header>
        <x-ui.form-errors :bag="$errors" class="mt-6" />
        <div class="mt-7 grid gap-8 md:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
            <div class="min-w-0 space-y-8">
                <section><h2 class="text-lg font-semibold text-ink">Data laporan</h2><dl class="mt-4 space-y-4"><div><dt class="text-sm text-muted">Alasan dan prioritas</dt><dd class="break-words text-ink">{{ $report->reason->label() }} · {{ $report->priority->label() }}</dd></div><div><dt class="text-sm text-muted">Penjelasan</dt><dd class="mt-1 whitespace-pre-line break-words text-ink">{{ $report->description }}</dd></div></dl></section>
                <section><h2 class="text-lg font-semibold text-ink">Target</h2><p class="mt-3 break-words text-ink">{{ $report->product?->title ?? $report->sellerProfile?->display_name ?? 'Target tidak tersedia' }}</p></section>
                <section><h2 class="text-lg font-semibold text-ink">Data pelapor</h2><p class="mt-3 break-words text-ink">{{ $report->reporter?->name ?? 'Pelapor tanpa akun' }}</p>@if ($report->reporter_contact)<p class="mt-1 break-words text-sm text-muted">Kontak: {{ $report->reporter_contact }}</p>@endif</section>
                <section><h2 class="text-lg font-semibold text-ink">Bukti privat</h2>@if ($report->evidences->isEmpty())<p class="mt-2 text-muted">Tidak ada bukti terlampir.</p>@else<ul class="mt-3 divide-y divide-border border-y border-border">@foreach ($report->evidences as $evidence)<li class="flex min-w-0 flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"><span class="break-words">{{ $evidence->original_filename }} · {{ Number::fileSize($evidence->size) }}</span><x-ui.action-link href="{{ route('admin.reports.evidence', $evidence) }}">Unduh</x-ui.action-link></li>@endforeach</ul>@endif</section>
                <section><h2 class="text-lg font-semibold text-ink">Riwayat status</h2><ol class="mt-3 space-y-2">@foreach ($report->histories as $history)<li class="text-sm text-ink">{{ $history->from_status?->label() ?? 'Laporan dibuat' }} → {{ $history->to_status->label() }} <span class="text-muted">· {{ $history->created_at->translatedFormat('d M Y, H.i') }} WIB</span></li>@endforeach</ol></section>
            </div>
            <aside><section class="rounded-md border border-border bg-surface p-4"><h2 class="font-semibold text-ink">Pemeriksaan</h2>@if ($report->assignedAdmin)<p class="mt-2 text-sm text-muted">Pemeriksa</p><p class="break-words text-ink">{{ $report->assignedAdmin->name }}</p>@endif
                @if ($report->status === ReportStatus::Pending)<form method="POST" action="{{ route('admin.reports.claim', $report) }}" class="mt-4">@csrf @method('PATCH')<x-ui.button type="submit" class="w-full">Mulai pemeriksaan</x-ui.button></form>
                @elseif ($report->status === ReportStatus::Reviewing && $report->assigned_admin_id === auth()->id())
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="mt-5 space-y-3">@csrf @method('PATCH')<x-ui.label for="resolution" required>Hasil untuk pelapor</x-ui.label><x-ui.textarea id="resolution" required maxlength="1000" :value="old('resolution')" /><x-ui.label for="admin_note">Catatan internal</x-ui.label><x-ui.textarea id="admin_note" maxlength="2000" :value="old('admin_note')" /><label class="flex items-start gap-3"><x-ui.checkbox id="confirmation" required /><span class="text-sm">Saya mengonfirmasi keputusan ini.</span></label><x-ui.button type="submit" class="w-full">Selesaikan laporan</x-ui.button></form>
                    <form method="POST" action="{{ route('admin.reports.reject', $report) }}" class="mt-6 space-y-3 border-t border-border pt-5">@csrf @method('PATCH')<x-ui.label for="rejection_resolution" required>Alasan penolakan untuk pelapor</x-ui.label><x-ui.textarea id="rejection_resolution" name="resolution" required maxlength="1000" /><x-ui.label for="rejection_admin_note">Catatan internal</x-ui.label><x-ui.textarea id="rejection_admin_note" name="admin_note" maxlength="2000" /><label class="flex items-start gap-3"><x-ui.checkbox id="rejection_confirmation" name="confirmation" required /><span class="text-sm">Saya mengonfirmasi penolakan ini.</span></label><x-ui.button type="submit" variant="danger" class="w-full">Tolak laporan</x-ui.button></form>
                @elseif ($report->status === ReportStatus::Reviewing)<x-ui.alert class="mt-4">Laporan sedang diperiksa admin lain.</x-ui.alert>
                @else<p class="mt-3 break-words text-sm text-ink"><span class="font-semibold">Hasil:</span> {{ $report->resolution }}</p>@if ($report->admin_note)<p class="mt-3 break-words text-sm text-muted"><span class="font-semibold">Catatan internal:</span> {{ $report->admin_note }}</p>@endif
                @endif
            </section></aside>
        </div>
    </div>
</x-layouts.app>
