<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MerchantRevocationController as AdminMerchantRevocationController;
use App\Http\Controllers\Admin\MerchantVerificationController as AdminMerchantVerificationController;
use App\Http\Controllers\Admin\ModerationAppealController as AdminModerationAppealController;
use App\Http\Controllers\Admin\ProductModerationController as AdminProductModerationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SellerModerationController as AdminSellerModerationController;
use App\Http\Controllers\Admin\UserModerationController as AdminUserModerationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\MerchantVerificationController;
use App\Http\Controllers\ModerationAppealController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProductContactController;
use App\Http\Controllers\PublicMarketplaceController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SellerProductController;
use App\Http\Controllers\SellerProductLifecycleController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicMarketplaceController::class, 'home'])->name('home');

Route::get('/umkm', [PublicMarketplaceController::class, 'umkm'])->name('marketplace.umkm');
Route::get('/pasar', [PublicMarketplaceController::class, 'pasar'])->name('marketplace.pasar');
Route::get('/cari', [PublicMarketplaceController::class, 'search'])->name('marketplace.search');
Route::get('/produk/{slug}', [PublicMarketplaceController::class, 'product'])
    ->where('slug', '[A-Za-z0-9-]+')->name('marketplace.product');
Route::get('/penjual/{slug}', [PublicMarketplaceController::class, 'seller'])
    ->where('slug', '[A-Za-z0-9-]+')->name('marketplace.seller');
Route::post('/produk/{product}/hubungi', ProductContactController::class)
    ->whereNumber('product')->middleware('throttle:product-contact')->name('marketplace.product.contact');
Route::get('/produk/{product}/laporkan', [ReportController::class, 'create'])
    ->whereNumber('product')->name('reports.create');
Route::post('/produk/{product}/laporkan', [ReportController::class, 'store'])
    ->whereNumber('product')->middleware('throttle:report')->name('reports.store');

