<nav {{ $attributes->class('flex flex-wrap gap-2 border-b border-border pb-3') }} aria-label="Navigasi administrasi">
    <a href="{{ route('admin.dashboard') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.dashboard'),
        'text-muted' => ! request()->routeIs('admin.dashboard'),
    ]) @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
    <a href="{{ route('admin.verifications.index') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.verifications.*'),
        'text-muted' => ! request()->routeIs('admin.verifications.*'),
    ]) @if (request()->routeIs('admin.verifications.*')) aria-current="page" @endif>Verifikasi merchant</a>
    <a href="{{ route('admin.reports.index') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.reports.*'),
        'text-muted' => ! request()->routeIs('admin.reports.*'),
    ]) @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>Laporan</a>
    <a href="{{ route('admin.products.index') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.products.*'),
        'text-muted' => ! request()->routeIs('admin.products.*'),
    ]) @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>Moderasi produk</a>
    <a href="{{ route('admin.sellers.index') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.sellers.*'),
        'text-muted' => ! request()->routeIs('admin.sellers.*'),
    ]) @if (request()->routeIs('admin.sellers.*')) aria-current="page" @endif>Penjual</a>
    <a href="{{ route('admin.users.index') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.users.*'),
        'text-muted' => ! request()->routeIs('admin.users.*'),
    ]) @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>Pengguna</a>
    <a href="{{ route('admin.appeals.index') }}" @class([
        'inline-flex min-h-11 items-center rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
        'bg-primary-50 text-primary-800' => request()->routeIs('admin.appeals.*'),
        'text-muted' => ! request()->routeIs('admin.appeals.*'),
    ]) @if (request()->routeIs('admin.appeals.*')) aria-current="page" @endif>Banding</a>
</nav>
