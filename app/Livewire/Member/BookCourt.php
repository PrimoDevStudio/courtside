<?php

namespace App\Livewire\Member;

use App\Exceptions\BookingRefused;
use App\Models\Facility;
use App\Models\Resource;
use App\Services\Availability;
use App\Services\BookingRules;
use App\Services\BookingService;
use App\Services\Waitlist;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class BookCourt extends Component
{
    #[Url(as: 'f')]
    public ?int $facilityId = null;

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'free')]
    public bool $onlyFree = false;

    public ?int $resourceId = null;

    public ?string $time = null;

    public ?string $error = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->facilityId ??= Facility::active()->value('id');
        $this->date = $this->date ?: today()->toDateString();
    }

    public function facility(): Facility
    {
        return Facility::active()->with('openingHours')->findOrFail($this->facilityId);
    }

    public function day(): Carbon
    {
        return Carbon::parse($this->date);
    }

    public function shiftDay(int $days): void
    {
        $target = $this->day()->addDays($days);
        $last = today()->addDays($this->facility()->booking_window_days);

        if ($target->lt(today()) || $target->gt($last)) {
            return;
        }

        $this->date = $target->toDateString();
        $this->clearSelection();
    }

    public function pickDay(string $date): void
    {
        $target = Carbon::parse($date)->startOfDay();

        if ($target->lt(today()) || $target->gt(today()->addDays($this->facility()->booking_window_days))) {
            return;
        }

        $this->date = $target->toDateString();
        $this->clearSelection();
    }

    public function chooseFacility(int $id): void
    {
        $this->facilityId = $id;
        $this->clearSelection();
    }

    public function select(int $resourceId, string $time): void
    {
        $this->resourceId = $resourceId;
        $this->time = $time;
        $this->error = null;
        $this->notice = null;
    }

    public function clearSelection(): void
    {
        $this->resourceId = null;
        $this->time = null;
        $this->error = null;
    }

    public function book(BookingService $bookings): void
    {
        if (! $this->resourceId || ! $this->time) {
            return;
        }

        $resource = Resource::where('facility_id', $this->facilityId)->findOrFail($this->resourceId);

        try {
            $booking = $bookings->book(auth()->user(), $resource, Carbon::parse($this->date.' '.$this->time));
            $this->notice = "Booked {$resource->name} at {$booking->starts_at->format('H:i')}. A confirmation is on its way.";
            $this->resourceId = null;
            $this->time = null;
        } catch (BookingRefused $e) {
            $this->error = $e->getMessage();
        }
    }

    public function joinWaitlist(string $time, Waitlist $waitlist): void
    {
        try {
            $waitlist->join(auth()->user(), $this->facility(), Carbon::parse($this->date.' '.$time));
            $this->notice = "You're on the waitlist for {$time}. We'll email you if a court opens up.";
        } catch (BookingRefused $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(Availability $availability, BookingRules $rules)
    {
        if (! $this->facilityId) {
            return view('livewire.empty-facilities', ['admin' => auth()->user()->isAdmin()])->title('Book');
        }

        $facility = $this->facility();
        $day = $this->day();
        $user = auth()->user();

        $selectedResource = $this->resourceId ? $facility->resources()->find($this->resourceId) : null;
        $selectedStart = $this->time ? Carbon::parse($this->date.' '.$this->time) : null;

        $peakLeft = null;
        if ($facility->peak_starts) {
            $peakLeft = max(0, $facility->max_peak_per_week - $rules->peakCountInWeek($user, $facility, $day));
        }

        $days = collect(range(0, $facility->booking_window_days))
            ->map(fn ($i) => today()->addDays($i))
            ->map(fn ($d) => ['date' => $d, 'open' => $facility->hoursOn($d) !== null]);

        $nextHere = $user->bookings()->upcoming()->with('resource')
            ->whereHas('resource', fn ($q) => $q->where('facility_id', $facility->id))
            ->orderBy('starts_at')->first();

        return view('livewire.member.book-court', [
            'days' => $days,
            'nextHere' => $nextHere,
            'active' => $rules->activeCount($user, $facility),
            'paused' => $rules->pausedUntil($user, $facility),
            'facility' => $facility,
            'facilities' => Facility::active()->get(),
            'grid' => $availability->grid($facility, $day, $user),
            'day' => $day,
            'canGoBack' => $day->gt(today()),
            'canGoForward' => $day->lt(today()->addDays($facility->booking_window_days)),
            'selectedResource' => $selectedResource,
            'selectedStart' => $selectedStart,
            'cutoff' => $selectedStart?->copy()->subMinutes($facility->cancel_cutoff_minutes),
            'peakLeft' => $peakLeft,
        ])->title('Book a court');
    }
}
