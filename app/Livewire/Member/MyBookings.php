<?php

namespace App\Livewire\Member;

use App\Exceptions\BookingRefused;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\WaitlistEntry;
use App\Services\BookingRules;
use App\Services\BookingService;
use App\Services\Waitlist;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class MyBookings extends Component
{
    #[Url]
    public string $tab = 'upcoming';

    public ?string $notice = null;

    public ?string $error = null;

    public ?int $confirmingCancel = null;

    public function cancel(int $id, BookingService $bookings): void
    {
        $booking = auth()->user()->bookings()->with('resource.facility')->findOrFail($id);
        $late = ! $booking->canCancelFreely();

        $bookings->cancel($booking, auth()->user());

        $this->confirmingCancel = null;
        $this->notice = $late
            ? 'Cancelled. Because it was after the cut-off, it counts as a missed booking.'
            : 'Cancelled. No charge, nothing counted against you.';
    }

    public function accept(int $id, Waitlist $waitlist, BookingService $bookings): void
    {
        $entry = auth()->user()->waitlistEntries()->findOrFail($id);

        try {
            $booking = $waitlist->accept($entry, $bookings);
            $this->notice = "It's yours: {$booking->resource->name} at {$booking->starts_at->format('H:i')}.";
        } catch (BookingRefused $e) {
            $this->error = $e->getMessage();
        }
    }

    public function pass(int $id, Waitlist $waitlist): void
    {
        $waitlist->pass(auth()->user()->waitlistEntries()->findOrFail($id));
        $this->notice = 'Passed. The court has gone to the next person in line.';
    }

    public function leave(int $id, Waitlist $waitlist): void
    {
        $waitlist->leave(auth()->user()->waitlistEntries()->findOrFail($id));
    }

    public function render(BookingRules $rules)
    {
        $user = auth()->user();

        $offers = $user->waitlistEntries()->with('offeredResource')
            ->where('status', WaitlistEntry::OFFERED)
            ->where('offer_expires_at', '>', now())
            ->orderBy('starts_at')->get();

        $waiting = $user->waitlistEntries()->with('facility')
            ->where('status', WaitlistEntry::WAITING)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')->get();

        $upcoming = $user->bookings()->upcoming()->with('resource.facility')->orderBy('starts_at')->get();

        $usage = Facility::orderBy('sort')->get()->map(fn (Facility $f) => [
            'facility' => $f,
            'active' => $rules->activeCount($user, $f),
            'peak' => $rules->peakCountInWeek($user, $f, now()),
            'paused' => $rules->pausedUntil($user, $f),
        ])->filter(fn ($u) => $u['active'] > 0 || $u['peak'] > 0 || $u['paused']);

        $past = $user->bookings()->with('resource')
            ->where(fn ($q) => $q->where('starts_at', '<', now())->orWhere('status', '!=', Booking::CONFIRMED))
            ->latest('starts_at')->limit(30)->get();

        return view('livewire.member.my-bookings', compact('offers', 'waiting', 'upcoming', 'usage', 'past'))
            ->title('My bookings');
    }
}
