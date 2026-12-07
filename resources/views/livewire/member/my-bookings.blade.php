@php
    $day = fn ($d) => $d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tomorrow' : $d->format('D j M Y'));
    $status = [
        'confirmed' => ['Attended', 'border-free-line text-free-ink bg-free'],
        'cancelled' => ['Cancelled', 'border-line text-muted'],
        'late_cancelled' => ['Late cancel', 'border-[#ecd2cd] text-[#9a3b2f]'],
        'no_show' => ['No-show', 'border-[#ecd2cd] text-[#9a3b2f]'],
    ];
@endphp
<div class="shell py-8 md:py-12 flex flex-col gap-5">
    <section class="panel px-6 py-6 md:px-8 md:py-8 flex flex-wrap items-end justify-between gap-5">
        <div>
            <div class="kicker">Resident</div>
            <h1 class="mt-2 text-[38px] md:text-[50px]">My bookings</h1>
            <p class="mt-2 text-muted">Manage what is coming up and look back at past sessions.</p>
        </div>
        <a href="{{ route('book') }}" class="btn-primary">Book a slot</a>
    </section>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif
    @if ($error)<p class="error" role="alert">{{ $error }}</p>@endif

    @foreach ($offers as $offer)
        <section class="panel border-club bg-club-soft p-6 flex flex-wrap items-center justify-between gap-4" wire:key="offer-{{ $offer->id }}" aria-label="Waitlist offer">
            <div>
                <div class="kicker text-club-dark">A slot opened up</div>
                <div class="mt-1.5 font-display text-[28px] font-semibold leading-tight">{{ $offer->offeredResource->name }}, {{ $day($offer->starts_at) }} {{ $offer->starts_at->format('H:i') }}</div>
                <div class="mt-1 text-[14px] text-muted">You were first on the waitlist. It is held for you until {{ $offer->offer_expires_at->format('H:i') }}.</div>
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="accept({{ $offer->id }})" class="btn-primary">Take it</button>
                <button type="button" wire:click="pass({{ $offer->id }})" class="btn">Pass</button>
            </div>
        </section>
    @endforeach

    <div class="panel p-3 flex gap-2" role="tablist">
        @foreach (['upcoming' => 'Upcoming ('.$upcoming->count().')', 'past' => 'Past and cancelled'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['h-10 px-4 rounded-[3px] border text-[14.5px] transition-colors', 'bg-ink border-ink text-white' => $tab === $key, 'border-line bg-white hover:border-[#cfc7b8]' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-[1fr_300px] items-start">
        <div class="flex flex-col gap-3 min-w-0">
            @if ($tab === 'upcoming')
                @forelse ($upcoming as $booking)
                    @php($facility = $booking->resource->facility)
                    <section class="panel p-5 md:p-6 flex flex-col gap-4" wire:key="b-{{ $booking->id }}">
                        <div class="flex flex-wrap justify-between items-start gap-3">
                            <div>
                                <div class="kicker">{{ $facility->name }}</div>
                                <div class="mt-1 font-display text-[26px] font-semibold leading-tight">{{ $booking->resource->name }}</div>
                                <div class="mt-1 text-muted">{{ $day($booking->starts_at) }}, {{ $booking->starts_at->format('H:i') }} to {{ $booking->ends_at->format('H:i') }}</div>
                            </div>
                            <div class="flex gap-2">
                                @if ($booking->is_peak)<span class="chip border-line text-muted">Peak</span>@endif
                                <span class="chip border-club-line text-club-dark bg-club-soft">Confirmed</span>
                            </div>
                        </div>
                        <p class="text-[13.5px] text-muted leading-relaxed">
                            @if ($booking->canCancelFreely())
                                Free to cancel until {{ $booking->freeCancellationUntil()->isSameDay($booking->starts_at) ? $booking->freeCancellationUntil()->format('H:i') : $booking->freeCancellationUntil()->format('D H:i') }}. After that it counts as a no-show{{ $facility->no_show_limit ? ", and {$facility->no_show_limit} no-shows in {$facility->no_show_window_days} days pause booking for {$facility->no_show_pause_days} days" : '' }}.
                            @else
                                The free cancellation window has passed. Cancelling still frees the slot for someone else, but counts as a no-show.
                            @endif
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @if ($confirmingCancel === $booking->id)
                                <button type="button" wire:click="cancel({{ $booking->id }})" class="btn-danger">Yes, cancel</button>
                                <button type="button" wire:click="$set('confirmingCancel', null)" class="btn">Keep it</button>
                            @else
                                <button type="button" wire:click="$set('confirmingCancel', {{ $booking->id }})" class="btn-accent">Cancel</button>
                                <a class="btn" href="data:text/calendar;charset=utf-8,{{ rawurlencode("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nDTSTART:".$booking->starts_at->utc()->format('Ymd\THis\Z')."\r\nDTEND:".$booking->ends_at->utc()->format('Ymd\THis\Z')."\r\nSUMMARY:".$facility->name.", ".$booking->resource->name."\r\nEND:VEVENT\r\nEND:VCALENDAR") }}" download="booking-{{ $booking->id }}.ics">Add to calendar</a>
                            @endif
                        </div>
                    </section>
                @empty
                    <section class="panel p-10 text-center">
                        <div class="font-display text-[26px] font-semibold">Nothing coming up</div>
                        <p class="mt-1 text-muted">When you book a lane or court it shows up here.</p>
                        <a href="{{ route('book') }}" class="btn-primary mt-5">Book a slot</a>
                    </section>
                @endforelse

                @foreach ($waiting as $entry)
                    <section class="panel border-dashed p-5 flex flex-wrap justify-between items-center gap-3" wire:key="w-{{ $entry->id }}">
                        <div>
                            <div class="kicker">Waitlist, {{ $entry->facility->name }}</div>
                            <div class="mt-1 font-medium">{{ $day($entry->starts_at) }}, {{ $entry->starts_at->format('H:i') }}</div>
                            <div class="text-[13.5px] text-muted">We'll email you if a slot frees up.</div>
                        </div>
                        <button type="button" wire:click="leave({{ $entry->id }})" class="btn">Leave waitlist</button>
                    </section>
                @endforeach
            @else
                <section class="panel">
                    @forelse ($past as $b)
                        @php([$label, $tone] = $b->status === 'confirmed' && $b->starts_at->isFuture() ? ['Upcoming', 'border-line text-muted'] : $status[$b->status] ?? [ucfirst($b->status), 'border-line text-muted'])
                        <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 {{ $loop->last ? '' : 'border-b border-line' }}" wire:key="p-{{ $b->id }}">
                            <div>
                                <div class="font-medium">{{ $b->resource->name }}</div>
                                <div class="text-[13.5px] text-muted tabular-nums">{{ $b->starts_at->format('D j M Y, H:i') }}</div>
                            </div>
                            <span class="chip {{ $tone }}">{{ $label }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-10 text-center text-muted">No past bookings yet.</p>
                    @endforelse
                </section>
            @endif
        </div>

        <aside class="panel p-5 flex flex-col gap-4 text-[14px]">
            <div class="kicker">This week</div>
            @forelse ($usage as $u)
                <div>
                    <div class="font-medium">{{ $u['facility']->name }}</div>
                    <div class="text-muted">{{ $u['active'] }} of {{ $u['facility']->max_active_per_member }} bookings held{{ $u['facility']->peak_starts ? ", {$u['peak']} of {$u['facility']->max_peak_per_week} peak slots used" : '' }}.</div>
                    @if ($u['paused'])<div class="text-[#9a3b2f]">Booking paused until {{ $u['paused']->format('D j M') }}.</div>@endif
                </div>
            @empty
                <p class="text-muted">No limits in use this week.</p>
            @endforelse
            <p class="text-faint text-[13px]">Weekly limits reset on Monday.</p>
        </aside>
    </div>
</div>
