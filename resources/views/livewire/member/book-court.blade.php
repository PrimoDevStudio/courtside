@php
    $cols = $grid['resources']->count();
    $template = "grid-template-columns: var(--time-col) repeat({$cols}, minmax(var(--cell-min), 1fr))";
    $rows = array_values(array_filter($grid['rows'] ?? [], fn ($r) => ! $r['past']));
    $passed = count($grid['rows'] ?? []) - count($rows);
    if ($onlyFree) {
        $rows = array_values(array_filter($rows, fn ($r) => collect($r['cells'])->contains('state', 'free') || collect($r['cells'])->contains('state', 'mine')));
    }
    $noun = strtolower(strtok($grid['resources']->first()?->name ?? 'court', ' '));
@endphp
<div>
<div class="shell py-8 md:py-12 flex flex-col gap-5">
    <section class="panel px-6 py-6 md:px-8 md:py-8 flex flex-wrap items-end justify-between gap-5">
        <div>
            <div class="kicker">New booking</div>
            <h1 class="mt-2 text-[38px] md:text-[50px]">{{ $facility->name }} availability</h1>
            <p class="mt-2 text-muted">Pick a free {{ $noun }} and confirm. Slots are {{ $facility->slot_minutes }} minutes and you can book {{ $facility->booking_window_days }} days ahead.</p>
        </div>
        @if ($facilities->count() > 1)
            <div class="flex gap-1.5" role="tablist" aria-label="Facility">
                @foreach ($facilities as $f)
                    <button type="button" role="tab" aria-selected="{{ $f->id === $facility->id ? 'true' : 'false' }}" wire:click="chooseFacility({{ $f->id }})"
                        @class(['h-10 px-4 rounded-[3px] border text-[14.5px] transition-colors', 'bg-ink border-ink text-white' => $f->id === $facility->id, 'border-line bg-white hover:border-[#cfc7b8]' => $f->id !== $facility->id])>{{ $f->name }}</button>
                @endforeach
            </div>
        @endif
    </section>

    <section class="panel p-3 flex items-center gap-3">
        <div class="flex gap-2 overflow-x-auto flex-1 [scrollbar-width:none]">
            @foreach ($days as $d)
                @php($on = $d['date']->isSameDay($day))
                <button type="button" wire:click="pickDay('{{ $d['date']->toDateString() }}')" wire:key="d-{{ $d['date']->toDateString() }}"
                    @class(['shrink-0 flex-1 min-w-[78px] px-3 py-2 rounded-[3px] border text-center transition-colors', 'bg-ink border-ink text-white' => $on, 'border-line bg-white hover:border-[#cfc7b8]' => ! $on && $d['open'], 'border-line bg-fill text-faint' => ! $d['open'] && ! $on])>
                    <span class="block text-[12px] {{ $on ? 'text-white/70' : 'text-muted' }}">{{ $d['date']->isToday() ? 'Today' : $d['date']->format('D') }}</span>
                    <span class="block font-semibold text-[15px]">{{ $d['date']->format('j M') }}</span>
                </button>
            @endforeach
        </div>
        <label class="hidden sm:flex items-center gap-2 pr-2 text-[14px] text-muted whitespace-nowrap cursor-pointer">
            <input type="checkbox" wire:model.live="onlyFree" class="size-4 accent-[#96753f]"> Only free slots
        </label>
    </section>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif
    @if ($error && ! $selectedResource)<p class="error" role="alert">{{ $error }}</p>@endif
    @if ($paused)<p class="error" role="alert">Booking at {{ $facility->name }} is paused until {{ $paused->format('D j M') }} because of missed sessions.</p>@endif

    <div class="grid gap-5 lg:grid-cols-[1fr_300px] items-start">
        <section class="panel min-w-0" aria-label="Availability">
            <div class="px-5 py-4 border-b border-line flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[22px]">{{ $day->format('l j F') }}</h2>
                <label class="sm:hidden flex items-center gap-2 text-[14px] text-muted">
                    <input type="checkbox" wire:model.live="onlyFree" class="size-4 accent-[#96753f]"> Only free
                </label>
                @if ($facility->peakLabel())<span class="hidden sm:inline text-[13.5px] text-muted">Peak {{ $facility->peakLabel() }}</span>@endif
            </div>

            @if (empty($grid['rows']))
                <p class="px-6 py-14 text-center text-muted">{{ $facility->name }} is closed on {{ $day->format('l') }}s.</p>
            @elseif (! $rows && ! $onlyFree)
                <p class="px-6 py-14 text-center text-muted">{{ $facility->name }} is done for today. <button type="button" wire:click="shiftDay(1)" class="text-ink underline underline-offset-2">See tomorrow</button></p>
            @elseif (! $rows)
                <p class="px-6 py-14 text-center text-muted">Nothing free on this day. Try another day or turn off the filter.</p>
            @else
                <div class="overflow-x-auto">
                    <div class="min-w-fit [--time-col:46px] [--cell-min:52px] sm:[--time-col:64px] sm:[--cell-min:64px]">
                        <div class="grid gap-1.5 sm:gap-2 px-3 sm:px-4 py-3 border-b border-line text-[12.5px] sm:text-[13.5px] font-medium text-muted" style="{{ $template }}">
                            <span>Time</span>
                            @foreach ($grid['resources'] as $r)<span class="sm:px-1 truncate">{{ $r->name }}</span>@endforeach
                        </div>
                        @if ($passed && ! $onlyFree)
                            <p class="px-4 pt-3 text-[13px] text-faint">{{ $passed }} earlier {{ \Illuminate\Support\Str::plural('slot', $passed) }} today {{ $passed === 1 ? 'has' : 'have' }} passed.</p>
                        @endif
                        <div class="px-3 sm:px-4 py-2">
                            @foreach ($rows as $row)
                                @php($t = $row['time']->format('H:i'))
                                <div class="grid gap-1.5 sm:gap-2 items-center py-1.5 {{ $loop->last ? '' : 'border-b border-[#efebe3]' }}" style="{{ $template }}" wire:key="row-{{ $t }}">
                                    <span class="leading-tight">
                                        <span @class(['block font-semibold tabular-nums text-[14px] sm:text-[15px]', 'text-club-dark' => $time === $t])>{{ $t }}</span>
                                        <span class="block text-[12px] text-faint">{{ $row['peak'] ? 'Peak' : $facility->slot_minutes.' min' }}</span>
                                    </span>
                                    @foreach ($row['cells'] as $cell)
                                        @php($isSelected = $resourceId === $cell['resource']->id && $time === $t)
                                        @php($base = 'h-11 w-full min-w-0 rounded-[3px] border px-1 sm:px-2.5 text-[12px] sm:text-[13.5px] leading-tight flex items-center justify-center sm:justify-start text-center sm:text-left overflow-hidden')
                                        @switch($cell['state'])
                                            @case('free')
                                                <button type="button" wire:click="select({{ $cell['resource']->id }}, '{{ $t }}')"
                                                    aria-label="Book {{ $cell['resource']->name }} at {{ $t }}" aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                    @class([$base, 'transition-colors', 'bg-ink border-ink text-white font-medium' => $isSelected, 'bg-free border-free-line text-free-ink hover:border-free-ink/40' => ! $isSelected])>
                                                    <span @class(['sm:hidden' => ! $isSelected])>{{ $isSelected ? 'Selected' : 'Free' }}</span>
                                                    @unless ($isSelected)<span class="hidden sm:inline">Available</span>@endunless
                                                </button>
                                                @break
                                            @case('mine')
                                                <div class="{{ $base }} bg-club-soft border-club text-club-dark font-medium"><span class="sm:hidden">Yours</span><span class="hidden sm:inline">Your booking</span></div>
                                                @break
                                            @case('blocked')
                                                <div class="{{ $base }} bg-class border-class text-class-ink" title="{{ $cell['block']->reason }}"><span class="line-clamp-2">{{ $cell['block']->reason ?: 'Closed' }}</span></div>
                                                @break
                                            @case('past')
                                                <div class="{{ $base }} border-transparent text-faint">Passed</div>
                                                @break
                                            @default
                                                @if ($row['full'] && $loop->last && $day->copy()->setTimeFromTimeString($t)->isFuture())
                                                    @if ($row['waitlisted'])
                                                        <div class="{{ $base }} border-dashed border-club text-club-dark" aria-label="On waitlist for {{ $t }}"><span class="sm:hidden">Waiting</span><span class="hidden sm:inline">On waitlist</span></div>
                                                    @else
                                                        <button type="button" wire:click="joinWaitlist('{{ $t }}')" aria-label="Join waitlist for {{ $t }}" class="{{ $base }} border-dashed border-[#cdbf9f] text-taken-ink hover:bg-taken"><span class="sm:hidden">Waitlist</span><span class="hidden sm:inline">Join waitlist</span></button>
                                                    @endif
                                                @else
                                                    <div class="{{ $base }} bg-taken border-[#efe4d2] text-taken-ink"><span class="line-clamp-2">{{ $cell['booking']?->label ?: 'Taken' }}</span></div>
                                                @endif
                                        @endswitch
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="px-5 py-4 border-t border-line flex flex-wrap gap-x-7 gap-y-3 text-[13px]">
                    @foreach ([['bg-free border-free-line', 'Available', 'Tap to book'], ['bg-taken border-[#efe4d2]', 'Taken', 'By a resident'], ['bg-class border-class', 'Class or closed', 'Reserved by the office'], ['bg-club-soft border-club', 'Your booking', 'Confirmed'], ['border-dashed border-[#cdbf9f]', 'Waitlist', 'When a slot is full']] as [$sw, $name, $hint])
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 size-4 rounded-[2px] border {{ $sw }}"></span>
                            <span><span class="block font-medium">{{ $name }}</span><span class="block text-muted">{{ $hint }}</span></span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="hidden lg:flex flex-col gap-4 sticky top-6">
            <section class="panel p-5">
                <div class="kicker">Your selection</div>
                @if ($selectedResource && $selectedStart)
                    <div class="mt-2 font-display text-[26px] font-semibold leading-tight">{{ $selectedResource->name }}</div>
                    <p class="mt-1 text-muted">{{ $selectedStart->format('D j M') }}, {{ $selectedStart->format('H:i') }} to {{ $selectedStart->copy()->addMinutes($facility->slot_minutes)->format('H:i') }}</p>
                    <p class="mt-3 text-[13.5px] text-muted">Free cancellation until {{ $cutoff->isSameDay($selectedStart) ? $cutoff->format('H:i') : $cutoff->format('D H:i') }}.</p>
                    @if ($error)<p class="error mt-3" role="alert">{{ $error }}</p>@endif
                @else
                    <p class="mt-2 text-muted text-[14.5px]">Choose an available slot on the grid.</p>
                @endif
            </section>
            <button type="button" wire:click="book" wire:loading.attr="disabled" @disabled(! $selectedResource) class="btn-primary h-12">Confirm booking</button>
            @if ($selectedResource)
                <button type="button" wire:click="clearSelection" class="btn">Clear</button>
            @endif

            <section class="panel p-5 flex flex-col gap-3 text-[14px]">
                <div class="kicker">Your {{ strtolower($facility->name) }} bookings</div>
                @if ($nextHere)
                    <div>
                        <div class="font-medium">{{ $nextHere->resource->name }}</div>
                        <div class="text-muted">{{ $nextHere->starts_at->isToday() ? 'Today' : $nextHere->starts_at->format('D j M') }}, {{ $nextHere->starts_at->format('H:i') }}</div>
                    </div>
                @endif
                <div class="text-muted">{{ $active }} of {{ $facility->max_active_per_member }} upcoming bookings held.@if ($peakLeft !== null) {{ $peakLeft }} of {{ $facility->max_peak_per_week }} peak slots left that week.@endif</div>
                <a href="{{ route('bookings') }}" class="text-ink underline underline-offset-2">Manage bookings</a>
            </section>
        </aside>
    </div>
</div>

@if ($selectedResource && $selectedStart)
    <div class="lg:hidden fixed inset-x-0 bottom-[61px] md:bottom-0 z-20 border-t border-line bg-white px-5 pt-4 pb-4 flex flex-col gap-3 shadow-[0_-8px_24px_rgba(28,26,23,0.06)]">
        <div>
            <div class="font-display font-semibold text-[22px] leading-tight">{{ $selectedResource->name }}, {{ $selectedStart->format('H:i') }} to {{ $selectedStart->copy()->addMinutes($facility->slot_minutes)->format('H:i') }}</div>
            <div class="text-[13px] text-muted mt-0.5">{{ $selectedStart->format('l j M') }}. Free cancellation until {{ $cutoff->isSameDay($selectedStart) ? $cutoff->format('H:i') : $cutoff->format('D H:i') }}.</div>
        </div>
        @if ($error)<p class="error" role="alert">{{ $error }}</p>@endif
        <div class="grid grid-cols-[auto_1fr] gap-2">
            <button type="button" wire:click="clearSelection" class="btn">Clear</button>
            <button type="button" wire:click="book" wire:loading.attr="disabled" class="btn-primary">Confirm booking</button>
        </div>
    </div>
@endif
</div>
