@props(['product'])

@php
    use App\Enums\ProductListingSpace;
    use App\Enums\ProductModerationStatus;
    use App\Enums\ProductStatus;
    use Illuminate\Support\Facades\Storage;

    $statusLabel = match ($product->status) {
        ProductStatus::Draft => 'Draft',
        ProductStatus::Active => 'Aktif',
        ProductStatus::OutOfStock => 'Stok habis',
        ProductStatus::Sold => 'Terjual',
        ProductStatus::Expired => 'Kedaluwarsa',
        ProductStatus::Archived => 'Diarsipkan',
    };
    $statusVariant = match ($product->status) {
        ProductStatus::Active => 'success',
        ProductStatus::Expired, ProductStatus::OutOfStock => 'warning',
        default => 'neutral',
    };
    $moderationLabel = match ($product->moderation_status) {
        ProductModerationStatus::PendingReview => 'Sedang ditinjau',
        ProductModerationStatus::RevisionRequired => 'Perlu revisi',
        ProductModerationStatus::Suspended => 'Ditangguhkan',
        ProductModerationStatus::Rejected => 'Ditolak',
        ProductModerationStatus::None => null,
    };
    $image = $product->primaryImage;
    $imageUrl = $image ? Storage::disk($image->disk)->url($image->path) : null;
    $actions = $product->getAttribute('seller_actions') ?? ['edit'];
    $sellerAction = $product->moderationActions
        ->whereNotNull('subject_message')
        ->sortByDesc('id')
        ->first();
    $sellerMessage = $sellerAction?->subject_message;
    $reportSuspension = $product->activeReportSuspensionAction();
    $appealableAction = $product->moderationActions->sortByDesc('id')->first(fn ($entry) => in_array($entry->action, [
        App\Models\ModerationAction::PRODUCT_REVISION_REQUIRED,
        App\Models\ModerationAction::PRODUCT_SUSPENDED,
        App\Models\ModerationAction::PRODUCT_REJECTED,
    ], true) && ! $entry->appeal);
@endphp

<article {{ $attributes->class('grid min-w-0 gap-4 border-b border-border py-5 sm:grid-cols-[9rem_minmax(0,1fr)]') }}>
    <x-product-image :src="$imageUrl" :alt="$image?->alt_text ?? 'Foto '.$product->title" class="rounded-sm" />

    <div class="min-w-0">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="break-words font-semibold text-ink">{{ $product->title }}</h3>
                <p class="mt-1 font-semibold text-primary-800">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($moderationLabel)
                    <x-ui.badge :variant="$product->moderation_status === ProductModerationStatus::RevisionRequired ? 'warning' : 'danger'">
                        {{ $moderationLabel }}
                    </x-ui.badge>
                @else
                    <x-ui.badge :variant="$statusVariant">{{ $statusLabel }}</x-ui.badge>
                @endif
            </div>
        </div>

        <dl class="mt-3 grid gap-x-5 gap-y-1 text-sm text-muted sm:grid-cols-2">
            <div><dt class="inline font-medium text-ink">Ruang:</dt> <dd class="inline">{{ $product->listing_space === ProductListingSpace::Umkm ? 'UMKM' : 'Pasar Bawean' }}</dd></div>
            <div><dt class="inline font-medium text-ink">Kategori:</dt> <dd class="inline">{{ $product->category->name }}</dd></div>
            <div><dt class="inline font-medium text-ink">Dibuat:</dt> <dd class="inline">{{ $product->created_at->translatedFormat('d M Y') }}</dd></div>
            @if ($product->published_at)
                <div><dt class="inline font-medium text-ink">Tayang:</dt> <dd class="inline">{{ $product->published_at->translatedFormat('d M Y') }}</dd></div>
            @endif
            @if ($product->listing_space === ProductListingSpace::Pasar && $product->expires_at)
                <div>
                    <dt class="inline font-medium text-ink">{{ $product->status === ProductStatus::Expired ? 'Berakhir:' : 'Berlaku sampai:' }}</dt>
                    <dd class="inline">{{ $product->expires_at->translatedFormat('d M Y, H.i') }} WIB</dd>
                </div>
            @endif
        </dl>

        @if ($product->moderation_status !== ProductModerationStatus::None && ($sellerMessage || $reportSuspension))
            <x-ui.alert variant="warning" class="mt-4">
                <p class="font-semibold">Produk memerlukan perhatian.</p>
                @if ($sellerAction?->reason_code)
                    <p class="mt-1 text-sm">Kategori: {{ $sellerAction->reason_code->label() }}</p>
                @endif
                <p class="mt-1 break-words">{{ $sellerMessage ?? $reportSuspension->note }}</p>
                <p class="mt-1 text-sm">Anda tetap dapat memperbaiki informasi produk. Penerbitan, pengaktifan kembali, dan perpanjangan belum tersedia selama penangguhan.</p>
            </x-ui.alert>
        @endif

        @if ($appealableAction)
            <form method="POST" action="{{ route('appeals.store', $appealableAction) }}" class="mt-4 space-y-2 border-t border-border pt-4">
                @csrf
                <x-ui.label for="appeal_reason_{{ $appealableAction->id }}" required>Alasan banding</x-ui.label>
                <x-ui.textarea id="appeal_reason_{{ $appealableAction->id }}" name="reason" required minlength="20" maxlength="2000" />
                <x-ui.button type="submit" variant="secondary">Ajukan banding</x-ui.button>
            </form>
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            @if ($product->moderation_status === ProductModerationStatus::None && in_array($product->status, [ProductStatus::Active, ProductStatus::OutOfStock, ProductStatus::Sold], true))
                <x-ui.action-link variant="ghost" href="{{ route('marketplace.product', $product->slug) }}">Lihat publik</x-ui.action-link>
            @endif
            @if (in_array('edit', $actions, true))
                <x-ui.action-link href="{{ route('seller.products.edit', $product) }}">Edit</x-ui.action-link>
            @endif
            @if (in_array('resubmit', $actions, true))
                <form method="POST" action="{{ route('seller.products.resubmit', $product) }}" onsubmit="return confirm('Kirim ulang produk ini untuk diperiksa?')">
                    @csrf @method('PATCH')
                    <x-ui.button type="submit" variant="primary">Kirim ulang</x-ui.button>
                </form>
            @endif
            @foreach ([
                'publish' => ['seller.products.publish', 'Terbitkan', null],
                'out_of_stock' => ['seller.products.out-of-stock', 'Tandai stok habis', null],
                'reactivate' => ['seller.products.reactivate', 'Aktifkan kembali', null],
                'sold' => ['seller.products.sold', 'Tandai terjual', 'Tandai produk ini sebagai terjual?'],
                'archive' => ['seller.products.archive', 'Arsipkan', 'Arsipkan produk ini dari area publik?'],
                'renew' => ['seller.products.renew', 'Perpanjang 30 hari', null],
            ] as $action => [$routeName, $label, $confirmation])
                @if (in_array($action, $actions, true))
                    <form method="POST" action="{{ route($routeName, $product) }}" @if ($confirmation) onsubmit="return confirm(@js($confirmation))" @endif>
                        @csrf
                        <x-ui.button type="submit" variant="{{ in_array($action, ['sold', 'archive'], true) ? 'secondary' : 'primary' }}">{{ $label }}</x-ui.button>
                    </form>
                @endif
            @endforeach
        </div>
    </div>
</article>
