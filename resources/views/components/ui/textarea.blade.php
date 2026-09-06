@props(['id', 'name' => null, 'value' => '', 'invalid' => false])

<textarea id="{{ $id }}" name="{{ $name ?? $id }}" aria-invalid="{{ $invalid ? 'true' : 'false' }}"
    {{ $attributes->class('ui-control min-h-28 resize-y') }}>{{ $value }}</textarea>
