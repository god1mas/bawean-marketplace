@props(['as' => 'div'])

<{{ $as }} {{ $attributes->class('rounded-md border border-border bg-white') }}>{{ $slot }}</{{ $as }}>
