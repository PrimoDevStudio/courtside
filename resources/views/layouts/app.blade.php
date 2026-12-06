<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-white">
    <div class="mx-auto min-h-screen max-w-md flex flex-col">
        <header class="flex items-center justify-between px-5 pt-5 pb-3">
            <a href="{{ route('book') }}" class="font-display text-lg font-bold text-club inline-flex items-center gap-2"><img src="/favicon.svg" alt="" class="w-7 h-7">{{ config('app.name') }}</a>
            <div class="flex items-center gap-3 text-sm text-muted">
                <span>{{ auth()->user()->unit?->name ? 'Unit '.auth()->user()->unit->name : auth()->user()->name }}</span>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.schedule') }}" class="underline underline-offset-2">Admin</a>
                @endif
            </div>
        </header>

        <main class="flex-1">{{ $slot }}</main>

        <nav class="sticky bottom-0 grid grid-cols-3 border-t border-line bg-white text-sm" aria-label="Main">
            <a href="{{ route('book') }}" @class(['py-3.5 text-center', 'font-semibold text-club' => request()->routeIs('book'), 'text-muted' => ! request()->routeIs('book')])>Book</a>
            <a href="{{ route('bookings') }}" @class(['py-3.5 text-center', 'font-semibold text-club' => request()->routeIs('bookings'), 'text-muted' => ! request()->routeIs('bookings')])>My bookings</a>
            <form method="POST" action="{{ route('logout') }}" class="contents">
                @csrf
                <button type="submit" class="py-3.5 text-center text-muted">Log out</button>
            </form>
        </nav>
    </div>
    @livewireScripts
</body>
</html>
