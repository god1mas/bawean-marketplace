@php
    use App\Enums\SellerOperationalStatus;
    use App\Enums\SellerType;
    use App\Enums\SellerVerificationStatus;
@endphp

<x-layouts.app title="Moderasi penjual" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-6xl">
        <x-admin-navigation class="mb-6" />
        <x-ui.section-heading description="Cari profil penjual dan periksa kelayakan operasionalnya.">Moderasi penjual</x-ui.section-heading>

        <form method="GET" action="{{ route('admin.sellers.index') }}" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-1"><x-ui.label for="q">Cari penjual</x-ui.label><x-ui.input id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" /></div>
            <div><x-ui.label for="seller_type">Tipe</x-ui.label><x-ui.select id="seller_type" name="seller_type"><option value="">Semua</option>@foreach(SellerType::cases() as $state)<option value="{{ $state->value }}" @selected(($filters['seller_type'] ?? null) === $state->value)>{{ ucfirst($state->value) }}</option>@endforeach</x-ui.select></div>
            <div><x-ui.label for="operational_status">Operasional</x-ui.label><x-ui.select id="operational_status" name="operational_status"><option value="">Semua</option>@foreach(SellerOperationalStatus::cases() as $state)<option value="{{ $state->value }}" @selected(($filters['operational_status'] ?? null) === $state->value)>{{ $state->label() }}</option>@endforeach</x-ui.select></div>
            <div><x-ui.label for="verification_status">Verifikasi</x-ui.label><x-ui.select id="verification_status" name="verification_status"><option value="">Semua</option>@foreach(SellerVerificationStatus::cases() as $state)<option value="{{ $state->value }}" @selected(($filters['verification_status'] ?? null) === $state->value)>{{ str($state->value)->title() }}</option>@endforeach</x-ui.select></div>
            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4"><x-ui.button type="submit" variant="secondary">Terapkan filter</x-ui.button><x-ui.action-link variant="ghost" href="{{ route('admin.sellers.index') }}">Reset</x-ui.action-link></div>
        </form>

        @if($sellers->isEmpty())
            <x-ui.state class="mt-8" title="Penjual tidak ditemukan" description="Tidak ada profil penjual yang cocok dengan filter ini." />
        @else
            <div class="mt-7 border-y border-border" aria-label="Daftar penjual">
                @foreach($sellers as $seller)
                    <article class="grid min-w-0 gap-3 border-b border-border px-3 py-4 last:border-b-0 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center">
                        <div class="min-w-0"><h2 class="break-words font-semibold">{{ $seller->display_name }}</h2><p class="mt-1 break-words text-sm text-muted">{{ $seller->user?->name }} · {{ $seller->products_count }} produk</p></div>
                        <div><span class="block text-xs text-muted">Operasional</span><x-ui.badge :variant="$seller->operational_status === SellerOperationalStatus::Active ? 'success' : 'danger'">{{ $seller->operational_status->label() }}</x-ui.badge></div>
                        <div><span class="block text-xs text-muted">Verifikasi</span><x-ui.badge>{{ $seller->verification_status->value }}</x-ui.badge></div>
                        <x-ui.action-link href="{{ route('admin.sellers.show', $seller) }}">Buka</x-ui.action-link>
                    </article>
                @endforeach
            </div>
            <x-pagination :paginator="$sellers" class="mt-6" />
        @endif
    </div>
</x-layouts.app>
