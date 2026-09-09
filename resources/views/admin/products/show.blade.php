@php use App\Enums\ProductModerationStatus; @endphp
<x-layouts.app :title="'Moderasi '.$product->title" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-6xl">
        <x-admin-navigation class="mb-6" />
        @if(session('status'))<x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
        @if($errors->any())<x-ui.alert variant="error" class="mb-6">{{ $errors->first() }}</x-ui.alert>@endif
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <main class="min-w-0">
                <p class="text-sm font-semibold text-primary-700">Detail moderasi produk</p>
                <h1 class="mt-1 break-words text-2xl font-bold">{{ $product->title }}</h1>
                <dl class="mt-5 grid gap-3 rounded-md border border-border p-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-muted">Penjual</dt><dd class="break-words font-semibold"><a href="{{ route('admin.sellers.show', $product->sellerProfile) }}">{{ $product->sellerProfile->display_name }}</a></dd></div>
                    <div><dt class="text-sm text-muted">Kategori</dt><dd>{{ $product->category->name }}</dd></div>
                    <div><dt class="text-sm text-muted">Lifecycle</dt><dd>{{ $product->status->value }}</dd></div>
                    <div><dt class="text-sm text-muted">Moderasi</dt><dd>{{ $product->moderation_status->value }}</dd></div>
                    <div><dt class="text-sm text-muted">Kelayakan publik saat ini</dt><dd>{{ $publiclyEligible ? 'Memenuhi state dasar' : 'Tidak memenuhi' }}</dd></div>
                    <div><dt class="text-sm text-muted">Harga</dt><dd>Rp{{ number_format($product->price, 0, ',', '.') }}</dd></div>
                </dl>
                <section class="mt-8"><h2 class="text-xl font-bold">Deskripsi</h2><p class="mt-3 whitespace-pre-line break-words">{{ $product->description }}</p></section>
                <section class="mt-8"><h2 class="text-xl font-bold">Laporan terkait</h2>@forelse($product->reports as $report)<p class="mt-2 break-words text-sm"><a href="{{ route('admin.reports.show', $report) }}">{{ $report->report_number }}</a> · {{ $report->status->label() }}</p>@empty<p class="mt-2 text-muted">Belum ada laporan terkait.</p>@endforelse</section>
                <section class="mt-8"><h2 class="text-xl font-bold">Riwayat moderasi</h2>@forelse($product->moderationActions->sortByDesc('id') as $entry)<article class="mt-3 border-t border-border pt-3"><p class="font-semibold">{{ str($entry->action)->replace('_', ' ') }}</p><p class="text-sm text-muted">{{ $entry->admin?->name }} · {{ $entry->created_at->translatedFormat('d M Y, H.i') }} WIB</p>@if($entry->reason_code)<p class="mt-1 break-words text-sm">Alasan: {{ $entry->reason_code->value }} · {{ $entry->reason_code->label() }}</p>@endif @if($entry->subject_message)<p class="mt-1 break-words text-sm">Pesan untuk subjek: {{ $entry->subject_message }}</p>@endif @if($entry->note)<p class="mt-1 break-words text-sm">Catatan internal: {{ $entry->note }}</p>@endif</article>@empty<p class="mt-2 text-muted">Belum ada tindakan.</p>@endforelse</section>
            </main>
            <aside class="min-w-0 rounded-md border border-border bg-surface p-4" aria-label="Tindakan moderasi produk">
                <h2 class="text-lg font-bold">Tindakan</h2>
                @if($product->moderation_status === ProductModerationStatus::None)
                    @include('admin.products._action-form', ['id'=>'review','action'=>route('admin.products.review',$product),'label'=>'Mulai tinjau','variant'=>'secondary','confirmation'=>'Masukkan produk ke antrean pemeriksaan?'])
                    @include('admin.products._action-form', ['id'=>'revision','action'=>route('admin.products.revision',$product),'label'=>'Minta revisi','variant'=>'secondary','confirmation'=>'Minta penjual merevisi produk ini?'])
                    @include('admin.products._action-form', ['id'=>'suspend','action'=>route('admin.products.suspend',$product),'label'=>'Tangguhkan','variant'=>'danger','confirmation'=>'Tangguhkan produk ini?'])
                    @include('admin.products._action-form', ['id'=>'reject','action'=>route('admin.products.reject',$product),'label'=>'Tolak produk','variant'=>'danger','confirmation'=>'Tolak produk ini secara terminal bagi penjual?'])
                @elseif($product->moderation_status === ProductModerationStatus::PendingReview)
                    @include('admin.products._action-form', ['id'=>'clear','action'=>route('admin.products.clear',$product),'label'=>'Bersihkan moderasi','variant'=>'secondary','confirmation'=>'Selesaikan pemeriksaan tanpa pembatasan?'])
                    @include('admin.products._action-form', ['id'=>'revision','action'=>route('admin.products.revision',$product),'label'=>'Minta revisi','variant'=>'secondary','confirmation'=>'Minta revisi produk ini?'])
                    @include('admin.products._action-form', ['id'=>'suspend','action'=>route('admin.products.suspend',$product),'label'=>'Tangguhkan','variant'=>'danger','confirmation'=>'Tangguhkan produk ini?'])
                    @include('admin.products._action-form', ['id'=>'reject','action'=>route('admin.products.reject',$product),'label'=>'Tolak produk','variant'=>'danger','confirmation'=>'Tolak produk ini?'])
                @elseif($product->moderation_status === ProductModerationStatus::RevisionRequired)
                    @include('admin.products._action-form', ['id'=>'clear','action'=>route('admin.products.clear',$product),'label'=>'Bersihkan moderasi','variant'=>'secondary','confirmation'=>'Bersihkan status revisi?'])
                    @include('admin.products._action-form', ['id'=>'suspend','action'=>route('admin.products.suspend',$product),'label'=>'Tangguhkan','variant'=>'danger','confirmation'=>'Tangguhkan produk ini?'])
                    @include('admin.products._action-form', ['id'=>'reject','action'=>route('admin.products.reject',$product),'label'=>'Tolak produk','variant'=>'danger','confirmation'=>'Tolak produk ini?'])
                @elseif($product->moderation_status === ProductModerationStatus::Suspended)
                    @if($hasGeneralSuspension)@include('admin.products._action-form', ['id'=>'restore','action'=>route('admin.products.restore',$product),'label'=>'Pulihkan penangguhan umum','variant'=>'secondary','confirmation'=>'Pulihkan penangguhan umum produk ini?'])@endif
                    @include('admin.products._action-form', ['id'=>'revision','action'=>route('admin.products.revision',$product),'label'=>'Minta revisi','variant'=>'secondary','confirmation'=>'Ubah menjadi perlu revisi?'])
                    @include('admin.products._action-form', ['id'=>'reject','action'=>route('admin.products.reject',$product),'label'=>'Tolak produk','variant'=>'danger','confirmation'=>'Tolak produk ini?'])
                @else
                    @include('admin.products._action-form', ['id'=>'reopen','action'=>route('admin.products.reopen',$product),'label'=>'Buka kembali untuk revisi','variant'=>'secondary','confirmation'=>'Buka kembali produk yang ditolak?'])
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
