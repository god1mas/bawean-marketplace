@props(['id' => null, 'messages' => []])

@if ($messages)
    <p @if ($id) id="{{ $id }}" @endif role="alert" {{ $attributes->class('mt-1 text-sm text-danger') }}>{{ $messages[0] }}</p>
@endif
