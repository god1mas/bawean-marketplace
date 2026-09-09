@php
    use App\Enums\ProductModerationStatus;
    use App\Enums\ProductStatus;
    use App\Enums\SellerType;
@endphp

<x-layouts.app title="Moderasi produk" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-6xl">
        <x-admin-navigation class="mb-6" />
        <x-ui.section-heading description="Cari produk dan tinjau status lifecycle serta moderasinya.">Moderasi produk</x-ui.section-heading>

        <form method="GET" action="{{ route('admin.products.index') }}" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2"><x-ui.label for="q">Cari produk atau penjual</x-ui.label><x-ui.input id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" /></div>
            <div><x-ui.label for="moderation_status">Status moderasi</x-ui.label><x-ui.select id="moderation_status" name="moderation_status"><option value="">Semua</option>@foreach(ProductModerationStatus::cases() as $state)<option value="{{ $state->value }}" @selected(($filters['moderation_status'] ?? null) === $state->value)>{{ str($state->value)->replace('_', ' ')->title() }}</option>@endforeach</x-ui.select></div>
            <div><x-ui.label for="status">Lifecycle</x-ui.label><x-ui.select id="status" name="status"><option value="">Semua</option>@foreach(ProductStatus::cases() as $state)<option value="{{ $state->value }}" @selected(($filters['status'] ?? null) === $state->value)>{{ str($state->value)->replace('_', ' ')->title() }}</option>@endforeach</x-ui.select></div>
            <div><x-ui.label for="seller_type">Tipe penjual</x-ui.label><x-ui.select id="seller_type" name="seller_type"><option value="">Semua</option>@foreach(SellerType::cases() as $type)<option value="{{ $type->value }}" @selected(($filters['seller_type'] ?? null) === $type->value)>{{ ucfirst($type->value) }}</option>@endforeach</x-ui.select></div>
            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-5"><x-ui.button type="submit" variant="secondary">Terapkan filter</x-ui.button><x-ui.action-link variant="ghost" href="{{ route('admin.products.index') }}">Reset</x-ui.action-link></div>
        </form>

        @if($products->isEmpty())
            <x-ui.state class="mt-8" title="Produk tidak ditemukan" description="Tidak ada produk yang cocok dengan filter ini." />
        @else
            <div class="mt-7 border-y border-border" aria-label="Daftar produk untuk moderasi">
                @foreach($products as $product)
                    <article class="grid min-w-0 gap-3 border-b border-border px-3 py-4 last:border-b-0 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center">
                        <div class="min-w-0"><h2 class="break-words font-semibold">{{ $product->title }}</h2><p class="mt-1 break-words text-sm text-muted">{{ $product->sellerProfile?->display_name }} · {{ $product->category?->name }}</p></div>
                        <div><span class="block text-xs text-muted">Lifecycle</span><x-ui.badge>{{ str($product->status->value)->replace('_', ' ') }}</x-ui.badge></div>
                        <div><span class="block text-xs text-muted">Moderasi</span><x-ui.badge :variant="$product->moderation_status === ProductModerationStatus::None ? 'success' : ($product->moderation_status === ProductModerationStatus::RevisionRequired ? 'warning' : 'danger')">{{ str($product->moderation_status->value)->replace('_', ' ') }}</x-ui.badge></div>
                        <x-ui.action-link href="{{ route('admin.products.show', $product) }}">Buka</x-ui.action-link>
                    </article>
                @endforeach
            </div>
            <x-pagination :paginator="$products" class="mt-6" />
        @endif
    </div>
</x-layouts.app>
