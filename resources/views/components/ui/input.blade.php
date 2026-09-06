@props(['id', 'name' => null, 'type' => 'text', 'invalid' => false])

<input id="{{ $id }}" name="{{ $name ?? $id }}" type="{{ $type }}" aria-invalid="{{ $invalid ? 'true' : 'false' }}"
    {{ $attributes->class('ui-control') }}>
