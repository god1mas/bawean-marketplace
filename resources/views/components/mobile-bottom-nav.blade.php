<nav aria-label="Navigasi utama bawah" class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-border bg-white md:hidden">
    <div class="mx-auto grid min-h-16 max-w-md grid-cols-2 px-4">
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
