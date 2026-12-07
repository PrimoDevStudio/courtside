<div class="shell py-8 md:py-10 flex flex-col gap-5">
    <div class="flex flex-wrap gap-3 items-center justify-between">
        <div>
            <h1 class="text-[38px]">{{ $day->format('l j F') }}</h1>
            <p class="text-muted text-[13.5px] mt-1">{{ $facility->name }} schedule{{ $day->isToday() ? ', today' : '' }}</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            @if ($facilities->count() > 1)
                <label for="facility" class="sr-only">Facility</label>
                <select id="facility" wire:model.live="facilityId" class="input w-auto">
                    @foreach ($facilities as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
                </select>
            @endif
            <a href="{{ route('admin.export', ['from' => $day->toDateString(), 'to' => $day->copy()->addDays(6)->toDateString()]) }}" class="btn h-10">Export week</a>
            <button type="button" wire:click="today" class="btn h-10">Today</button>
            <button type="button" wire:click="shiftDay(-1)" class="btn h-10 w-10 px-0" aria-label="Previous day">‹</button>
            <button type="button" wire:click="shiftDay(1)" class="btn h-10 w-10 px-0" aria-label="Next day">›</button>
        </div>
    </div>

    <div class="panel grid grid-cols-2 sm:grid-cols-5">
        @foreach ($stats as [$label, $value])
            <div class="px-5 py-4 {{ $loop->first ? '' : 'sm:border-l' }} border-line max-sm:[&:nth-child(n+3)]:border-t">
                <div class="kicker">{{ $label }}</div>
                <div class="mt-1 font-display text-[30px] font-semibold leading-none">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif

    <div class="grid gap-5 xl:grid-cols-[1fr_360px] items-start">
        <div class="min-w-0 flex flex-col gap-3">
        @if (empty($grid['rows']))
            <div class="card p-8 text-center text-muted">{{ $facility->name }} is closed on {{ $day->format('l') }}s. Change opening hours under Facilities.</div>
        @else
            @php($nowMarked = false)
            <div class="card overflow-x-auto" x-data x-init="$nextTick(() => document.getElementById('now-row')?.scrollIntoView({ block: 'start' }))">
                <div class="grid text-[13px]" style="grid-template-columns: 72px repeat({{ $grid['resources']->count() }}, minmax(130px, 1fr)); min-width: {{ 72 + $grid['resources']->count() * 130 }}px">
                    <div class="p-3 border-b border-line"></div>
                    @foreach ($grid['resources'] as $r)
                        <div class="p-3 border-b border-line border-l border-[#eef0ee] font-semibold">{{ $r->name }}</div>
                    @endforeach

                    @foreach ($grid['rows'] as $row)
                        @php($t = $row['time']->format('H:i'))
                        @php($isPast = $row['past'])
                        @php($markHere = ! $nowMarked && ! $isPast && $day->isToday() && ! $loop->first)
                        @if ($markHere) @php($nowMarked = true) @endif
                        <div @if ($markHere) id="now-row" style="scroll-margin-top: 16px" @endif @class(['px-3 py-2.5 border-b border-[#eef0ee] tabular-nums', 'font-semibold' => $row['peak'] && ! $isPast, 'text-muted' => ! $row['peak'] && ! $isPast, 'text-faint' => $isPast])>{{ $t }}</div>
                        @foreach ($row['cells'] as $cell)
                            <div class="p-1.5 border-l border-b border-[#eef0ee]" wire:key="c-{{ $cell['resource']->id }}-{{ $t }}">
                                @if ($cell['state'] === 'blocked')
                                    <div class="h-[52px] rounded-[3px] bg-class text-class-ink p-2 flex justify-between items-start gap-1">
                                        <span class="truncate">{{ $cell['block']->reason }}@if ($cell['block']->series)<span class="block text-[11.5px]">Weekly</span>@endif</span>
                                        <span class="flex flex-col items-end gap-0.5 shrink-0">
                                            <button type="button" wire:click="unblock({{ $cell['block']->id }})" class="text-xs underline" aria-label="Reopen {{ $cell['resource']->name }} at {{ $t }}">Reopen</button>
                                            @if ($cell['block']->series)<button type="button" wire:click="unblockSeries({{ $cell['block']->id }})" wire:confirm="Reopen this slot and every following week of {{ $cell['block']->reason }}?" class="text-[11.5px] underline">All weeks</button>@endif
                                        </span>
                                    </div>
                                @elseif ($cell['booking'])
                                    @php($b = $cell['booking'])
                                    <button type="button" wire:click="openBooking({{ $b->id }})"
                                        @class(['h-[52px] w-full rounded-[3px] p-2 text-left', 'bg-ink text-white' => $bookingId === $b->id, 'bg-taken border border-[#efe4d2] hover:border-club-line' => $bookingId !== $b->id])>
                                        <div class="font-semibold truncate">{{ $b->label ?? $b->user->name }}</div>
                                        <div @class(['truncate', 'opacity-85' => $bookingId === $b->id, 'text-muted' => $bookingId !== $b->id])>
                                            {{ $b->label ? 'Admin booking' : ($b->user->unit ? 'Unit '.$b->user->unit->name : $b->user->email) }}{{ $b->is_peak ? ', peak' : '' }}
                                        </div>
                                    </button>
                                @elseif ($cell['state'] === 'free')
                                    <button type="button" wire:click="openCell({{ $cell['resource']->id }}, '{{ $t }}')" aria-label="Add booking on {{ $cell['resource']->name }} at {{ $t }}"
                                        @class(['h-[52px] w-full rounded-[3px] border border-dashed border-transparent hover:border-free-line hover:bg-free', 'ring-2 ring-club' => $this->cell === $cell['resource']->id.'|'.$t])></button>
                                @else
                                    <div class="h-[52px]"></div>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
            <p class="text-muted text-[13px] xl:hidden">Click an empty cell to add a booking or close the court. Click a booking to cancel it or mark a no-show; members are emailed about changes.</p>
        @endif
        </div>

        @php($panelOpen = $cellResource || $selected)
        <aside @class(['flex flex-col gap-4 xl:sticky xl:top-6', 'max-xl:fixed max-xl:inset-x-0 max-xl:bottom-[61px] md:max-xl:bottom-0 max-xl:z-30 max-xl:max-h-[78vh] max-xl:overflow-y-auto max-xl:shadow-[0_-8px_24px_rgba(28,26,23,0.08)]' => $panelOpen, 'max-xl:hidden' => ! $panelOpen])>
            @if ($cellResource)
                <section class="card p-5 flex flex-col gap-4" aria-label="New booking">
                    <div class="flex justify-between items-center">
                        <h2 class="text-[26px]">{{ $cellResource->name }}, {{ $cellTime }}</h2>
                        <button type="button" wire:click="closePanel" class="text-sm text-muted hover:text-ink">Close</button>
                    </div>
                    @if ($error)<p class="error" role="alert">{{ $error }}</p>@endif
                    <div class="flex flex-col gap-1.5">
                        <label for="member" class="label">Book for</label>
                        <select id="member" wire:model="memberId" class="input">
                            <option value="">No member (squad, lesson…)</option>
                            @foreach ($members as $m)<option value="{{ $m->id }}">{{ $m->name }}{{ $m->unit ? ', Unit '.$m->unit->name : '' }}</option>@endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="label" class="label">Label <span class="text-muted font-normal">(optional)</span></label>
                        <input id="label" wire:model="label" class="input" placeholder="Swim squad">
                    </div>
                    <button type="button" wire:click="bookForMember" class="btn-primary">Add booking</button>

                    <div class="border-t border-line pt-4 flex flex-col gap-3">
                        <div class="flex flex-col gap-1.5">
                            <label for="reason" class="label">Or close it for a class or maintenance</label>
                            <input id="reason" wire:model="blockReason" class="input" placeholder="Aqua class">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex flex-col gap-1.5">
                                <label for="slots" class="label">Slots</label>
                                <input id="slots" type="number" min="1" max="30" wire:model="blockSlots" class="input">
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="weeks" class="label">Repeat</label>
                                <select id="weeks" wire:model="blockWeeks" class="input">
                                    @foreach ([1 => 'Just this day', 4 => 'Weekly, 4 weeks', 8 => 'Weekly, 8 weeks', 13 => 'Weekly, 13 weeks', 26 => 'Weekly, 26 weeks', 52 => 'Weekly, a year'] as $n => $lbl)<option value="{{ $n }}">{{ $lbl }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <button type="button" wire:click="block" class="btn">Close {{ strtolower(strtok($cellResource->name, ' ')) }}</button>
                        <p class="text-xs text-muted">Members see the reason on the grid. Existing bookings in that time are kept.</p>
                    </div>
                </section>
            @elseif ($selected)
                <section class="card p-5 flex flex-col gap-3" aria-label="Booking details">
                    <div class="flex justify-between items-center">
                        <h2 class="text-[26px]">{{ $selected->label ?? $selected->user->name }}</h2>
                        <button type="button" wire:click="closePanel" class="text-sm text-muted hover:text-ink">Close</button>
                    </div>
                    <p class="text-muted text-sm">
                        {{ $selected->resource->name }}, {{ $selected->starts_at->format('D j M H:i') }} to {{ $selected->ends_at->format('H:i') }}.
                        @unless ($selected->label){{ $selected->user->email }}{{ $selected->user->unit ? ', Unit '.$selected->user->unit->name : '' }}.@endunless
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="cancelBooking" class="btn-danger">Cancel booking</button>
                        @if ($selected->starts_at->isPast())
                            <button type="button" wire:click="markNoShow" class="btn">Mark no-show</button>
                        @endif
                    </div>
                    <p class="text-xs text-muted">Admin cancellations never count against the member.</p>
                </section>
            @else
                <section class="card p-5 flex flex-col gap-3 text-[14px]">
                    <div class="kicker">How it works</div>
                    <p class="text-muted">Click an empty slot to book for a member or a group, or to close it for a class or maintenance, once or every week.</p>
                    <p class="text-muted">Click a booking to cancel it or mark a no-show. Members are emailed about changes.</p>
                </section>
            @endif
        </aside>
    </div>
</div>
