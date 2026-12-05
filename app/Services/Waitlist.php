<?php

namespace App\Services;

use App\Exceptions\BookingRefused;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Resource;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Notifications\WaitlistOffer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Members join the waitlist for a time at a facility, not a specific court.
 * When any court frees up, the first member in line gets a held offer.
 */
class Waitlist
{
    public function join(User $user, Facility $facility, CarbonInterface $start): WaitlistEntry
    {
        if ($start->isPast()) {
            throw new BookingRefused('past', 'That time has already passed.');
        }

        return WaitlistEntry::firstOrCreate(
            ['facility_id' => $facility->id, 'user_id' => $user->id, 'starts_at' => $start],
            ['status' => WaitlistEntry::WAITING],
        );
    }

    public function leave(WaitlistEntry $entry): void
    {
        $entry->update(['status' => WaitlistEntry::CANCELLED]);
    }

    public function closeFor(User $user, Facility $facility, CarbonInterface $start): void
    {
        WaitlistEntry::where(['facility_id' => $facility->id, 'user_id' => $user->id])
            ->where('starts_at', $start)
            ->whereIn('status', [WaitlistEntry::WAITING, WaitlistEntry::OFFERED])
            ->update(['status' => WaitlistEntry::ACCEPTED]);
    }

    /**
     * Offer a freed court to the next member waiting for that time. Returns
     * the offer, or null when nobody is waiting.
     */
    public function offerFreedSlot(Resource $resource, CarbonInterface $start): ?WaitlistEntry
    {
        $facility = $resource->facility;

        $holdUntil = now()->addMinutes($facility->waitlist_hold_minutes);
        if ($holdUntil->gt($start)) {
            $holdUntil = $start->copy();
        }

        $entry = DB::transaction(function () use ($facility, $resource, $start, $holdUntil) {
            // Someone already holds an offer on this court for this time.
            $held = WaitlistEntry::where('offered_resource_id', $resource->id)
                ->where('starts_at', $start)
                ->where('status', WaitlistEntry::OFFERED)
                ->where('offer_expires_at', '>', now())
                ->exists();

            if ($held || $start->lte(now())) {
                return null;
            }

            $next = WaitlistEntry::where('facility_id', $facility->id)
                ->where('starts_at', $start)
                ->where('status', WaitlistEntry::WAITING)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            $next?->update([
                'status' => WaitlistEntry::OFFERED,
                'offered_resource_id' => $resource->id,
                'offer_expires_at' => $holdUntil,
            ]);

            return $next;
        });

        $entry?->user->notify(new WaitlistOffer($entry));

        return $entry;
    }

    public function accept(WaitlistEntry $entry, BookingService $bookings): Booking
    {
        if (! $entry->isLiveOffer()) {
            throw new BookingRefused('offer_expired', 'This offer has expired.');
        }

        $booking = $bookings->book($entry->user, $entry->offeredResource, $entry->starts_at);
        $entry->update(['status' => WaitlistEntry::ACCEPTED]);

        return $booking;
    }

    public function pass(WaitlistEntry $entry): void
    {
        if ($entry->status !== WaitlistEntry::OFFERED) {
            return;
        }

        $resource = $entry->offeredResource;
        $entry->update(['status' => WaitlistEntry::PASSED]);
        $this->offerFreedSlot($resource, $entry->starts_at);
    }

    /**
     * Expire offers nobody answered and pass the court down the line.
     * Runs every minute from the scheduler.
     */
    public function expireOffers(): int
    {
        $expired = WaitlistEntry::with('offeredResource.facility')
            ->where('status', WaitlistEntry::OFFERED)
            ->where('offer_expires_at', '<=', now())
            ->get();

        foreach ($expired as $entry) {
            $entry->update(['status' => WaitlistEntry::EXPIRED]);

            if ($entry->offeredResource && $entry->starts_at->isFuture()) {
                $this->offerFreedSlot($entry->offeredResource, $entry->starts_at);
            }
        }

        return $expired->count();
    }
}
