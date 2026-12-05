@extends('layouts.guest', ['title' => 'Reset password'])

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
    @csrf
    <p class="text-sm text-muted">Enter the email your club or estate has on file and we'll send a link to set a password.</p>
    <div class="flex flex-col gap-1.5">
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" class="input" required autofocus>
    </div>
    <button type="submit" class="btn-primary">Send link</button>
    <a href="{{ route('login') }}" class="text-sm text-muted text-center underline underline-offset-2">Back to log in</a>
</form>
@endsection
