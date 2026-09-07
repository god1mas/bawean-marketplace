<nav aria-label="Navigasi utama bawah" class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-border bg-white md:hidden">
    <div class="mx-auto grid min-h-16 max-w-md grid-cols-5 px-1">
        <a href="{{ route('home') }}" @class([
            'relative flex min-h-14 flex-col items-center justify-center gap-1 px-3 text-xs font-semibold',
            'text-primary-700' => request()->routeIs('home'),
            'text-muted hover:text-primary-800' => ! request()->routeIs('home'),
        ]) @if (request()->routeIs('home')) aria-current="page" @endif>
            @if (request()->routeIs('home'))
                <span aria-hidden="true" class="absolute inset-x-1/2 top-0 h-0.5 w-8 -translate-x-1/2 bg-primary-700"></span>
            @endif
            <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 11 9-8 9 8" />
                <path d="M5 10v10h14V10M9 20v-6h6v6" />
            </svg>
            <span>Beranda</span>
            @if (request()->routeIs('home'))
                <span class="sr-only">Halaman saat ini</span>
            @endif
        </a>

        <a href="{{ route('marketplace.umkm') }}" @class([
            'relative flex min-h-14 flex-col items-center justify-center gap-1 px-1 text-xs font-semibold',
            'text-primary-700' => request()->routeIs('marketplace.umkm'),
            'text-muted hover:text-primary-800' => ! request()->routeIs('marketplace.umkm'),
        ]) @if (request()->routeIs('marketplace.umkm')) aria-current="page" @endif>
            @if (request()->routeIs('marketplace.umkm'))
                <span aria-hidden="true" class="absolute inset-x-1/2 top-0 h-0.5 w-8 -translate-x-1/2 bg-primary-700"></span>
            @endif
            <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 10h16v10H4zM3 10l2-6h14l2 6M8 14v6M16 14v6" />
            </svg>
            <span>UMKM</span>
            @if (request()->routeIs('marketplace.umkm'))
                <span class="sr-only">Halaman saat ini</span>
            @endif
        </a>

        <a href="{{ route('marketplace.pasar') }}" @class([
            'relative flex min-h-14 flex-col items-center justify-center gap-1 px-1 text-xs font-semibold',
            'text-primary-700' => request()->routeIs('marketplace.pasar'),
            'text-muted hover:text-primary-800' => ! request()->routeIs('marketplace.pasar'),
        ]) @if (request()->routeIs('marketplace.pasar')) aria-current="page" @endif>
            @if (request()->routeIs('marketplace.pasar'))
                <span aria-hidden="true" class="absolute inset-x-1/2 top-0 h-0.5 w-8 -translate-x-1/2 bg-primary-700"></span>
            @endif
            <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18M5 6l1 14h12l1-14M9 10v6M15 10v6" />
            </svg>
            <span>Pasar</span>
            @if (request()->routeIs('marketplace.pasar'))
                <span class="sr-only">Halaman saat ini</span>
            @endif
        </a>

        <a href="{{ route('marketplace.search') }}" @class([
            'relative flex min-h-14 flex-col items-center justify-center gap-1 px-1 text-xs font-semibold',
            'text-primary-700' => request()->routeIs('marketplace.search'),
            'text-muted hover:text-primary-800' => ! request()->routeIs('marketplace.search'),
        ]) @if (request()->routeIs('marketplace.search')) aria-current="page" @endif>
            @if (request()->routeIs('marketplace.search'))
                <span aria-hidden="true" class="absolute inset-x-1/2 top-0 h-0.5 w-8 -translate-x-1/2 bg-primary-700"></span>
            @endif
            <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" />
            </svg>
            <span>Cari</span>
            @if (request()->routeIs('marketplace.search'))
                <span class="sr-only">Halaman saat ini</span>
            @endif
        </a>

        @auth
            <button type="button" class="flex min-h-14 flex-col items-center justify-center gap-1 px-3 text-xs font-semibold text-muted hover:text-primary-800"
                x-on:click="$dispatch('toggle-account-menu', { trigger: $el })" aria-controls="mobile-account-actions"
                x-bind:aria-expanded="accountMenuOpen.toString()">
                <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
                <span>Akun</span>
            </button>
        @else
            <a href="{{ route('login') }}" @class([
                'relative flex min-h-14 flex-col items-center justify-center gap-1 px-3 text-xs font-semibold',
                'text-primary-700' => request()->routeIs('login'),
                'text-muted hover:text-primary-800' => ! request()->routeIs('login'),
            ]) @if (request()->routeIs('login')) aria-current="page" @endif>
                @if (request()->routeIs('login'))
                    <span aria-hidden="true" class="absolute inset-x-1/2 top-0 h-0.5 w-8 -translate-x-1/2 bg-primary-700"></span>
                @endif
                <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
                <span>Masuk</span>
                @if (request()->routeIs('login'))
                    <span class="sr-only">Halaman saat ini</span>
                @endif
            </a>
        @endauth
    </div>
</nav>