Route::middleware('guest')->group(function () {
    Route::get('/lupa-password', [PasswordRecoveryController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordRecoveryController::class, 'request'])->middleware('throttle:recovery-request')->name('password.send');
    Route::get('/reset-password', [PasswordRecoveryController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'update'])->middleware('throttle:recovery-reset')->name('password.update');
    Route::get('/masuk', [SessionController::class, 'create'])->name('login');
    Route::post('/masuk', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/daftar', [RegistrationController::class, 'create'])->name('register');
    Route::post('/daftar', [RegistrationController::class, 'store'])
        ->middleware('throttle:registration')->name('register.store');
});

Route::post('/keluar', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.active'])->group(function () {
    Route::get('/banding', [ModerationAppealController::class, 'index'])->name('appeals.index');
    Route::post('/banding/{action}', [ModerationAppealController::class, 'store'])->whereNumber('action')->name('appeals.store');
    Route::get('/laporan-saya', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan-saya/bukti/{evidence}', [ReportController::class, 'evidence'])
        ->whereNumber('evidence')->name('reports.evidence');
    Route::get('/favorit', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/produk/{product}/favorit', [FavoriteController::class, 'store'])
        ->whereNumber('product')->middleware('throttle:engagement')->name('favorites.store');
    Route::delete('/produk/{product}/favorit', [FavoriteController::class, 'destroy'])
        ->whereNumber('product')->middleware('throttle:engagement')->name('favorites.destroy');
    Route::post('/penjual/{sellerProfile:slug}/ulasan', [ReviewController::class, 'store'])
        ->middleware('throttle:review')->name('reviews.store');
    Route::get('/seller', [SellerProfileController::class, 'create'])->name('seller.profile.create');
    Route::post('/seller', [SellerProfileController::class, 'store'])->name('seller.profile.store');
    Route::get('/seller/upgrade-merchant', [MerchantVerificationController::class, 'create'])
        ->name('seller.merchant-verification.create');
    Route::post('/seller/upgrade-merchant', [MerchantVerificationController::class, 'store'])
        ->middleware('throttle:merchant-verification')->name('seller.merchant-verification.store');
    Route::patch('/seller/upgrade-merchant/perbaikan', [MerchantVerificationController::class, 'update'])
        ->middleware('throttle:merchant-verification')->name('seller.merchant-verification.update');
    Route::post('/seller/upgrade-merchant/kirim-ulang', [MerchantVerificationController::class, 'resubmit'])
        ->middleware('throttle:merchant-verification')->name('seller.merchant-verification.resubmit');
    Route::get('/seller/upgrade-merchant/bukti/{evidence}', [MerchantVerificationController::class, 'evidence'])
        ->whereNumber('evidence')->name('seller.merchant-verification.evidence');
    Route::delete('/seller/upgrade-merchant/bukti/{evidence}', [MerchantVerificationController::class, 'destroyEvidence'])
        ->whereNumber('evidence')->name('seller.merchant-verification.evidence.destroy');
    Route::get('/seller/produk', [SellerProductController::class, 'index'])->name('seller.products.index');
    Route::get('/seller/produk/tambah', [SellerProductController::class, 'create'])->name('seller.products.create');
    Route::post('/seller/produk', [SellerProductController::class, 'store'])->name('seller.products.store');
    Route::get('/seller/produk/{product}/edit', [SellerProductController::class, 'edit'])
        ->whereNumber('product')->name('seller.products.edit');
    Route::put('/seller/produk/{product}', [SellerProductController::class, 'update'])
        ->whereNumber('product')->name('seller.products.update');
    Route::post('/seller/produk/{product}/terbitkan', [SellerProductLifecycleController::class, 'publish'])
        ->whereNumber('product')->name('seller.products.publish');
    Route::post('/seller/produk/{product}/stok-habis', [SellerProductLifecycleController::class, 'outOfStock'])
        ->whereNumber('product')->name('seller.products.out-of-stock');
    Route::post('/seller/produk/{product}/aktifkan', [SellerProductLifecycleController::class, 'reactivate'])
        ->whereNumber('product')->name('seller.products.reactivate');
    Route::post('/seller/produk/{product}/terjual', [SellerProductLifecycleController::class, 'sold'])
        ->whereNumber('product')->name('seller.products.sold');
    Route::post('/seller/produk/{product}/arsipkan', [SellerProductLifecycleController::class, 'archive'])
        ->whereNumber('product')->name('seller.products.archive');
    Route::post('/seller/produk/{product}/perpanjang', [SellerProductLifecycleController::class, 'renew'])
        ->whereNumber('product')->name('seller.products.renew');
    Route::patch('/seller/produk/{product}/kirim-ulang', [SellerProductController::class, 'resubmit'])
        ->whereNumber('product')->name('seller.products.resubmit');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'auth.active', 'can:access-admin'])->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/produk', [AdminProductModerationController::class, 'index'])->name('products.index');
    Route::get('/produk/{product}', [AdminProductModerationController::class, 'show'])->whereNumber('product')->name('products.show');
    Route::patch('/produk/{product}/tinjau', [AdminProductModerationController::class, 'review'])->whereNumber('product')->name('products.review');
    Route::patch('/produk/{product}/minta-revisi', [AdminProductModerationController::class, 'revision'])->whereNumber('product')->name('products.revision');
    Route::patch('/produk/{product}/bersihkan-moderasi', [AdminProductModerationController::class, 'clear'])->whereNumber('product')->name('products.clear');
    Route::patch('/produk/{product}/tangguhkan', [AdminProductModerationController::class, 'suspend'])->whereNumber('product')->name('products.suspend');
    Route::patch('/produk/{product}/pulihkan', [AdminProductModerationController::class, 'restore'])->whereNumber('product')->name('products.restore');
    Route::patch('/produk/{product}/tolak', [AdminProductModerationController::class, 'reject'])->whereNumber('product')->name('products.reject');
    Route::patch('/produk/{product}/buka-kembali', [AdminProductModerationController::class, 'reopen'])->whereNumber('product')->name('products.reopen');
    Route::get('/penjual', [AdminSellerModerationController::class, 'index'])->name('sellers.index');
    Route::get('/penjual/{seller}', [AdminSellerModerationController::class, 'show'])->whereNumber('seller')->name('sellers.show');
    Route::patch('/penjual/{seller}/tangguhkan', [AdminSellerModerationController::class, 'suspend'])->whereNumber('seller')->name('sellers.suspend');
    Route::patch('/penjual/{seller}/pulihkan', [AdminSellerModerationController::class, 'restore'])->whereNumber('seller')->name('sellers.restore');
    Route::patch('/penjual/{seller}/cabut-verifikasi', AdminMerchantRevocationController::class)->whereNumber('seller')->name('sellers.revoke-verification');
    Route::get('/pengguna', [AdminUserModerationController::class, 'index'])->name('users.index');
    Route::get('/pengguna/{user}', [AdminUserModerationController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::patch('/pengguna/{user}/tangguhkan', [AdminUserModerationController::class, 'suspend'])->whereNumber('user')->name('users.suspend');
    Route::patch('/pengguna/{user}/pulihkan', [AdminUserModerationController::class, 'restore'])->whereNumber('user')->name('users.restore');
    Route::patch('/pengguna/{user}/blokir', [AdminUserModerationController::class, 'block'])->whereNumber('user')->name('users.block');
    Route::patch('/pengguna/{user}/buka-blokir', [AdminUserModerationController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
    Route::get('/banding', [AdminModerationAppealController::class, 'index'])->name('appeals.index');
    Route::get('/banding/{appeal}', [AdminModerationAppealController::class, 'show'])->whereNumber('appeal')->name('appeals.show');
    Route::post('/tindakan/{action}/banding-akun', [AdminModerationAppealController::class, 'storeAccount'])->whereNumber('action')->name('appeals.store-account');
    Route::patch('/banding/{appeal}/mulai', [AdminModerationAppealController::class, 'claim'])->whereNumber('appeal')->name('appeals.claim');
    Route::patch('/banding/{appeal}/pertahankan', [AdminModerationAppealController::class, 'uphold'])->whereNumber('appeal')->name('appeals.uphold');
    Route::patch('/banding/{appeal}/batalkan', [AdminModerationAppealController::class, 'overturn'])->whereNumber('appeal')->name('appeals.overturn');
    Route::get('/verifikasi', [AdminMerchantVerificationController::class, 'index'])
        ->name('verifications.index');
    Route::get('/verifikasi/bukti/{evidence}', [AdminMerchantVerificationController::class, 'evidence'])
        ->whereNumber('evidence')->name('verifications.evidence');
    Route::get('/verifikasi/{verificationRequest}', [AdminMerchantVerificationController::class, 'show'])
        ->whereNumber('verificationRequest')->name('verifications.show');
    Route::patch('/verifikasi/{verificationRequest}/mulai', [AdminMerchantVerificationController::class, 'start'])
        ->whereNumber('verificationRequest')->name('verifications.start');
    Route::patch('/verifikasi/{verificationRequest}/setujui', [AdminMerchantVerificationController::class, 'approve'])
        ->whereNumber('verificationRequest')->name('verifications.approve');
    Route::patch('/verifikasi/{verificationRequest}/minta-perbaikan', [AdminMerchantVerificationController::class, 'requestRevision'])
        ->whereNumber('verificationRequest')->name('verifications.request-revision');
    Route::patch('/verifikasi/{verificationRequest}/tolak', [AdminMerchantVerificationController::class, 'reject'])
        ->whereNumber('verificationRequest')->name('verifications.reject');
    Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/bukti/{evidence}', [AdminReportController::class, 'evidence'])
        ->whereNumber('evidence')->name('reports.evidence');
    Route::get('/laporan/{report}', [AdminReportController::class, 'show'])
        ->whereNumber('report')->name('reports.show');
    Route::patch('/laporan/{report}/mulai', [AdminReportController::class, 'claim'])
        ->whereNumber('report')->name('reports.claim');
    Route::patch('/laporan/{report}/selesaikan', [AdminReportController::class, 'resolve'])
        ->whereNumber('report')->name('reports.resolve');
    Route::patch('/laporan/{report}/tolak', [AdminReportController::class, 'reject'])
        ->whereNumber('report')->name('reports.reject');
    Route::patch('/laporan/{report}/tangguhkan-produk', [AdminReportController::class, 'suspendProduct'])
        ->whereNumber('report')->name('reports.suspend-product');
    Route::patch('/laporan/{report}/pulihkan-produk', [AdminReportController::class, 'restoreProduct'])
        ->whereNumber('report')->name('reports.restore-product');
});
