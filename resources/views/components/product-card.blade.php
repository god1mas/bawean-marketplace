@props([
    'name',
    'price',
    'location',
    'image' => null,
    'imageAlt' => null,
    'href' => null,
    'condition' => null,
    'unavailable' => false,
    'layout' => 'card',
])

<x-ui.surface as="article" {{ $attributes->class([
    'flex h-full min-w-0 overflow-hidden',
    'flex-row items-stretch' => $layout === 'row',
    'flex-col' => $layout !== 'row',
]) }}>
    <x-product-image :src="$image" :alt="$imageAlt ?? $name" :href="$href" :layout="$layout" @class(['opacity-60' => $unavailable]) />

    <div class="flex min-w-0 flex-1 flex-col p-3 md:p-4">
        @if (isset($badge) || $condition || $unavailable)
            <div class="mb-2 flex flex-wrap gap-1">
                {{ $badge ?? '' }}
                @if ($condition)
                    <x-ui.badge>{{ $condition }}</x-ui.badge>
                @endif
                @if ($unavailable)
                    <x-ui.badge variant="warning">Tidak tersedia</x-ui.badge>
                @endif
            </div>
        @endif

        @if ($href)
            <a href="{{ $href }}" class="line-clamp-2 font-semibold leading-6 text-ink hover:text-primary-800 hover:underline">{{ $name }}</a>
        @else
            <h3 class="line-clamp-2 font-semibold leading-6 text-ink">{{ $name }}</h3>
        @endif

        <p class="mt-1 text-lg font-bold leading-6 text-primary-800 tabular-nums">{{ $price }}</p>

        @isset($seller)
            <div class="mt-3 border-t border-border pt-3">{{ $seller }}</div>
        @endisset

        <x-location :name="$location" class="mt-2" />

        @isset($rating)
            <div class="mt-2">{{ $rating }}</div>
        @endisset

        @isset($actions)
            <div class="mt-auto pt-3">{{ $actions }}</div>
        @endisset
    </div>
</x-ui.surface>
