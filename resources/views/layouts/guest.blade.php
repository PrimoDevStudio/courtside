<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ $title ?? 'Log in' }} - {{ config('app.name') }}</title>
    @include('partials.head')
</head>
<body>
    <main class="min-h-screen flex items-center justify-center p-5">
        <div class="w-full max-w-[420px] flex flex-col gap-6">
            <div class="text-center">
                <div class="font-display text-[40px] font-bold leading-none">{{ config('app.name') }}</div>
                <div class="mt-2 text-[12px] tracking-[0.24em] text-muted">{{ \App\Support\Settings::estateName() }}</div>
            </div>
            <div class="panel p-7 flex flex-col gap-5">
                @if (session('status'))
                    <p class="notice" role="status">{{ session('status') }}</p>
                @endif
                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
