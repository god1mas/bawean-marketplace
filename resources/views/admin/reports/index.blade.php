<x-layouts.app title="Antrean laporan" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-5xl">
        <x-admin-navigation class="mb-6" />
        <x-ui.section-heading description="Prioritaskan laporan berdasarkan urgensi, status, dan usia laporan.">Antrean laporan</x-ui.section-heading>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="mt-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto] lg:items-end">
            <div><x-ui.label for="status">Status</x-ui.label><x-ui.select id="status"><option value="">Semua status</option>@foreach (App\Enums\ReportStatus::cases() as $item)<option value="{{ $item->value }}" @selected(($filters['status'] ?? null) === $item->value)>{{ $item->label() }}</option>@endforeach</x-ui.select></div>
            <div><x-ui.label for="priority">Prioritas</x-ui.label><x-ui.select id="priority"><option value="">Semua prioritas</option>@foreach (App\Enums\ReportPriority::cases() as $item)<option value="{{ $item->value }}" @selected(($filters['priority'] ?? null) === $item->value)>{{ $item->label() }}</option>@endforeach</x-ui.select></div>
            <div><x-ui.label for="reason">Alasan</x-ui.label><x-ui.select id="reason"><option value="">Semua alasan</option>@foreach (App\Enums\ReportReason::cases() as $item)<option value="{{ $item->value }}" @selected(($filters['reason'] ?? null) === $item->value)>{{ $item->label() }}</option>@endforeach</x-ui.select></div>
            <div class="flex gap-2 sm:col-span-3 lg:col-span-1"><x-ui.button type="submit" variant="secondary">Filter</x-ui.button><x-ui.action-link href="{{ route('admin.reports.index') }}" variant="ghost">Reset</x-ui.action-link></div>
        </form>

        @if ($reports->isEmpty())
            <x-ui.state class="mt-8" title="Tidak ada laporan" description="Tidak ada laporan untuk filter ini." />
        @else
            <div class="mt-7 divide-y divide-border border-y border-border">
                @foreach ($reports as $report)
                    <article class="grid min-w-0 gap-3 px-4 py-4 md:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))_auto] md:items-center">
                        <div class="min-w-0"><h2 class="break-all font-semibold text-ink">{{ $report->report_number }}</h2><p class="mt-1 break-words text-sm text-muted">{{ $report->product?->title ?? $report->sellerProfile?->display_name ?? 'Target tidak tersedia' }}</p></div>
                        <div><span class="text-xs text-muted">Alasan</span><p class="text-sm text-ink">{{ $report->reason->label() }}</p></div>
                        <div><span class="text-xs text-muted">Prioritas</span><p><x-ui.badge :variant="$report->priority === App\Enums\ReportPriority::Urgent ? 'danger' : 'neutral'">{{ $report->priority->label() }}</x-ui.badge></p></div>
                        <div><span class="text-xs text-muted">Status</span><p><x-ui.badge :variant="$report->status->badgeVariant()">{{ $report->status->label() }}</x-ui.badge></p><p class="mt-1 text-xs text-muted">{{ $report->created_at->locale('id')->diffForHumans() }}</p></div>
                        <x-ui.action-link href="{{ route('admin.reports.show', $report) }}">Buka</x-ui.action-link>
                    </article>
                @endforeach
            </div>
            <x-pagination :paginator="$reports" class="mt-6" />
        @endif
    </div>
</x-layouts.app>
