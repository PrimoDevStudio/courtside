@extends('layouts.guest')

@section('content')
<form method="POST" action="{{ url('/login') }}" class="flex flex-col gap-4">
    <div>
        <h1 class="text-[30px]">Resident login</h1>
        <p class="text-sm text-muted mt-1.5">Book lanes and courts, and see everything you have booked.</p>
    </div>
    @csrf
    @if (config('app.demo'))
        <div class="flex flex-col gap-2">
            <a href="{{ route('demo', 'member') }}" class="btn-primary">Enter as a resident</a>
            <a href="{{ route('demo', 'admin') }}" class="btn">Enter as the estate office</a>
            <p class="text-[13px] text-muted text-center mt-1">Public demo, no sign-up. Data resets every night.</p>
        </div>
        <div class="flex items-center gap-3 text-[13px] text-faint"><span class="flex-1 border-t border-line"></span>or log in<span class="flex-1 border-t border-line"></span></div>
    @endif
    <div class="flex flex-col gap-1.5">
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" autocomplete="email" required @unless (config('app.demo')) autofocus @endunless @if (config('app.demo')) placeholder="member@example.com" @endif>
    </div>
    <div class="flex flex-col gap-1.5">
        <label for="password" class="label">Password</label>
        <input id="password" name="password" type="password" class="input" autocomplete="current-password" required @if (config('app.demo')) placeholder="password" @endif>
    </div>
    @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="size-4 accent-club"> Keep me logged in</label>
    <button type="submit" class="btn-primary">Log in</button>
    <a href="{{ route('password.request') }}" class="text-sm text-muted text-center underline underline-offset-2">Forgot or never set a password?</a>
</form>
@endsection
