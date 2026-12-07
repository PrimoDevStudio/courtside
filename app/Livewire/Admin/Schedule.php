<?php

namespace App\Livewire\Admin;

use App\Exceptions\BookingRefused;
use App\Models\Block;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Resource;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\Availability;
use App\Services\BookingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Schedule extends Component
{
    #[Url(as: 'f')]
    public ?int $facilityId = null;

    #[Url(as: 'd')]
    public string $date = '';

    /** The cell the admin clicked: "resourceId|H:i". */
    public ?string $cell = null;

    public ?int $bookingId = null;

    public ?int $memberId = null;

    public string $label = '';

    public string $blockReason = 'Maintenance';

    public int $blockSlots = 1;

    public int $blockWeeks = 1;

    public ?string $error = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->facilityId ??= Facility::active()->value('id');
        $this->date = $this->date ?: today()->toDateString();
    }

    public function shiftDay(int $days): void
    {
        $this->date = Carbon::parse($this->date)->addDays($days)->toDateString();
        $this->closePanel();
    }

    public function today(): void
    {
        $this->date = today()->toDateString();
        $this->closePanel();
    }

    public function openCell(int $resourceId, string $time): void
    {
        $this->closePanel();
        $this->cell = $resourceId.'|'.$time;
    }

    public function openBooking(int $id): void
    {
        $this->closePanel();
        $this->bookingId = $id;
    }

    public function closePanel(): void
    {
        $this->cell = null;
        $this->bookingId = null;
        $this->memberId = null;
        $this->label = '';
        $this->error = null;
    }

    public function bookForMember(BookingService $bookings): void
    {
        [$resourceId, $time] = explode('|', (string) $this->cell);
        $resource = Resource::findOrFail($resourceId);

        // Admin bookings without a member (squad sessions, lessons) are held by the admin.
        $member = $this->memberId ? User::findOrFail($this->memberId) : auth()->user();

        try {
            $bookings->book($member, $resource, Carbon::parse($this->date.' '.$time), $this->label ?: null);
            $this->notice = "Booked {$resource->name} at {$time} for ".($this->label ?: $member->name).'.';
            $this->closePanel();
        } catch (BookingRefused $e) {
            $this->error = $e->getMessage();
        }
    }

    public function block(): void
    {
        $this->validate([
            'blockSlots' => 'required|integer|min:1|max:30',
            'blockWeeks' => 'required|integer|min:1|max:52',
            'blockReason' => 'nullable|string|max:40',
        ]);

        [$resourceId, $time] = explode('|', (string) $this->cell);
        $resource = Resource::with('facility')->findOrFail($resourceId);
        $start = Carbon::parse($this->date.' '.$time);
        $step = $resource->facility->slot_minutes + $resource->facility->buffer_minutes;
        $length = $step * $this->blockSlots - $resource->facility->buffer_minutes;
        $series = $this->blockWeeks > 1 ? (string) Str::uuid() : null;
        $overlapping = 0;

        foreach (range(0, $this->blockWeeks - 1) as $week) {
            $from = $start->copy()->addWeeks($week);
            $to = $from->copy()->addMinutes($length);

            Block::create([
                'resource_id' => $resource->id,
                'starts_at' => $from,
                'ends_at' => $to,
                'reason' => $this->blockReason ?: 'Closed',
                'series' => $series,
                'created_by' => auth()->id(),
            ]);

            $overlapping += Booking::confirmed()->where('resource_id', $resource->id)
                ->where('starts_at', '<', $to)->where('ends_at', '>', $from)->count();
        }

        $this->notice = $this->blockWeeks > 1
            ? "{$resource->name} closed from {$time} every {$start->format('l')} for {$this->blockWeeks} weeks."
            : "{$resource->name} closed from {$time}.";

        if ($overlapping) {
            $this->notice .= " {$overlapping} existing ".Str::plural('booking', $overlapping).' overlap and were kept; cancel them from the schedule if needed.';
        }

        $this->closePanel();
        $this->blockWeeks = 1;
    }

    public function unblock(int $id): void
    {
        Block::findOrFail($id)->delete();
        $this->notice = 'Reopened.';
    }

    public function unblockSeries(int $id): void
    {
        $block = Block::findOrFail($id);
        $removed = Block::where('series', $block->series)->where('starts_at', '>=', $block->starts_at)->delete();
        $this->notice = "Reopened this and the following {$removed} ".Str::plural('week', $removed).'.';
    }

    public function cancelBooking(BookingService $bookings): void
    {
        $booking = Booking::findOrFail($this->bookingId);
        $bookings->cancel($booking, auth()->user());
        $this->notice = 'Booking cancelled. The member has been freed up and the waitlist notified.';
        $this->closePanel();
    }

    public function markNoShow(BookingService $bookings): void
    {
        $bookings->markNoShow(Booking::findOrFail($this->bookingId));
        $this->notice = 'Marked as a no-show.';
        $this->closePanel();
    }

    public function render(Availability $availability)
    {
        if (! $this->facilityId) {
            return view('livewire.empty-facilities', ['admin' => true])->title('Schedule');
        }

        $facility = Facility::active()->with('openingHours')->findOrFail($this->facilityId);
        $day = Carbon::parse($this->date);
        $grid = $availability->grid($facility, $day);

        $dayBookings = Booking::confirmed()->whereIn('resource_id', $grid['resources']->pluck('id'))
            ->whereDate('starts_at', $day)->count();

        $cells = collect($grid['rows'])->flatMap(fn ($r) => collect($r['cells'])->map(fn ($c) => $c + ['peak' => $r['peak']]));
        $bookable = $cells->where('state', '!=', Availability::BLOCKED);
        $filled = $bookable->filter(fn ($c) => $c['booking'] !== null);
        $peakCells = $bookable->where('peak', true);
        $percent = fn ($part, $whole) => $whole->count() ? (int) round($part->count() / $whole->count() * 100) : 0;

        $stats = [
            ['Bookings', $dayBookings],
            ['Occupancy', $percent($filled, $bookable).'%'],
            ['Peak occupancy', $peakCells->count() ? $percent($peakCells->filter(fn ($c) => $c['booking'] !== null), $peakCells).'%' : 'No peak'],
            ['Closed slots', $cells->where('state', Availability::BLOCKED)->count()],
            ['On waitlist', WaitlistEntry::where('facility_id', $facility->id)->where('status', WaitlistEntry::WAITING)->whereDate('starts_at', $day)->count()],
        ];

        $selected = $this->bookingId ? Booking::with(['user.unit', 'resource'])->find($this->bookingId) : null;
        $cellResource = $this->cell ? Resource::find(explode('|', $this->cell)[0]) : null;

        return view('livewire.admin.schedule', [
            'facility' => $facility,
            'facilities' => Facility::active()->get(),
            'grid' => $grid,
            'day' => $day,
            'dayBookings' => $dayBookings,
            'stats' => $stats,
            'selected' => $selected,
            'cellResource' => $cellResource,
            'cellTime' => $this->cell ? explode('|', $this->cell)[1] : null,
            'members' => $this->cell ? User::with('unit')->where('role', 'member')->orderBy('name')->get() : collect(),
        ])->title('Schedule');
    }
}
