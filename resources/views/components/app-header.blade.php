<header class="sticky top-0 z-40 border-b border-border bg-white">
    <a href="#main-content" class="sr-only z-50 bg-white px-4 py-3 font-semibold text-primary-700 focus:not-sr-only focus:absolute focus:left-4 focus:top-2">
        Lewati ke konten utama
    </a>

    <x-container class="flex min-h-16 items-center justify-between gap-3 md:min-h-18">
        <a href="{{ route('home') }}" class="inline-flex min-h-11 min-w-0 items-center font-bold text-primary-800">
            <span class="truncate">Bawean Marketplace</span>
        </a>

        <nav aria-label="Navigasi utama" class="hidden items-center gap-1 md:flex">
            <a href="{{ route('home') }}" @class([
                'inline-flex min-h-11 items-center whitespace-nowrap rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
                'bg-primary-50 text-primary-800' => request()->routeIs('home'),
                'text-muted' => ! request()->routeIs('home'),
            ]) @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('marketplace.umkm') }}" @class([
                'inline-flex min-h-11 items-center whitespace-nowrap rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
                'bg-primary-50 text-primary-800' => request()->routeIs('marketplace.umkm'),
                'text-muted' => ! request()->routeIs('marketplace.umkm'),
            ]) @if (request()->routeIs('marketplace.umkm')) aria-current="page" @endif>UMKM</a>
            <a href="{{ route('marketplace.pasar') }}" @class([
                'inline-flex min-h-11 items-center whitespace-nowrap rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
                'bg-primary-50 text-primary-800' => request()->routeIs('marketplace.pasar'),
                'text-muted' => ! request()->routeIs('marketplace.pasar'),
            ]) @if (request()->routeIs('marketplace.pasar')) aria-current="page" @endif>Pasar Bawean</a>
            <a href="{{ route('marketplace.search') }}" @class([
                'inline-flex min-h-11 items-center whitespace-nowrap rounded-sm px-3 text-sm font-semibold hover:bg-primary-50 hover:text-primary-800',
                'bg-primary-50 text-primary-800' => request()->routeIs('marketplace.search'),
                'text-muted' => ! request()->routeIs('marketplace.search'),
            ]) @if (request()->routeIs('marketplace.search')) aria-current="page" @endif>Cari</a>
        </nav>

        <div class="hidden items-center gap-2 md:flex">
            @auth
                @can('access-admin')
                    <x-ui.action-link href="{{ route('admin.verifications.index') }}" variant="ghost">Verifikasi</x-ui.action-link>
                    <x-ui.action-link href="{{ route('admin.reports.index') }}" variant="ghost">Kelola laporan</x-ui.action-link>
                @endcan
                <x-ui.action-link href="{{ route('favorites.index') }}" variant="ghost">Favorit</x-ui.action-link>
                <x-ui.action-link href="{{ route('reports.index') }}" variant="ghost">Laporan</x-ui.action-link>
                <x-ui.action-link href="{{ route('seller.profile.create') }}" variant="ghost">Jual</x-ui.action-link>
                <span class="hidden max-w-40 truncate px-2 text-sm text-muted xl:block" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="ghost">Keluar</x-ui.button>
                </form>
            @else
                <x-ui.action-link href="{{ route('login') }}" variant="ghost">Masuk</x-ui.action-link>
                <x-ui.action-link href="{{ route('register') }}" variant="primary">Daftar</x-ui.action-link>
            @endauth
        </div>

        @auth
            <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-sm text-primary-800 hover:bg-primary-50 md:hidden"
                aria-controls="mobile-account-actions" x-bind:aria-expanded="accountMenuOpen.toString()"
                x-bind:aria-label="accountMenuOpen ? 'Tutup menu akun' : 'Buka menu akun'"
                x-on:click="$dispatch('toggle-account-menu', { trigger: $el })">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
            </button>
        @endauth
    </x-container>

    @auth
        <div id="mobile-account-actions" x-ref="mobileAccount" tabindex="-1" x-cloak x-show="accountMenuOpen"
            x-on:click.outside="accountMenuOpen = false" class="border-t border-border bg-white focus:outline-none md:hidden">
            <x-container class="py-3">
                <div>
                    <p class="truncate px-3 pb-2 text-sm text-muted">{{ auth()->user()->name }}</p>
                    @can('access-admin')
                        <x-ui.action-link href="{{ route('admin.verifications.index') }}" variant="ghost" class="w-full justify-start">Verifikasi merchant</x-ui.action-link>
                        <x-ui.action-link href="{{ route('admin.reports.index') }}" variant="ghost" class="w-full justify-start">Kelola laporan</x-ui.action-link>
                    @endcan
                    <x-ui.action-link href="{{ route('favorites.index') }}" variant="ghost" class="w-full justify-start">Favorit</x-ui.action-link>
                    <x-ui.action-link href="{{ route('reports.index') }}" variant="ghost" class="w-full justify-start">Laporan Saya</x-ui.action-link>
                    <x-ui.action-link href="{{ route('seller.profile.create') }}" variant="ghost" class="w-full justify-start">Jual</x-ui.action-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="ghost" class="w-full justify-start">Keluar</x-ui.button>
                    </form>
                </div>
            </x-container>
        </div>
    @endauth
</header>
