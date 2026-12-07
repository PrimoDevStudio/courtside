<?php

namespace App\Livewire\Member;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\WaitlistEntry;
use App\Services\Availability;
use App\Services\BookingService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Home extends Component
{
    public ?string $notice = null;

    public bool $confirmingCancel = false;

    public function cancelNext(BookingService $bookings): void
    {
        $booking = auth()->user()->bookings()->upcoming()->with('resource.facility')->orderBy('starts_at')->first();

        if (! $booking) {
            return;
        }

        $late = ! $booking->canCancelFreely();
        $bookings->cancel($booking, auth()->user());

        $this->confirmingCancel = false;
        $this->notice = $late
            ? 'Cancelled. It was after the cut-off, so it counts as a no-show.'
            : 'Cancelled. Nothing counted against you.';
    }

    public function render(Availability $availability)
    {
        $user = auth()->user();
        $upcoming = $user->bookings()->upcoming()->with('resource.facility')->orderBy('starts_at')->limit(4)->get();

        $month = fn ($from, $to) => $user->bookings()
            ->whereIn('status', [Booking::CONFIRMED, Booking::NO_SHOW])
            ->whereBetween('starts_at', [$from, $to]);

        $thisMonth = $month(now()->startOfMonth(), now()->endOfMonth())->get();
        $lastMonth = $month(now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth())->get();
        $length = fn ($b) => $b->starts_at->diffInMinutes($b->ends_at);

        $offers = $user->waitlistEntries()->where('status', WaitlistEntry::OFFERED)
            ->where('offer_expires_at', '>', now())->count();

        $facilities = Facility::with(['openingHours', 'resources' => fn ($q) => $q->where('active', true)])
            ->orderBy('sort')->get()
            ->map(function (Facility $facility) use ($availability, $user) {
                $grid = $availability->grid($facility, today(), $user);
                $free = 0;
                $nextFree = null;
                foreach ($grid['rows'] as $row) {
                    $count = collect($row['cells'])->where('state', Availability::FREE)->count();
                    $free += $count;
                    if ($count && ! $nextFree) {
                        $nextFree = $row['time'];
                    }
                }

                return [
                    'facility' => $facility,
                    'hours' => $facility->hoursOn(today()),
                    'free' => $free,
                    'nextFree' => $nextFree,
                ];
            });

        return view('livewire.member.home', [
            'user' => $user,
            'next' => $upcoming->first(),
            'later' => $upcoming->slice(1),
            'sessions' => $thisMonth->count(),
            'minutes' => (int) $thisMonth->sum($length),
            'lastMonth' => $lastMonth->count(),
            'lastMinutes' => (int) $lastMonth->sum($length),
            'offers' => $offers,
            'facilities' => $facilities,
        ])->title('Home');
    }
}
