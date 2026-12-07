@php
    $when = fn ($b) => ($b->starts_at->isToday() ? 'Today' : ($b->starts_at->isTomorrow() ? 'Tomorrow' : $b->starts_at->format('D j M'))).', '.$b->starts_at->format('H:i').' to '.$b->ends_at->format('H:i');
    $noun = fn ($f) => \Illuminate\Support\Str::plural(strtolower(strtok($f->resources->first()?->name ?? 'court', ' ')), $f->resources->count());
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    $target = max($lastMonth, $sessions, 1);
    $ring = 2 * M_PI * 44;
@endphp
<div class="shell py-8 md:py-12 flex flex-col gap-5">
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div>
            <div class="kicker">Resident portal</div>
            <h1 class="mt-2 text-[40px] md:text-[54px]">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ strtok($user->name, ' ') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex gap-2 w-full sm:w-auto">
            @foreach ($facilities as $f)
                <a href="{{ route('book', ['f' => $f['facility']->id]) }}" class="btn-primary px-2 sm:px-5">Book {{ strtolower($f['facility']->name) }}</a>
            @endforeach
        </div>
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif

    @if ($offers)
        <a href="{{ route('bookings') }}" class="panel border-club-line bg-club-soft px-6 py-4 flex items-center justify-between gap-4">
            <span><span class="font-medium">A {{ $offers === 1 ? 'slot has' : 'few slots have' }} opened up from your waitlist.</span> <span class="text-muted">It is held for you for a short while.</span></span>
            <span class="text-club-dark font-medium whitespace-nowrap">Review &rarr;</span>
        </a>
    @endif

    <div class="grid gap-5 lg:grid-cols-[1.7fr_1fr]">
        <section class="panel p-6 md:p-8 flex flex-col gap-5" aria-label="Your next session">
            @if ($next)
                <div>
                    <div class="kicker">Your next session</div>
                    <h2 class="mt-2 text-[34px]">{{ $next->resource->facility->name }}, {{ $next->resource->name }}</h2>
                    <p class="mt-2 text-muted">{{ $when($next) }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="chip border-club-line text-club-dark bg-club-soft">{{ $next->starts_at->diffForHumans(['parts' => 2, 'join' => true]) }}</span>
                    @if ($next->is_peak)<span class="chip border-line text-muted">Peak slot</span>@endif
                    <span class="chip border-line text-muted">
                        @if ($next->canCancelFreely())
                            Free to cancel until {{ $next->freeCancellationUntil()->isSameDay($next->starts_at) ? $next->freeCancellationUntil()->format('H:i') : $next->freeCancellationUntil()->format('D H:i') }}
                        @else
                            Cancellation window has passed
                        @endif
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:flex gap-2 pt-1">
                    @if ($confirmingCancel)
                        <button type="button" wire:click="cancelNext" class="btn-danger col-span-2">Yes, cancel it</button>
                        <button type="button" wire:click="$set('confirmingCancel', false)" class="btn">Keep it</button>
                    @else
                        <button type="button" wire:click="$set('confirmingCancel', true)" class="btn-accent px-2 sm:px-5">Cancel</button>
                        <a href="{{ route('book', ['f' => $next->resource->facility_id, 'd' => $next->starts_at->toDateString()]) }}" class="btn hidden sm:inline-flex">Book again</a>
                        <a href="{{ route('bookings') }}" class="btn px-2 sm:px-5">View all</a>
                    @endif
                </div>
            @else
                <div>
                    <div class="kicker">Your next session</div>
                    <h2 class="mt-2 text-[34px]">Nothing booked yet</h2>
                    <p class="mt-2 text-muted">Pick a facility below to see what is free today.</p>
                </div>
            @endif
        </section>

        <section class="panel p-6 md:p-8 grid grid-cols-2 gap-6 items-center" aria-label="This month">
            <div class="flex flex-col items-center text-center gap-3">
                <div class="relative size-[112px]">
                <svg viewBox="0 0 100 100" class="absolute inset-0 -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="44" fill="none" stroke="#ece7dd" stroke-width="5"/>
                    <circle cx="50" cy="50" r="44" fill="none" stroke="var(--color-club)" stroke-width="5" stroke-linecap="round"
                        stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - min(1, $sessions / $target)) }}"/>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center font-display text-[36px] font-bold leading-none">{{ $sessions }}</div>
                </div>
                <div>
                    <div class="font-medium">Sessions</div>
                    <div class="text-[13px] text-muted mt-0.5">{{ $lastMonth }} last month</div>
                </div>
            </div>
            <div class="flex flex-col items-center text-center gap-3">
                <div class="relative size-[112px]">
                <svg viewBox="0 0 100 100" class="absolute inset-0 -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="44" fill="none" stroke="#ece7dd" stroke-width="5"/>
                    <circle cx="50" cy="50" r="44" fill="none" stroke="var(--color-ink)" stroke-width="5" stroke-linecap="round"
                        stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - min(1, $minutes / max($lastMinutes, $minutes, 1))) }}"/>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center font-display text-[36px] font-bold leading-none">{{ $hours }}<span class="text-[22px]">h</span>@if ($mins)<span class="text-[22px]"> {{ $mins }}m</span>@endif</div>
                </div>
                <div>
                    <div class="font-medium">Time booked</div>
                    <div class="text-[13px] text-muted mt-0.5">{{ intdiv($lastMinutes, 60) }}h{{ $lastMinutes % 60 ? ' '.($lastMinutes % 60).'m' : '' }} last month</div>
                </div>
            </div>
        </section>
    </div>

    @if ($facilities->isEmpty())
        <section class="panel p-8 text-center text-muted">
            @if ($user->isAdmin())
                No facilities yet. <a href="{{ route('admin.facilities') }}" class="text-ink underline underline-offset-2">Add your pool, courts or rooms</a> to open bookings.
            @else
                The estate office is still setting up facilities. Check back soon.
            @endif
        </section>
    @endif

    <div class="grid gap-5 md:grid-cols-3">
        @foreach ($facilities as $f)
            <a href="{{ route('book', ['f' => $f['facility']->id]) }}" class="panel p-6 flex items-center justify-between gap-4 group hover:border-[#cfc7b8] transition-colors" wire:key="f-{{ $f['facility']->id }}">
                <div>
                    <div class="kicker">{{ $f['facility']->resources->count() }} {{ $noun($f['facility']) }}</div>
                    <h3 class="mt-1.5 text-[28px]">{{ $f['facility']->name }}</h3>
                    <p class="mt-1.5 text-[14px] text-muted">
                        @if (! $f['hours'])
                            Closed today
                        @elseif (! $f['nextFree'])
                            Fully booked for the rest of today
                        @else
                            {{ $f['free'] }} {{ \Illuminate\Support\Str::plural('slot', $f['free']) }} free today, next at {{ $f['nextFree']->format('H:i') }}
                        @endif
                    </p>
                    @if ($f['hours'])<p class="text-[13px] text-faint mt-0.5">Open {{ $f['hours'][0]->format('H:i') }} to {{ $f['hours'][1]->format('H:i') }}</p>@endif
                </div>
                <span class="text-[26px] text-faint group-hover:text-ink transition-colors" aria-hidden="true">&rarr;</span>
            </a>
        @endforeach
    </div>

    @if ($later->isNotEmpty())
        <section class="panel" aria-label="Coming up">
            <div class="px-6 py-4 border-b border-line flex items-center justify-between">
                <h2 class="text-[22px]">Coming up</h2>
                <a href="{{ route('bookings') }}" class="text-[14px] text-muted hover:text-ink">All bookings &rarr;</a>
            </div>
            @foreach ($later as $b)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-2 {{ $loop->last ? '' : 'border-b border-line' }}" wire:key="l-{{ $b->id }}">
                    <span class="font-medium">{{ $b->resource->facility->name }}, {{ $b->resource->name }}</span>
                    <span class="text-muted text-[14px] tabular-nums">{{ $when($b) }}</span>
                </div>
            @endforeach
        </section>
    @endif
</div>
