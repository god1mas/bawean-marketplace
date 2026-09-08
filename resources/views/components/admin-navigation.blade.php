<nav {{ $attributes->class('flex flex-wrap gap-2 border-b border-border pb-3') }} aria-label="Navigasi administrasi">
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
</nav>
