<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ isset($title) ? $title.' - ' : '' }}{{ config('app.name') }}</title>
    @include('partials.head')
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
    @include('partials.header')
    <main class="flex-1 pb-24 md:pb-0">{{ $slot }}</main>
    <div class="hidden md:block">@include('partials.footer')</div>
    @include('partials.bottom-nav')
    @livewireScripts
</body>
</html>
