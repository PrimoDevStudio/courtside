<div class="shell py-8 md:py-10 flex flex-col gap-5"><div class="flex flex-col gap-5">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h1 class="text-[38px]">Booking rules</h1>
        @if ($facilities->count() > 1)
            <div>
                <label for="facility" class="sr-only">Facility</label>
                <select id="facility" wire:model.live="facilityId" class="input w-auto">
                    @foreach ($facilities as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
                </select>
            </div>
        @endif
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif

    <form wire:submit="save" class="grid gap-5 lg:grid-cols-2 items-start">
        @php($field = fn ($key, $label, $hint = null, $type = 'number') => compact('key', 'label', 'hint', 'type'))

        @foreach ([
            'Slots' => [
                $field('slot_minutes', 'Slot length (minutes)'),
                $field('buffer_minutes', 'Gap between slots (minutes)', 'Time for changeover or cleaning.'),
                $field('booking_window_days', 'Book up to (days ahead)'),
            ],
            'Fair use' => [
                $field('max_active_per_member', 'Upcoming bookings per member'),
                $field('peak_starts', 'Peak starts', 'Leave empty for no peak hours.', 'time'),
                $field('peak_ends', 'Peak ends', null, 'time'),
                $field('max_peak_per_week', 'Peak bookings per week'),
            ],
            'Cancellations and no-shows' => [
                $field('cancel_cutoff_minutes', 'Free cancellation until (minutes before)'),
                $field('no_show_limit', 'No-shows before a pause', 'Set to 0 to turn pauses off. Late cancellations count as no-shows.'),
                $field('no_show_window_days', 'Counted over (days)'),
                $field('no_show_pause_days', 'Pause length (days)'),
            ],
            'Waitlist' => [
                $field('waitlist_hold_minutes', 'Hold a freed court for (minutes)', 'If the member does not answer, it goes to the next person.'),
            ],
        ] as $section => $fields)
            <section class="card p-5 flex flex-col gap-4">
                <h2 class="text-[24px]">{{ $section }}</h2>
                <div class="grid grid-cols-2 gap-4 max-sm:grid-cols-1">
                    @foreach ($fields as $f)
                        <div class="flex flex-col gap-1.5">
                            <label for="{{ $f['key'] }}" class="label">{{ $f['label'] }}</label>
                            <input id="{{ $f['key'] }}" type="{{ $f['type'] }}" wire:model="form.{{ $f['key'] }}" class="input" @if ($f['type'] === 'number') min="0" @endif>
                            @if ($f['hint'])<span class="text-xs text-muted">{{ $f['hint'] }}</span>@endif
                            @error('form.'.$f['key'])<span class="text-xs text-[#9b2c2c]">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="card p-5 flex flex-col gap-3 lg:col-span-2">
            <h2 class="text-[24px]">Opening hours</h2>
            <div class="grid gap-3 lg:grid-cols-2 lg:gap-x-10">
            @foreach ($days as $i => $name)
                <div class="grid grid-cols-[130px_1fr_1fr] gap-3 items-center max-sm:grid-cols-[1fr_1fr]" wire:key="day-{{ $i }}">
                    <label class="flex items-center gap-2 max-sm:col-span-2"><input type="checkbox" wire:model.live="hours.{{ $i }}.open" class="size-4 accent-[#96753f]"> {{ $name }}</label>
                    @if ($hours[$i]['open'])
                        <input type="time" wire:model="hours.{{ $i }}.opens_at" class="input" aria-label="{{ $name }} opens">
                        <input type="time" wire:model="hours.{{ $i }}.closes_at" class="input" aria-label="{{ $name }} closes">
                    @else
                        <span class="text-muted text-sm col-span-2 max-sm:col-span-2">Closed</span>
                    @endif
                </div>
            @endforeach
            </div>
        </section>

        <div class="lg:col-span-2"><button type="submit" class="btn-primary">Save rules</button></div>
    </form>
</div>
</div>
