@props(['id' => null])

<p @if ($id) id="{{ $id }}" @endif {{ $attributes->class('mt-1 text-sm text-muted') }}>{{ $slot }}</p>
