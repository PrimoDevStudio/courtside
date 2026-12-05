<div class="px-5 pb-6 flex flex-col gap-4 bg-page min-h-full pt-2">
    <h1 class="font-display font-bold text-2xl">My bookings</h1>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif
    @if ($error)<p class="error" role="alert">{{ $error }}</p>@endif

    @foreach ($offers as $offer)
        <section class="bg-club text-white rounded-[14px] p-[18px] flex flex-col gap-3" wire:key="offer-{{ $offer->id }}" aria-label="Waitlist offer">
            <div class="font-semibold">A court opened up</div>
            <div class="font-display text-xl font-semibold">{{ $offer->offeredResource->name }}, {{ $offer->starts_at->isToday() ? 'today' : $offer->starts_at->format('D j M') }} {{ $offer->starts_at->format('H:i') }}</div>
            <div class="text-[13px] opacity-90">You were first on the waitlist. It is held for you until {{ $offer->offer_expires_at->format('H:i') }}.</div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" wire:click="accept({{ $offer->id }})" class="h-11 rounded-[10px] bg-white text-club font-semibold">Take it</button>
                <button type="button" wire:click="pass({{ $offer->id }})" class="h-11 rounded-[10px] border border-white/50 text-white font-medium">Pass</button>
            </div>
        </section>
    @endforeach

    @forelse ($upcoming as $booking)
        <section class="card p-4 flex flex-col gap-3" wire:key="b-{{ $booking->id }}">
            <div class="flex justify-between items-start gap-3">
                <div>
                    <div class="font-semibold">{{ $booking->resource->facility->name }}, {{ $booking->resource->name }}</div>
                    <div class="text-muted text-[13px] mt-0.5">
                        {{ $booking->starts_at->isToday() ? 'Today' : $booking->starts_at->format('D j M') }}, {{ $booking->starts_at->format('H:i') }} to {{ $booking->ends_at->format('H:i') }}
                    </div>
                </div>
                @if ($booking->is_peak)<span class="text-[12.5px] text-club bg-club-soft rounded-md px-2 py-0.5">Peak</span>@endif
            </div>

            @php($facility = $booking->resource->facility)
            <div class="text-[13px] text-[#3d4440] leading-relaxed bg-page rounded-lg px-3 py-2.5">
                @if ($booking->canCancelFreely())
                    Free to cancel until {{ $booking->freeCancellationUntil()->isSameDay($booking->starts_at) ? $booking->freeCancellationUntil()->format('H:i') : $booking->freeCancellationUntil()->format('D H:i') }}.
                    After that it counts as a no-show{{ $facility->no_show_limit ? ", and {$facility->no_show_limit} no-shows in {$facility->no_show_window_days} days pause booking for {$facility->no_show_pause_days} days" : '' }}. No fees are charged.
                @else
                    The free cancellation window has passed. Cancelling now still frees the court for someone else, but counts as a no-show. No fees are charged.
                @endif
            </div>

            @if ($confirmingCancel === $booking->id)
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('confirmingCancel', null)" class="btn">Keep it</button>
                    <button type="button" wire:click="cancel({{ $booking->id }})" class="btn-danger">Yes, cancel</button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-2">
                    <a class="btn whitespace-nowrap px-3" href="data:text/calendar;charset=utf-8,{{ rawurlencode("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nDTSTART:".$booking->starts_at->utc()->format('Ymd\THis\Z')."\r\nDTEND:".$booking->ends_at->utc()->format('Ymd\THis\Z')."\r\nSUMMARY:".$booking->resource->facility->name.", ".$booking->resource->name."\r\nEND:VEVENT\r\nEND:VCALENDAR") }}" download="booking-{{ $booking->id }}.ics">Add to calendar</a>
                    <button type="button" wire:click="$set('confirmingCancel', {{ $booking->id }})" class="btn-danger">Cancel</button>
                </div>
            @endif
        </section>
    @empty
        <section class="card p-6 text-center text-muted">
            No upcoming bookings. <a href="{{ route('book') }}" class="text-club underline underline-offset-2">Book a court</a>
        </section>
    @endforelse

    @foreach ($waiting as $entry)
        <section class="card p-4 flex justify-between items-center gap-3" wire:key="w-{{ $entry->id }}">
            <div>
                <div class="font-semibold">Waitlist, {{ $entry->facility->name }}</div>
                <div class="text-muted text-[13px] mt-0.5">{{ $entry->starts_at->format('D j M, H:i') }}. We'll email you if a court frees up.</div>
            </div>
            <button type="button" wire:click="leave({{ $entry->id }})" class="text-[13px] text-muted underline underline-offset-2 shrink-0">Leave</button>
        </section>
    @endforeach

    @if ($usage->isNotEmpty())
        <div class="flex flex-col gap-1.5 px-0.5 pt-1">
            <span class="font-semibold">This week</span>
            @foreach ($usage as $u)
                <span class="text-muted text-[13px]">
                    {{ $u['facility']->name }}: {{ $u['active'] }} of {{ $u['facility']->max_active_per_member }} bookings held{{ $u['facility']->peak_starts ? ", {$u['peak']} of {$u['facility']->max_peak_per_week} peak slots used" : '' }}.
                    @if ($u['paused'])<span class="text-[#9b2c2c]">Booking paused until {{ $u['paused']->format('D j M') }}.</span>@endif
                </span>
            @endforeach
            <span class="text-faint text-[12.5px]">Weekly limits reset on Monday.</span>
        </div>
    @endif

    <a href="{{ route('book') }}" class="btn-dark h-[50px] mt-2">Book another court</a>
</div>
