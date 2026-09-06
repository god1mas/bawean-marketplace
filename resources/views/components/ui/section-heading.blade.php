@props(['level' => 2, 'description' => null])

@php
    $level = in_array((int) $level, [1, 2, 3], true) ? (int) $level : 2;
    $tag = 'h'.$level;
    $headingClass = match ($level) {
        1 => 'text-2xl leading-8 md:text-3xl md:leading-10',
        3 => 'text-[1.0625rem] leading-6 md:text-lg md:leading-[1.625rem]',
        default => 'text-xl leading-7 md:text-2xl md:leading-8',
    };
@endphp

<div {{ $attributes }}>
    <{{ $tag }} class="font-bold text-ink {{ $headingClass }}">{{ $slot }}</{{ $tag }}>
    @if ($description)
        <p class="mt-2 text-muted">{{ $description }}</p>
    @endif
</div>
