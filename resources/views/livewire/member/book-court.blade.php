<div class="flex flex-col min-h-full">
    <div class="px-5 pb-3 flex flex-col gap-4 border-b border-line">
        <div class="flex items-center justify-between">
            <button type="button" wire:click="shiftDay(-1)" @disabled(! $canGoBack) aria-label="Previous day"
                class="size-11 rounded-[10px] border border-[#dde0dd] flex items-center justify-center disabled:opacity-30">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            </button>
            <div class="text-center">
                <h1 class="font-display font-semibold text-xl">{{ $day->format('l j M') }}</h1>
                <div class="text-[13px] text-muted">{{ $day->isToday() ? 'Today' : ($day->isTomorrow() ? 'Tomorrow' : $day->diffForHumans(today(), ['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW])) }}</div>
            </div>
            <button type="button" wire:click="shiftDay(1)" @disabled(! $canGoForward) aria-label="Next day"
                class="size-11 rounded-[10px] border border-[#dde0dd] flex items-center justify-center disabled:opacity-30">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>
        </div>

        @if ($facilities->count() > 1)
            <div class="grid bg-fill rounded-[10px] p-[3px]" style="grid-template-columns: repeat({{ $facilities->count() }}, minmax(0, 1fr))" role="tablist">
                @foreach ($facilities as $f)
                    <button type="button" role="tab" aria-selected="{{ $f->id === $facility->id ? 'true' : 'false' }}" wire:click="chooseFacility({{ $f->id }})"
                        @class(['h-[38px] rounded-lg', 'bg-white font-semibold shadow-[0_1px_2px_rgba(0,0,0,0.08)]' => $f->id === $facility->id, 'text-muted font-medium' => $f->id !== $facility->id])>
                        {{ $f->name }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($notice)<p class="notice mx-5 mt-4" role="status">{{ $notice }}</p>@endif
    @if ($error && ! $selectedResource)<p class="error mx-5 mt-4" role="alert">{{ $error }}</p>@endif

    @if (empty($grid['rows']))
        <p class="px-5 py-10 text-center text-muted">{{ $facility->name }} is closed on {{ $day->format('l') }}s.</p>
    @else
        <div class="overflow-x-auto">
            <div class="min-w-fit px-4 pt-3 pb-4">
                <div class="grid gap-1 pb-1 text-[12.5px] font-medium text-muted" style="grid-template-columns: 48px repeat({{ $grid['resources']->count() }}, minmax(62px, 1fr))">
                    <span></span>
                    @foreach ($grid['resources'] as $r)<span class="text-center">{{ $r->name }}</span>@endforeach
                </div>

                @php($upcoming = array_values(array_filter($grid['rows'], fn ($r) => ! $r['past'])))
                @php($passed = count($grid['rows']) - count($upcoming))
                @if (! $upcoming)
                    <p class="py-8 text-center text-muted">{{ $facility->name }} is done for today. <button type="button" wire:click="shiftDay(1)" class="text-club font-medium underline">See tomorrow</button></p>
                @elseif ($passed)
                    <p class="py-2 text-[12.5px] text-faint">{{ $passed }} earlier {{ \Illuminate\Support\Str::plural('slot', $passed) }} today {{ $passed === 1 ? 'has' : 'have' }} passed.</p>
                @endif
                <div class="flex flex-col gap-1">
                    @foreach ($upcoming as $row)
                        @php($t = $row['time']->format('H:i'))
                        <div class="grid gap-1 items-center" style="grid-template-columns: 48px repeat({{ $grid['resources']->count() }}, minmax(62px, 1fr))" wire:key="row-{{ $t }}">
                            <span @class(['text-[13px] tabular-nums', 'font-semibold text-ink' => $time === $t, 'text-muted' => $time !== $t])>
                                {{ $t }}@if ($row['peak'])<span class="sr-only"> (peak)</span>@endif
                            </span>
                            @foreach ($row['cells'] as $cell)
                                @php($isSelected = $resourceId === $cell['resource']->id && $time === $t)
                                @switch($cell['state'])
                                    @case('free')
                                        <button type="button" wire:click="select({{ $cell['resource']->id }}, '{{ $t }}')"
                                            aria-label="Book {{ $cell['resource']->name }} at {{ $t }}" aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                            @class(['h-11 rounded-lg text-club', 'border-2 border-club bg-club-soft font-semibold' => $isSelected, 'border border-club-line bg-white font-medium hover:bg-club-soft' => ! $isSelected])>
                                            {{ $isSelected ? 'Selected' : 'Free' }}
                                        </button>
                                        @break
                                    @case('mine')
                                        <div class="h-11 rounded-lg bg-club text-white text-[13px] font-medium flex items-center justify-center">Yours</div>
                                        @break
                                    @case('blocked')
                                        <div class="h-11 rounded-lg bg-fill text-faint text-[13px] flex items-center justify-center" title="{{ $cell['block']->reason }}">Closed</div>
                                        @break
                                    @case('past')
                                        <div class="h-11 rounded-lg text-faint text-[13px] flex items-center justify-center">–</div>
                                        @break
                                    @default
                                        @if ($row['full'] && $loop->last && $day->copy()->setTimeFromTimeString($t)->isFuture())
                                            @if ($row['waitlisted'])
                                                <div class="h-11 rounded-lg border border-dashed border-club-line text-club text-[13px] flex items-center justify-center" aria-label="On waitlist for {{ $t }}">Waiting</div>
                                            @else
                                                <button type="button" wire:click="joinWaitlist('{{ $t }}')" aria-label="Join waitlist for {{ $t }}" class="h-11 rounded-lg border border-dashed border-[#b9c2bd] text-muted text-[13px] hover:bg-fill">Waitlist</button>
                                            @endif
                                        @else
                                            <div class="h-11 rounded-lg bg-fill text-faint text-[13px] flex items-center justify-center">Booked</div>
                                        @endif
                                @endswitch
                            @endforeach
                        </div>
                    @endforeach
                </div>

                @if ($facility->peakLabel())
                    <p class="mt-3 text-[12.5px] text-muted leading-relaxed">
                        Peak hours {{ $facility->peakLabel() }}. You can hold {{ $facility->max_peak_per_week }} peak bookings a week; you have {{ $peakLeft }} left that week.
                    </p>
                @endif
            </div>
        </div>
    @endif

    @if ($selectedResource && $selectedStart)
        <div class="sticky bottom-[49px] mt-auto border-t border-line bg-white px-5 pt-4 pb-5 flex flex-col gap-3">
            <div>
                <div class="font-display font-semibold text-[17px]">{{ $selectedResource->name }}, {{ $selectedStart->format('H:i') }}–{{ $selectedStart->copy()->addMinutes($facility->slot_minutes)->format('H:i') }}</div>
                <div class="text-[13px] text-muted mt-0.5">
                    Free cancellation until {{ $cutoff->isSameDay($selectedStart) ? $cutoff->format('H:i') : $cutoff->format('D H:i') }}
                </div>
            </div>
            @if ($error)<p class="error" role="alert">{{ $error }}</p>@endif
            <div class="grid grid-cols-[auto_1fr] gap-2">
                <button type="button" wire:click="clearSelection" class="btn">Cancel</button>
                <button type="button" wire:click="book" wire:loading.attr="disabled" class="btn-primary h-[50px] text-[15px]">Book court</button>
            </div>
        </div>
    @endif
</div>
