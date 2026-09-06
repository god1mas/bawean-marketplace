@props(['label' => 'Memuat produk…'])

<x-ui.surface as="article" role="status" aria-label="{{ $label }}" {{ $attributes->class('h-full min-w-0 overflow-hidden') }}>
    <span class="sr-only">{{ $label }}</span>
    <div aria-hidden="true" class="animate-pulse motion-reduce:animate-none">
        <div class="aspect-4/3 bg-surface"></div>
        <div class="space-y-3 p-3 md:p-4">
            <div class="h-4 w-3/4 rounded-sm bg-border"></div>
            <div class="h-5 w-1/2 rounded-sm bg-primary-100"></div>
            <div class="h-4 w-2/3 rounded-sm bg-border"></div>
        </div>
    </div>
</x-ui.surface>
