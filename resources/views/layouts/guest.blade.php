<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Log in' }} · {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page">
    <main class="min-h-screen flex items-center justify-center p-5">
        <div class="w-full max-w-sm card p-7 flex flex-col gap-5">
            <div>
                <div class="font-display font-bold text-xl text-club inline-flex items-center gap-2"><img src="/favicon.svg" alt="" class="w-8 h-8">{{ config('app.name') }}</div>
                <div class="text-sm text-muted mt-1">{{ config('courtside.site_name') }}</div>
            </div>
            @if (session('status'))
                <p class="notice" role="status">{{ session('status') }}</p>
            @endif
            @yield('content')
        </div>
    </main>
</body>
</html>
