@props([
    'name',
    'location' => null,
    'verified' => false,
    'rating' => null,
    'ratingCount' => null,
    'href' => null,
    'as' => 'span',
])

<div {{ $attributes->class('min-w-0') }}>
    <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
        @if ($href)
            <a href="{{ $href }}" class="min-w-0 break-words font-semibold text-ink hover:text-primary-800 hover:underline">{{ $name }}</a>
        @else
            <{{ $as }} class="min-w-0 break-words font-semibold text-ink">{{ $name }}</{{ $as }}>
        @endif

        @if ($verified)
            <x-ui.badge variant="success">
                <svg aria-hidden="true" class="mr-1 size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3 14.1 5.1 17 5.5l.5 2.9 2.1 2.1-1.4 2.6.5 2.9-2.6 1.4L14 19.5 12 21l-2-1.5-2.1-2.1L5.3 16l.5-2.9-1.4-2.6 2.1-2.1L7 5.5l2.9-.4Z" /><path d="m9 12 2 2 4-4" />
                </svg>
                Merchant terverifikasi
            </x-ui.badge>
        @endif
    </div>

    @if ($location !== null || $rating !== null)
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
            @if ($location !== null)
                <x-location :name="$location" />
            @endif
            @if ($rating !== null)
                <x-rating :value="$rating" :count="$ratingCount" />
            @endif
        </div>
    @endif
</div>
