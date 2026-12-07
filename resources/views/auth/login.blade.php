@extends('layouts.guest')

@section('content')
<form method="POST" action="{{ url('/login') }}" class="flex flex-col gap-4">
    <div>
        <h1 class="text-[30px]">Resident login</h1>
        <p class="text-sm text-muted mt-1.5">Book lanes and courts, and see everything you have booked.</p>
    </div>
    @csrf
    @if (config('app.demo'))
        <div class="notice">
            <p class="font-semibold">This is a public demo. Data resets every night.</p>
            <p class="mt-1">Admin: <span class="font-mono">admin@example.com</span>, member: <span class="font-mono">member@example.com</span>. Password <span class="font-mono">password</span> for both.</p>
        </div>
    @endif
    <div class="flex flex-col gap-1.5">
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" autocomplete="email" required autofocus>
    </div>
    <div class="flex flex-col gap-1.5">
        <label for="password" class="label">Password</label>
        <input id="password" name="password" type="password" class="input" autocomplete="current-password" required>
    </div>
    @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="size-4 accent-club"> Keep me logged in</label>
    <button type="submit" class="btn-primary">Log in</button>
    <a href="{{ route('password.request') }}" class="text-sm text-muted text-center underline underline-offset-2">Forgot or never set a password?</a>
</form>
@endsection
