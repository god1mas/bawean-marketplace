@props([
    'title' => null,
    'description' => null,
    'robots' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($robots)
        <meta name="robots" content="{{ $robots }}">
    @endif
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    <title>{{ $title ? $title.' — '.config('app.name') : config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ accountMenuOpen: false, accountMenuTrigger: null }"
    x-on:toggle-account-menu.window="accountMenuTrigger = $event.detail.trigger; accountMenuOpen = ! accountMenuOpen; if (accountMenuOpen) $nextTick(() => $refs.mobileAccount?.focus())"
    x-on:keydown.escape.window="if (accountMenuOpen) { accountMenuOpen = false; $nextTick(() => accountMenuTrigger?.focus()) }">
    <div class="app-with-mobile-nav flex min-h-screen flex-col">
        @isset($header)
            {{ $header }}
        @else
            <x-app-header />
        @endisset

        <main id="main-content" class="flex-1 py-8 md:py-12">
            <x-container>
                @isset($flash)
                    {{ $flash }}
                @elseif (session('status'))
                    <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
                @endisset

                {{ $slot }}
            </x-container>
        </main>

        <footer class="border-t border-border bg-surface py-6">
            <x-container class="flex flex-col gap-2 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
                <p class="font-semibold text-ink">Bawean Marketplace</p>
                <p>&copy; {{ now()->year }} Bawean Marketplace</p>
            </x-container>
        </footer>
    </div>
    <x-mobile-bottom-nav />
</body>
</html>
