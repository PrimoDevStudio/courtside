<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ isset($title) ? $title.' - ' : '' }}{{ config('app.name') }} admin</title>
    @include('partials.head')
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
    @include('partials.header')
    <div class="border-b border-line bg-white/60">
        <nav class="shell flex gap-6 overflow-x-auto text-[14.5px]" aria-label="Admin">
            @foreach ([['admin.schedule', 'Schedule'], ['admin.members', 'Members'], ['admin.facilities', 'Facilities'], ['admin.settings', 'Settings']] as [$route, $label])
                <a href="{{ route($route) }}" wire:navigate @class(['py-3.5 border-b-2 -mb-px whitespace-nowrap', 'border-club text-ink font-medium' => request()->routeIs($route), 'border-transparent text-muted hover:text-ink' => ! request()->routeIs($route)])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <main class="flex-1 pb-24 md:pb-0">{{ $slot }}</main>
    <div class="hidden md:block">@include('partials.footer')</div>
    @include('partials.bottom-nav')
    @livewireScripts
</body>
</html>
