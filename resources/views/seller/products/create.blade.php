@php
    use App\Enums\CategoryMarketplaceScope;
    use App\Enums\ProductCondition;
    use App\Enums\ProductListingSpace;
    use Illuminate\Support\Facades\Storage;

    $isEdit = isset($product);
    $defaultSpace = $isEdit ? $product->listing_space->value : old('listing_space', $spaces[0]->value);
    $default = fn (string $field, mixed $fallback = '') => old($field, $isEdit ? $product->{$field} : $fallback);
    $oldFulfillment = old('fulfillment_modes', $isEdit ? $product->fulfillment_modes : []);
    $oldFulfillment = is_array($oldFulfillment) ? $oldFulfillment : [];
    $pageTitle = $isEdit ? 'Edit produk' : 'Tambah produk';
@endphp

<x-layouts.app :title="$pageTitle" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-3xl">
        <a href="{{ route('seller.products.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-700 hover:underline">← Kembali ke produk saya</a>
        <h1 class="mt-3 text-2xl font-bold text-ink md:text-3xl">{{ $pageTitle }}</h1>
        <p class="mt-2 text-muted">{{ $isEdit ? 'Perbarui informasi dan foto produk tanpa mengubah ruang pasarnya.' : 'Isi informasi utama dan simpan sebagai draft. Produk belum tampil publik sebelum diterbitkan.' }}</p>

        <x-ui.alert variant="info" class="mt-6" :title="$isEdit ? 'Perubahan disimpan pada listing ini' : 'Draft aman untuk dilanjutkan'">
            {{ $isEdit
                ? 'Perbarui informasi yang masih berlaku. Status tayang dan pemeriksaan produk tidak berubah otomatis.'
                : 'Foto dapat ditambahkan sekarang atau nanti sebelum produk diterbitkan. Maksimal enam foto, masing-masing 5 MB.' }}
        </x-ui.alert>
        <p class="mt-4 text-sm text-muted">
            Listing harus mematuhi aturan marketplace. Barang atau layanan yang dilarang maupun dibatasi dapat ditinjau dan dimoderasi. Rincian kebijakan legal final masih dalam penyusunan.
        </p>
        <x-ui.form-errors :bag="$errors" class="mt-6" />

        <form method="POST" action="{{ $isEdit ? route('seller.products.update', $product) : route('seller.products.store') }}" enctype="multipart/form-data"
            class="mt-7 space-y-8" x-data="{ space: @js($defaultSpace) }"
            @if ($isEdit) onsubmit="return !this.querySelector('input[name=&quot;remove_images[]&quot;]:checked') || confirm('Hapus foto yang dipilih?')" @endif>
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <fieldset class="space-y-5">
                <legend class="text-lg font-semibold text-ink">Ruang pasar dan kategori</legend>
                @if ($isEdit)
                <div>
                    <p class="text-sm font-semibold text-ink">Ruang pasar</p>
                    <p class="mt-2 text-sm text-muted">{{ $product->listing_space === ProductListingSpace::Umkm ? 'Katalog UMKM' : 'Pasar Bawean' }}</p>
                    <x-ui.hint>Ruang pasar tidak dapat dipindahkan setelah produk dibuat.</x-ui.hint>
                </div>
                @else
                <div>
                    <x-ui.label for="listing_space" required>Ruang pasar</x-ui.label>
                    <x-ui.select id="listing_space" required x-model="space" :invalid="$errors->has('listing_space')"
                        aria-describedby="listing-space-help{{ $errors->has('listing_space') ? ' listing-space-error' : '' }}">
                        @foreach ($spaces as $space)
                            <option value="{{ $space->value }}" @selected($defaultSpace === $space->value)>
                                {{ $space === ProductListingSpace::Umkm ? 'Katalog UMKM' : 'Pasar Bawean' }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.hint id="listing-space-help">Katalog UMKM hanya tersedia untuk merchant yang sudah terverifikasi.</x-ui.hint>
                    <x-ui.validation-error id="listing-space-error" :messages="$errors->get('listing_space')" />
                </div>
                @endif

                <div>
                    <x-ui.label for="category_id" required>Kategori</x-ui.label>
                    <x-ui.select id="category_id" required :invalid="$errors->has('category_id')"
                        aria-describedby="category-help{{ $errors->has('category_id') ? ' category-error' : '' }}">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $default('category_id') === (string) $category->id)
                                x-show="@js($category->marketplace_scope === CategoryMarketplaceScope::All) || space === @js($category->marketplace_scope->value)"
                                x-bind:disabled="!(@js($category->marketplace_scope === CategoryMarketplaceScope::All) || space === @js($category->marketplace_scope->value))">
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.hint id="category-help">Pilihan kategori mengikuti ruang pasar.</x-ui.hint>
                    <x-ui.validation-error id="category-error" :messages="$errors->get('category_id')" />
                </div>
            </fieldset>

            <fieldset class="space-y-5 border-t border-border pt-7">
                <legend class="text-lg font-semibold text-ink">Informasi produk</legend>
                <div>
                    <x-ui.label for="title" required>Nama produk</x-ui.label>
                    <x-ui.input id="title" required maxlength="160" :value="(string) $default('title')"
                        :invalid="$errors->has('title')" aria-describedby="{{ $errors->has('title') ? 'title-error' : '' }}" />
                    <x-ui.validation-error id="title-error" :messages="$errors->get('title')" />
                </div>
                <div>
                    <x-ui.label for="description" required>Deskripsi</x-ui.label>
                    <x-ui.textarea id="description" required maxlength="5000" :value="(string) $default('description')"
                        :invalid="$errors->has('description')" aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}" />
                    <x-ui.hint id="description-help">Jelaskan kondisi, ukuran, atau informasi penting secara jujur.</x-ui.hint>
                    <x-ui.validation-error id="description-error" :messages="$errors->get('description')" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-ui.label for="price" required>Harga (Rupiah)</x-ui.label>
                        <x-ui.input id="price" type="number" required min="1" step="1" inputmode="numeric"
                            :value="$default('price')" :invalid="$errors->has('price')"
                            aria-describedby="price-help{{ $errors->has('price') ? ' price-error' : '' }}" />
                        <x-ui.hint id="price-help">Masukkan bilangan bulat tanpa titik atau koma.</x-ui.hint>
                        <x-ui.validation-error id="price-error" :messages="$errors->get('price')" />
                    </div>
                    <div>
                        <x-ui.label for="condition" required>Kondisi</x-ui.label>
                        <x-ui.select id="condition" required :invalid="$errors->has('condition')"
                            aria-describedby="{{ $errors->has('condition') ? 'condition-error' : '' }}">
                            <option value="">Pilih kondisi</option>
                            <option value="{{ ProductCondition::New->value }}" @selected(($default('condition') instanceof ProductCondition ? $default('condition')->value : $default('condition')) === ProductCondition::New->value)>Baru</option>
                            <option value="{{ ProductCondition::Used->value }}" @selected(($default('condition') instanceof ProductCondition ? $default('condition')->value : $default('condition')) === ProductCondition::Used->value)>Bekas</option>
                        </x-ui.select>
                        <x-ui.validation-error id="condition-error" :messages="$errors->get('condition')" />
                    </div>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-ui.label for="stock_quantity">Stok (opsional)</x-ui.label>
                        <x-ui.input id="stock_quantity" type="number" min="0" step="1" inputmode="numeric"
                            :value="$default('stock_quantity')" :invalid="$errors->has('stock_quantity')"
                            aria-describedby="{{ $errors->has('stock_quantity') ? 'stock-error' : '' }}" />
                        <x-ui.validation-error id="stock-error" :messages="$errors->get('stock_quantity')" />
                    </div>
                    <div>
                        <x-ui.label for="unit">Satuan (opsional)</x-ui.label>
                        <x-ui.input id="unit" maxlength="30" placeholder="Contoh: pcs, bungkus"
                            :value="(string) $default('unit')" :invalid="$errors->has('unit')"
                            aria-describedby="{{ $errors->has('unit') ? 'unit-error' : '' }}" />
                        <x-ui.validation-error id="unit-error" :messages="$errors->get('unit')" />
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-5 border-t border-border pt-7">
                <legend class="text-lg font-semibold text-ink">Lokasi listing</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-ui.label for="district" required>Kecamatan</x-ui.label>
                        <x-ui.select id="district" required :invalid="$errors->has('district')"
                            aria-describedby="{{ $errors->has('district') ? 'district-error' : '' }}">
                            @foreach (['Sangkapura', 'Tambak'] as $district)
                                <option value="{{ $district }}" @selected($default('district', $seller->district) === $district)>{{ $district }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.validation-error id="district-error" :messages="$errors->get('district')" />
                    </div>
                    <div>
                        <x-ui.label for="village" required>Desa</x-ui.label>
                        <x-ui.input id="village" required maxlength="100" :value="(string) $default('village', $seller->village)"
                            :invalid="$errors->has('village')" aria-describedby="{{ $errors->has('village') ? 'village-error' : '' }}" />
                        <x-ui.validation-error id="village-error" :messages="$errors->get('village')" />
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-4 border-t border-border pt-7">
                <legend class="text-lg font-semibold text-ink">Cara penyerahan</legend>
                <p class="text-sm text-muted">Wajib pilih minimal satu cara yang benar-benar dapat Anda layani.</p>
                @foreach (['cod' => 'COD / bertemu langsung', 'pickup' => 'Diambil di lokasi', 'local_delivery' => 'Pengantaran lokal'] as $value => $label)
                    <label for="fulfillment_{{ $value }}" class="flex min-h-11 items-center gap-3 text-sm text-ink">
                        <x-ui.checkbox id="fulfillment_{{ $value }}" name="fulfillment_modes[]" :value="$value"
                            :checked="in_array($value, $oldFulfillment, true)" :invalid="$errors->has('fulfillment_modes')" />
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
                <x-ui.validation-error id="fulfillment-error" :messages="array_merge($errors->get('fulfillment_modes'), $errors->get('fulfillment_modes.*'))" />
            </fieldset>

            <fieldset class="space-y-4 border-t border-border pt-7">
                <legend class="text-lg font-semibold text-ink">Foto produk</legend>
                @if ($isEdit && $product->images->isNotEmpty())
                    <div id="primary_image_id" class="grid gap-3 sm:grid-cols-2">
                        @foreach ($product->images as $image)
                            <div class="grid grid-cols-[6rem_minmax(0,1fr)] gap-3 rounded-md border border-border p-3">
                                <img src="{{ Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt_text }}" class="aspect-4/3 w-24 rounded-sm object-cover">
                                <div class="space-y-2 text-sm">
                                    <label for="primary_image_{{ $image->id }}" class="flex min-h-11 items-center gap-2">
                                        <x-ui.radio id="primary_image_{{ $image->id }}" name="primary_image_id" :value="$image->id"
                                            :checked="(string) old('primary_image_id', $image->is_primary ? $image->id : '') === (string) $image->id"
                                            :invalid="$errors->has('primary_image_id')" :aria-describedby="$errors->has('primary_image_id') ? 'primary-image-error' : null" />
                                        <span>{{ $image->is_primary ? 'Foto utama saat ini' : 'Jadikan foto utama' }}</span>
                                    </label>
                                    <label for="remove_image_{{ $image->id }}" class="flex min-h-11 items-center gap-2 text-danger">
                                        <x-ui.checkbox id="remove_image_{{ $image->id }}" name="remove_images[]" :value="$image->id"
                                            :checked="in_array($image->id, old('remove_images', []))" :invalid="$errors->has('remove_images')"
                                            :aria-describedby="$errors->has('remove_images') ? 'remove-images-error' : null" />
                                        <span>Hapus foto</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div id="remove_images">
                        <x-ui.validation-error id="remove-images-error" :messages="$errors->get('remove_images')" />
                        <x-ui.validation-error id="primary-image-error" :messages="$errors->get('primary_image_id')" />
                    </div>
                @endif
                <div>
                    <x-ui.label for="images">{{ $isEdit ? 'Tambah foto' : 'Unggah foto (opsional untuk draft)' }}</x-ui.label>
                    <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
                        aria-describedby="images-help{{ $errors->has('images') || $errors->has('images.*') ? ' images-error' : '' }}"
                        aria-invalid="{{ $errors->has('images') || $errors->has('images.*') ? 'true' : 'false' }}"
                        class="mt-2 block min-h-12 w-full rounded-sm border border-muted bg-white px-3 py-2 text-sm text-ink file:mr-3 file:rounded-sm file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:font-semibold file:text-primary-800 focus-visible:outline-2 focus-visible:outline-primary-700" />
                    <x-ui.hint id="images-help">JPG, PNG, atau WebP. Maksimal 6 foto dan 5 MB per foto. {{ $isEdit ? 'Pilih salah satu foto tersimpan sebagai foto utama.' : 'Foto pertama menjadi foto utama.' }}</x-ui.hint>
                    <x-ui.validation-error id="images-error" :messages="array_merge($errors->get('images'), $errors->get('images.*'))" />
                </div>
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-7 sm:flex-row sm:justify-end">
                <x-ui.action-link href="{{ route('seller.products.index') }}">Batal</x-ui.action-link>
                <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan draft' }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.app>
