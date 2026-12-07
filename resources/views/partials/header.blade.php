@php
    $user = auth()->user();
    $links = [['home', 'Home'], ['book', 'Book'], ['bookings', 'My bookings']];
    if ($user->isAdmin()) $links[] = ['admin.schedule', 'Admin'];
    $isActive = fn ($r) => $r === 'admin.schedule' ? request()->routeIs('admin.*') : request()->routeIs($r);
@endphp
<header class="bg-white border-b border-line">
    <div class="shell flex items-center justify-between gap-6 py-4">
        @include('partials.brand')
        <nav class="hidden md:flex items-center gap-1.5" aria-label="Main">
            @foreach ($links as [$route, $label])
                <a href="{{ route($route) }}" @class(['h-10 px-4 inline-flex items-center rounded-[3px] border text-[14.5px] transition-colors', 'bg-ink border-ink text-white' => $isActive($route), 'border-line hover:border-[#cfc7b8]' => ! $isActive($route)])>{{ $label }}</a>
            @endforeach
            @if (config('app.demo'))
                <a href="{{ route('demo', $user->isAdmin() ? 'member' : 'admin') }}" class="ml-3 text-[14px] text-muted hover:text-ink">View as {{ $user->isAdmin() ? 'a resident' : 'the estate office' }}</a>
            @else
                <form method="POST" action="{{ route('logout') }}" class="ml-3">
                    @csrf
                    <button type="submit" class="text-[14px] text-muted hover:text-ink">Log out</button>
                </form>
            @endif
        </nav>
        <div class="md:hidden text-right text-[13px] leading-snug text-muted">
            <div class="text-ink font-medium">{{ $user->name }}</div>
            @if ($user->unit)<div>Unit {{ $user->unit->name }}</div>@endif
        </div>
    </div>
</header>
