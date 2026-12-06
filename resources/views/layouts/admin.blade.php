<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' - ' : '' }}{{ config('app.name') }} admin</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-page">
    <div class="min-h-screen flex flex-wrap">
        <nav class="flex-[1_1_220px] max-w-[240px] min-w-[200px] bg-white border-r border-line px-3.5 py-5 flex flex-col gap-1 max-md:max-w-none max-md:flex-row max-md:flex-wrap max-md:border-r-0 max-md:border-b" aria-label="Admin">
            <a href="{{ route('admin.schedule') }}" class="font-display font-bold text-lg text-club px-2.5 pb-4 max-md:pb-0 max-md:pr-6 inline-flex items-center gap-2"><img src="/favicon.svg" alt="" class="w-7 h-7">{{ config('app.name') }}</a>
            @foreach ([['admin.schedule', 'Schedule'], ['admin.members', 'Members'], ['admin.rules', 'Booking rules']] as [$route, $label])
                <a href="{{ route($route) }}" wire:navigate @class(['px-2.5 py-2.5 rounded-lg', 'bg-club-soft text-club font-semibold' => request()->routeIs($route), 'hover:bg-fill' => ! request()->routeIs($route)])>{{ $label }}</a>
            @endforeach
            <a href="{{ route('book') }}" class="px-2.5 py-2.5 rounded-lg hover:bg-fill">Member view</a>
            <div class="flex-1"></div>
            <span class="px-2.5 py-2 text-sm text-muted max-md:hidden">{{ config('courtside.site_name') }}</span>
            <form method="POST" action="{{ route('logout') }}" class="max-md:ml-auto">
                @csrf
                <button type="submit" class="px-2.5 py-2 text-sm text-muted hover:text-ink">Log out</button>
            </form>
        </nav>
        <main class="flex-[999_1_560px] min-w-0">{{ $slot }}</main>
    </div>
    @livewireScripts
</body>
</html>
