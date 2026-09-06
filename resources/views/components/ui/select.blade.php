@props(['id', 'name' => null, 'invalid' => false])

<select id="{{ $id }}" name="{{ $name ?? $id }}" aria-invalid="{{ $invalid ? 'true' : 'false' }}"
    {{ $attributes->class('ui-control') }}>
    {{ $slot }}
</select>
