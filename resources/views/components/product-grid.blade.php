@props(['layout' => 'grid'])

<div {{ $attributes->class($layout === 'list'
    ? 'grid grid-cols-1 gap-3 md:gap-4'
    : 'grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-6 lg:grid-cols-4') }}>
    {{ $slot }}
</div>
