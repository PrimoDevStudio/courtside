@php
    $items = [
        ['home', 'Home', '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>'],
        ['book', 'Book', '<rect x="3" y="5" width="18" height="16" rx="1.5"/><path d="M3 10h18M8 3v4M16 3v4M12 13.5v5M9.5 16h5"/>'],
        ['bookings', 'Bookings', '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/>'],
    ];
    if (auth()->user()->isAdmin()) $items[] = ['admin.schedule', 'Admin', '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>'];
@endphp
<nav class="md:hidden fixed inset-x-0 bottom-0 z-30 bg-white border-t border-line pb-[env(safe-area-inset-bottom)]" aria-label="Main">
    <div class="grid" style="grid-template-columns: repeat({{ count($items) + 1 }}, minmax(0, 1fr))">
        @foreach ($items as [$route, $label, $icon])
            @php($on = $route === 'admin.schedule' ? request()->routeIs('admin.*') : request()->routeIs($route))
            <a href="{{ route($route) }}" @class(['flex flex-col items-center gap-1 pt-2.5 pb-2 text-[12px] border-t-2 -mt-px', 'border-club text-ink font-medium' => $on, 'border-transparent text-muted' => ! $on])>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                {{ $label }}
            </a>
        @endforeach
        @if (config('app.demo'))
            <a href="{{ route('demo', auth()->user()->isAdmin() ? 'member' : 'admin') }}" class="flex flex-col items-center gap-1 pt-2.5 pb-2 text-[12px] text-muted border-t-2 border-transparent -mt-px">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3l4 4-4 4M21 7H9M7 21l-4-4 4-4M3 17h12"/></svg>
                {{ auth()->user()->isAdmin() ? 'Resident' : 'Office' }}
            </a>
        @else
        <form method="POST" action="{{ route('logout') }}" class="contents">
                @csrf
                <button type="submit" class="flex flex-col items-center gap-1 pt-2.5 pb-2 text-[12px] text-muted border-t-2 border-transparent -mt-px">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9"/></svg>
                    Log out
                </button>
            </form>
        @endif
    </div>
</nav>
