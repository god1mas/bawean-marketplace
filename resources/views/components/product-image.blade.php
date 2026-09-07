@props(['src' => null, 'alt' => '', 'href' => null, 'layout' => 'card'])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class([
        'flex items-center justify-center overflow-hidden bg-surface text-muted',
        'aspect-4/3 w-32 shrink-0 sm:w-44' => $layout === 'row',
        'aspect-4/3 w-full' => $layout !== 'row',
    ]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" class="size-full object-cover" loading="lazy" decoding="async"
            x-on:error="$el.hidden = true; $el.nextElementSibling.hidden = false">
        <span hidden class="flex flex-col items-center gap-2 px-3 text-center text-xs">
            <svg aria-hidden="true" class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m7.5 4.3 9 5.2v10.4l-9-5.2Z" /><path d="m16.5 9.5 4-2.3v10.4l-4 2.3M7.5 4.3l4-2.3 9 5.2M11.5 6.6l5-2.9" />
            </svg>
            <span>Foto tidak dapat ditampilkan</span>
        </span>
    @else
        <span class="flex flex-col items-center gap-2 px-3 text-center text-xs">
            <svg aria-hidden="true" class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m7.5 4.3 9 5.2v10.4l-9-5.2Z" /><path d="m16.5 9.5 4-2.3v10.4l-4 2.3M7.5 4.3l4-2.3 9 5.2M11.5 6.6l5-2.9" />
            </svg>
            <span>Foto belum tersedia</span>
        </span>
    @endif
</{{ $tag }}>
