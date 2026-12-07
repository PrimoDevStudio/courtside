@php
    $field = fn ($key, $label, $hint = null, $type = 'number') => compact('key', 'label', 'hint', 'type');
@endphp
<div class="shell py-8 md:py-10 flex flex-col gap-5">
    <div class="flex flex-wrap justify-between items-end gap-3">
        <div>
            <h1 class="text-[38px]">Facilities</h1>
            <p class="text-muted mt-1">What members can book, when it is open and the rules that keep it fair.</p>
        </div>
        <button type="button" wire:click="startCreating" class="btn-primary">New facility</button>
    </div>

    @if ($notice)<p class="notice" role="status">{{ $notice }}</p>@endif
    @if ($error)<p class="error" role="alert">{{ $error }}</p>@endif

    <div class="grid gap-5 lg:grid-cols-[260px_1fr] items-start">
        <nav class="panel" aria-label="Facilities">
            @forelse ($facilities as $f)
                <button type="button" wire:click="choose({{ $f->id }})" wire:key="fac-{{ $f->id }}"
                    @class(['w-full text-left px-5 py-3.5 flex items-center justify-between gap-3 border-l-2', 'border-b border-b-line' => ! $loop->last, 'border-l-club bg-club-soft' => ! $creating && $f->id === $facilityId, 'border-l-transparent hover:bg-fill' => $creating || $f->id !== $facilityId])>
                    <span>
                        <span @class(['block font-medium', 'text-faint' => $f->archived_at])>{{ $f->name }}</span>
                        <span class="block text-[13px] text-muted">{{ $f->archived_at ? 'Archived' : $f->resources_count.' '.\Illuminate\Support\Str::plural('space', $f->resources_count) }}</span>
                    </span>
                </button>
            @empty
                <p class="px-5 py-6 text-muted text-[14px]">No facilities yet. Add the first one to open bookings.</p>
            @endforelse
        </nav>

        @if ($creating)
            <form wire:submit="create" class="panel p-6 flex flex-col gap-5" aria-label="New facility">
                <div>
                    <h2 class="text-[28px]">New facility</h2>
                    <p class="text-muted text-[14px] mt-1">A pool, a set of courts, a meeting room. You can change everything afterwards.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="new-name" class="label">Name</label>
                        <input id="new-name" wire:model="new.name" class="input" placeholder="Padel">
                        @error('new.name')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="new-slot" class="label">Slot length (minutes)</label>
                        <input id="new-slot" type="number" min="10" max="240" wire:model="new.slot_minutes" class="input">
                        @error('new.slot_minutes')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="new-unit" class="label">Call each one</label>
                        <input id="new-unit" wire:model="new.unit" class="input" placeholder="Court, Lane, Room">
                        <span class="text-xs text-muted">They are numbered for you: Court 1, Court 2.</span>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="new-count" class="label">How many</label>
                        <input id="new-count" type="number" min="1" max="30" wire:model="new.count" class="input">
                        @error('new.count')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                    </div>
                </div>
                <p class="text-[13.5px] text-muted">It opens 06:00 to 21:00 every day with sensible fair-use rules. Members can book it as soon as you save.</p>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary">Create facility</button>
                    @if ($facilities->isNotEmpty())<button type="button" wire:click="choose({{ $facilityId ?? $facilities->first()->id }})" class="btn">Cancel</button>@endif
                </div>
            </form>
        @elseif ($current)
            <form wire:submit="save" class="flex flex-col gap-5 min-w-0">
                <section class="panel p-6 flex flex-col gap-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex flex-col gap-1.5 flex-1 min-w-[220px] max-w-md">
                            <label for="name" class="label">Name</label>
                            <input id="name" wire:model="name" class="input text-[16px]">
                            @error('name')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                        </div>
                        <div class="flex flex-wrap gap-2 pt-6">
                            @unless ($current->archived_at)
                                <button type="button" wire:click="move(-1)" class="btn h-10 w-10 px-0" aria-label="Move up">&uarr;</button>
                                <button type="button" wire:click="move(1)" class="btn h-10 w-10 px-0" aria-label="Move down">&darr;</button>
                            @endunless
                            <button type="button" wire:click="archive" wire:confirm="{{ $current->archived_at ? 'Open this facility to members again?' : 'Archive this facility? Members will no longer see it. '.$upcoming.' upcoming bookings stay in place.' }}" class="btn h-10">{{ $current->archived_at ? 'Restore' : 'Archive' }}</button>
                        </div>
                    </div>
                    @if ($current->archived_at)<p class="text-[13.5px] text-muted">Archived {{ $current->archived_at->format('j M Y') }}. Members cannot see or book it.</p>@endif
                </section>

                <section class="panel p-6 flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-[24px]">Lanes, courts and rooms</h2>
                        <button type="button" wire:click="addResource" class="btn h-10">Add one</button>
                    </div>
                    @error('resources')<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($resources as $i => $r)
                            <div class="flex items-center gap-2" wire:key="res-{{ $r['id'] ?? 'new-'.$i }}">
                                <input wire:model="resources.{{ $i }}.name" @class(['input', 'text-faint' => ! $r['active']]) aria-label="Name">
                                <label class="flex items-center gap-1.5 text-[13.5px] text-muted whitespace-nowrap"><input type="checkbox" wire:model.live="resources.{{ $i }}.active" class="size-4 accent-[#96753f]"> Open</label>
                                <button type="button" wire:click="removeResource({{ $i }})" class="text-[13px] text-muted hover:text-[#9a3b2f] px-1" aria-label="Remove {{ $r['name'] }}">Remove</button>
                            </div>
                            @error('resources.'.$i.'.name')<span class="text-xs text-[#9a3b2f] sm:col-span-2">{{ $message }}</span>@enderror
                        @endforeach
                    </div>
                    <p class="text-xs text-muted">Untick "Open" to take one out of use for a while. Ones with past bookings are switched off rather than deleted.</p>
                </section>

                <div class="grid gap-5 lg:grid-cols-2 items-start">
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
                            $field('waitlist_hold_minutes', 'Hold a freed slot for (minutes)', 'If the member does not answer, it goes to the next person.'),
                        ],
                    ] as $section => $fields)
                        <section class="panel p-5 flex flex-col gap-4">
                            <h2 class="text-[24px]">{{ $section }}</h2>
                            <div class="grid grid-cols-2 gap-4 max-sm:grid-cols-1">
                                @foreach ($fields as $f)
                                    <div class="flex flex-col gap-1.5">
                                        <label for="{{ $f['key'] }}" class="label">{{ $f['label'] }}</label>
                                        <input id="{{ $f['key'] }}" type="{{ $f['type'] }}" wire:model="form.{{ $f['key'] }}" class="input" @if ($f['type'] === 'number') min="0" @endif>
                                        @if ($f['hint'])<span class="text-xs text-muted">{{ $f['hint'] }}</span>@endif
                                        @error('form.'.$f['key'])<span class="text-xs text-[#9a3b2f]">{{ $message }}</span>@enderror
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <section class="panel p-5 flex flex-col gap-3">
                    <h2 class="text-[24px]">Opening hours</h2>
                    <div class="grid gap-3 xl:grid-cols-2 xl:gap-x-10">
                        @foreach ($days as $i => $dayName)
                            <div class="grid grid-cols-[130px_1fr_1fr] gap-3 items-center max-sm:grid-cols-[1fr_1fr]" wire:key="day-{{ $i }}">
                                <label class="flex items-center gap-2 max-sm:col-span-2"><input type="checkbox" wire:model.live="hours.{{ $i }}.open" class="size-4 accent-[#96753f]"> {{ $dayName }}</label>
                                @if ($hours[$i]['open'])
                                    <input type="time" wire:model="hours.{{ $i }}.opens_at" class="input" aria-label="{{ $dayName }} opens">
                                    <input type="time" wire:model="hours.{{ $i }}.closes_at" class="input" aria-label="{{ $dayName }} closes">
                                @else
                                    <span class="text-muted text-sm col-span-2">Closed</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                <div class="flex items-center gap-3">
                    <button type="submit" class="btn-primary">Save {{ $current->name }}</button>
                    <span wire:loading wire:target="save" class="text-[13.5px] text-muted">Saving</span>
                </div>
            </form>
        @endif
    </div>
</div>
