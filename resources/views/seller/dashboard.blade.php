@php
    use App\Enums\SellerType;
    use App\Enums\SellerOperationalStatus;
    use App\Enums\SellerVerificationStatus;

    $isVerifiedMerchant = $profile->seller_type === SellerType::Merchant
        && $profile->verification_status === SellerVerificationStatus::Verified;
@endphp

<x-layouts.app title="Dashboard penjual" robots="noindex, nofollow">
    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-6" title="Tindakan belum dapat diproses" tabindex="-1" x-data x-init="$el.focus()">
            {{ $errors->first() }}
        </x-ui.alert>
    @endif

    @if ($profile->operational_status === SellerOperationalStatus::Suspended)
        <x-ui.alert variant="warning" class="mb-6" title="Kemampuan penjual ditangguhkan">
            @if ($sellerSuspension?->reason_code)
                <p class="text-sm">Kategori: {{ $sellerSuspension->reason_code->label() }}</p>
            @endif
            <p>{{ $sellerSuspension?->subject_message ?? 'Profil penjual sedang dibatasi sementara.' }}</p>
            <p class="mt-1 text-sm">Anda tetap dapat memperbaiki produk dan menyimpan draft. Penerbitan, pengaktifan kembali, perpanjangan, kontak publik, dan pengajuan merchant belum tersedia.</p>
        </x-ui.alert>
    @endif

    @if($appealableSellerAction && !$appealableSellerAction->appeal)
        <form method="POST" action="{{route('appeals.store',$appealableSellerAction)}}" class="mb-6 space-y-2 border border-border p-4">@csrf
            <x-ui.label for="seller_appeal_reason" required>Alasan banding</x-ui.label><x-ui.textarea id="seller_appeal_reason" name="reason" required minlength="20" maxlength="2000"/><x-ui.button type="submit" variant="secondary">Ajukan banding</x-ui.button>
        </form>
    @endif

    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-primary-700">Workspace penjual</p>
            <h1 class="mt-1 text-2xl font-bold text-ink md:text-3xl">Halo, {{ $profile->display_name }}</h1>
            <p class="mt-2 text-muted">Kelola listing dan lihat pekerjaan yang perlu dilanjutkan.</p>
        </div>
        <x-ui.action-link variant="primary" href="{{ route('seller.products.create') }}">Tambah produk</x-ui.action-link>
    </div>

    <dl class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Semua produk</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $counts['total'] }}</dd>
        </div>
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Draft</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $counts['draft'] }}</dd>
        </div>
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Aktif</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $counts['active'] }}</dd>
        </div>
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Ditangguhkan</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $counts['suspended'] }}</dd>
        </div>
    </dl>

    <div class="mt-6 flex flex-wrap gap-3 border-b border-border pb-6">
        @if ($profile->operational_status === SellerOperationalStatus::Suspended)
            <x-ui.badge variant="danger">Penjual ditangguhkan</x-ui.badge>
        @elseif ($isVerifiedMerchant)
            <x-ui.badge variant="success">Merchant terverifikasi</x-ui.badge>
        @elseif ($profile->verification_status === SellerVerificationStatus::Pending)
            <x-ui.badge>Verifikasi sedang diproses</x-ui.badge>
            <x-ui.action-link href="{{ route('seller.merchant-verification.create') }}" variant="ghost">Lihat status verifikasi</x-ui.action-link>
        @elseif ($profile->verification_status === SellerVerificationStatus::Rejected)
            <x-ui.badge variant="danger">Pengajuan belum disetujui</x-ui.badge>
            <x-ui.action-link href="{{ route('seller.merchant-verification.create') }}" variant="ghost">Lihat status verifikasi</x-ui.action-link>
        @elseif ($profile->seller_type === SellerType::Personal
            && $profile->verification_status === SellerVerificationStatus::Unverified)
            <x-ui.action-link href="{{ route('seller.merchant-verification.create') }}">Upgrade merchant</x-ui.action-link>
        @elseif ($profile->seller_type === SellerType::Merchant
            && $profile->verification_status === SellerVerificationStatus::Unverified)
            <x-ui.badge variant="warning">Verifikasi merchant dicabut</x-ui.badge>
            <x-ui.action-link href="{{ route('seller.merchant-verification.create') }}" variant="ghost">Ajukan verifikasi kembali</x-ui.action-link>
        @endif
    </div>

    <section class="mt-10" aria-labelledby="recent-products-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <x-ui.section-heading id="recent-products-title" description="Produk terbaru dari profil penjual Anda.">Produk terbaru</x-ui.section-heading>
            @if ($recentProducts->isNotEmpty())
                <x-ui.action-link href="{{ route('seller.products.index') }}">Lihat semua</x-ui.action-link>
            @endif
        </div>

        @if ($recentProducts->isEmpty())
            <x-ui.state class="mt-4" title="Belum ada produk" description="Buat draft produk pertama Anda untuk mulai menyiapkan listing.">
                <x-slot:action>
                    <x-ui.action-link variant="primary" href="{{ route('seller.products.create') }}">Tambah produk</x-ui.action-link>
                </x-slot:action>
            </x-ui.state>
        @else
            <div class="mt-3 border-t border-border">
                @foreach ($recentProducts as $product)
                    <x-seller-product-row :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
