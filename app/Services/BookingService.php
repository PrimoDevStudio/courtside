<?php

namespace App\Services;

use App\Exceptions\BookingRefused;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private BookingRules $rules,
        private Waitlist $waitlist,
    ) {}

    public function book(User $user, Resource $resource, CarbonInterface $start, ?string $label = null): Booking
    {
        $resource->loadMissing('facility.openingHours');
        $this->rules->check($user, $resource, $start);

        $facility = $resource->facility;

        try {
            $booking = DB::transaction(fn () => Booking::create([
                'resource_id' => $resource->id,
                'user_id' => $user->id,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($facility->slot_minutes),
                'is_peak' => $facility->isPeak($start),
                'status' => Booking::CONFIRMED,
                'label' => $label,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw new BookingRefused('taken', "Someone just booked {$resource->name} at {$start->format('H:i')}. Pick another slot.");
        }

        // Booking a slot you were waiting for closes your waitlist entry.
        $this->waitlist->closeFor($user, $facility, $start);

        $user->notify(new BookingConfirmed($booking));

        return $booking;
    }

    /**
     * Cancel a booking. After the cut-off it still frees the court, but it is
     * recorded as a late cancellation and counts towards the no-show limit.
     */
    public function cancel(Booking $booking, ?User $by = null): Booking
    {
        if (! $booking->isConfirmed()) {
            return $booking;
        }

        $late = ! $booking->canCancelFreely() && ! ($by?->isAdmin());

        $booking->update([
            'status' => $late ? Booking::LATE_CANCELLED : Booking::CANCELLED,
            'cancelled_at' => now(),
        ]);

        if ($booking->starts_at->isFuture()) {
            $this->waitlist->offerFreedSlot($booking->resource, $booking->starts_at);
        }

        return $booking;
    }

    public function markNoShow(Booking $booking): Booking
    {
        $booking->update(['status' => Booking::NO_SHOW]);

        return $booking;
    }

    public function move(Booking $booking, Resource $to, CarbonInterface $start, User $admin): Booking
    {
        return DB::transaction(function () use ($booking, $to, $start, $admin) {
            $this->cancel($booking, $admin);

            return $this->book($booking->user, $to, $start, $booking->label);
        });
    }
}
