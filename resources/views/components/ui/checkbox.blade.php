@props(['id', 'name' => null, 'value' => '1', 'checked' => false, 'invalid' => false])

<input id="{{ $id }}" name="{{ $name ?? $id }}" type="checkbox" value="{{ $value }}" @checked($checked)
    aria-invalid="{{ $invalid ? 'true' : 'false' }}"
    {{ $attributes->class('size-5 shrink-0 rounded-sm border-border accent-primary-700 disabled:opacity-60') }}>
