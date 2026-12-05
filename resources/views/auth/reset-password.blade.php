@extends('layouts.guest', ['title' => 'Set password'])

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="flex flex-col gap-1.5">
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="input" required>
    </div>
    <div class="flex flex-col gap-1.5">
        <label for="password" class="label">New password</label>
        <input id="password" name="password" type="password" class="input" autocomplete="new-password" required>
        <span class="text-xs text-muted">At least 10 characters.</span>
    </div>
    <div class="flex flex-col gap-1.5">
        <label for="password_confirmation" class="label">Repeat password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required>
    </div>
    @if ($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
    <button type="submit" class="btn-primary">Set password</button>
</form>
@endsection
