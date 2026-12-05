<?php

namespace App\Services;

use App\Exceptions\BookingRefused;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Resource;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Decides whether a member may book a slot. Kept free of side effects so
 * every rule can be tested on its own.
 */
class BookingRules
{
    public function check(User $user, Resource $resource, CarbonInterface $start): void
    {
        $facility = $resource->facility;
        $now = now();

        if (! $resource->active) {
            throw new BookingRefused('inactive', "{$resource->name} is not available for booking.");
        }

        if (! $facility->isSlotStart($start)) {
            throw new BookingRefused('not_a_slot', 'That is not a bookable time.');
        }

        if ($start->lt($now)) {
            throw new BookingRefused('past', 'That time has already passed.');
        }

        $lastDay = $now->copy()->startOfDay()->addDays($facility->booking_window_days)->endOfDay();
        if ($start->gt($lastDay)) {
            throw new BookingRefused('outside_window', "You can book up to {$facility->booking_window_days} days ahead.");
        }

        $end = $start->copy()->addMinutes($facility->slot_minutes);

        if ($resource->blocks()->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists()) {
            throw new BookingRefused('blocked', "{$resource->name} is closed at that time.");
        }

        if ($user->isAdmin()) {
            return;
        }

        if ($pausedUntil = $this->pausedUntil($user, $facility)) {
            throw new BookingRefused('paused', 'Booking is paused until '.$pausedUntil->format('D j M').' because of missed bookings.');
        }

        $overlap = $user->bookings()->confirmed()
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->exists();
        if ($overlap) {
            throw new BookingRefused('overlap', 'You already have a booking at that time.');
        }

        $active = $this->activeCount($user, $facility);
        if ($active >= $facility->max_active_per_member) {
            throw new BookingRefused('limit', "You can hold {$facility->max_active_per_member} upcoming bookings at a time.");
        }

        if ($facility->isPeak($start) && $this->peakCountInWeek($user, $facility, $start) >= $facility->max_peak_per_week) {
            throw new BookingRefused('peak_limit', "You have used your {$facility->max_peak_per_week} peak slots for that week.");
        }
    }

    public function activeCount(User $user, Facility $facility): int
    {
        return $user->bookings()->upcoming()
            ->whereHas('resource', fn ($q) => $q->where('facility_id', $facility->id))
            ->count();
    }

    public function peakCountInWeek(User $user, Facility $facility, CarbonInterface $day): int
    {
        return $user->bookings()->confirmed()
            ->where('is_peak', true)
            ->whereBetween('starts_at', [$day->copy()->startOfWeek(), $day->copy()->endOfWeek()])
            ->whereHas('resource', fn ($q) => $q->where('facility_id', $facility->id))
            ->count();
    }

    /**
     * Members who reach the no-show limit inside the window cannot book until
     * the pause, counted from their latest miss, has passed.
     */
    public function pausedUntil(User $user, Facility $facility): ?Carbon
    {
        if ($facility->no_show_limit === 0) {
            return null;
        }

        $misses = $user->bookings()
            ->whereIn('status', [Booking::NO_SHOW, Booking::LATE_CANCELLED])
            ->where('starts_at', '>=', now()->subDays($facility->no_show_window_days))
            ->whereHas('resource', fn ($q) => $q->where('facility_id', $facility->id))
            ->orderByDesc('starts_at')
            ->pluck('starts_at');

        if ($misses->count() < $facility->no_show_limit) {
            return null;
        }

        $until = Carbon::parse($misses->first())->addDays($facility->no_show_pause_days);

        return $until->isFuture() ? $until : null;
    }
}
