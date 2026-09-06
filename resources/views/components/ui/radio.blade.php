@props(['id', 'name', 'value', 'checked' => false, 'invalid' => false])

<input id="{{ $id }}" name="{{ $name }}" type="radio" value="{{ $value }}" @checked($checked)
    aria-invalid="{{ $invalid ? 'true' : 'false' }}"
    {{ $attributes->class('size-5 shrink-0 border-border accent-primary-700 disabled:opacity-60') }}>
