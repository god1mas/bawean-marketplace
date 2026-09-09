<form method="POST" action="{{ $action }}" class="mt-5 space-y-3 border-t border-border pt-5" onsubmit="return confirm(@js($confirmation))">
    @csrf
    @method('PATCH')
    <x-ui.label for="{{ $id }}_reason" required>Alasan kebijakan</x-ui.label>
    <x-ui.select id="{{ $id }}_reason" name="reason_code" required>
        <option value="">Pilih alasan</option>
        @foreach($reasonCodes as $reason)<option value="{{ $reason->value }}">{{ $reason->label() }}</option>@endforeach
    </x-ui.select>
    <x-ui.label for="{{ $id }}_message" required>Pesan untuk penjual</x-ui.label>
    <x-ui.textarea id="{{ $id }}_message" name="subject_message" required maxlength="600" />
    <x-ui.label for="{{ $id }}_note">Catatan internal</x-ui.label>
    <x-ui.textarea id="{{ $id }}_note" name="note" maxlength="2000" />
    <input type="hidden" name="confirmation" value="1">
    <x-ui.button type="submit" :variant="$variant">{{ $label }}</x-ui.button>
</form>
