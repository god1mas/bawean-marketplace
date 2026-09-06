@props(['bag', 'title' => 'Periksa kembali isian Anda'])

@if ($bag->any())
    <x-ui.alert variant="error" :title="$title" tabindex="-1" x-data x-init="$el.focus()" {{ $attributes }}>
        <ul class="list-disc space-y-1 pl-5">
            @foreach ($bag->messages() as $field => $messages)
                <li><a href="#{{ $field }}" class="text-danger underline">{{ $messages[0] }}</a></li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif
