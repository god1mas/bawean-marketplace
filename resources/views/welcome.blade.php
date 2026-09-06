<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
    <main class="mx-auto max-w-3xl p-4">
        <h1 class="text-2xl font-bold">Bawean Marketplace</h1>
        @if (session('status'))
            <p role="status" class="mt-4">{{ session('status') }}</p>
        @endif
        <p class="mt-4">Halaman sementara. Aplikasi sedang disiapkan.</p>
        @auth
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="min-h-12 rounded-md border border-border px-4 py-2 text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Keluar</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="mt-4 inline-flex min-h-11 items-center text-primary-700 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Masuk</a>
        @endauth
    </main>
</body>
</html>
