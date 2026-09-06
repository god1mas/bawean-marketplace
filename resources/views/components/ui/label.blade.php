@props(['for', 'required' => false])

<label for="{{ $for }}" {{ $attributes->class('mb-2 block text-sm font-semibold text-ink') }}>
    {{ $slot }}
    @if ($required)
        <span class="text-danger" aria-hidden="true">*</span><span class="sr-only"> (wajib)</span>
    @endif
</label>
