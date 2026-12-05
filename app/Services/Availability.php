<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use App\Models\WaitlistEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the availability grid for one facility on one day: a row per slot,
 * a cell per court.
 */
class Availability
{
    public const FREE = 'free';

    public const BOOKED = 'booked';

    public const MINE = 'mine';

    public const BLOCKED = 'blocked';

    public const PAST = 'past';

    /**
     * @return array{resources: Collection, rows: list<array{time: Carbon, peak: bool, cells: list<array>}>}
     */
    public function grid(Facility $facility, CarbonInterface $date, ?User $viewer = null): array
    {
        $facility->loadMissing(['resources' => fn ($q) => $q->where('active', true), 'openingHours']);
        $resources = $facility->resources;
        $slots = $facility->slotsOn($date);

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();
        $ids = $resources->pluck('id');

        $bookings = Booking::with('user.unit')->confirmed()
            ->whereIn('resource_id', $ids)
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->get()
            ->keyBy(fn (Booking $b) => $b->resource_id.'@'.$b->starts_at->format('H:i'));

        $blocks = Block::whereIn('resource_id', $ids)
            ->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart)
            ->get()->groupBy('resource_id');

        $myWaitlist = $viewer
            ? WaitlistEntry::where('facility_id', $facility->id)->where('user_id', $viewer->id)
                ->whereIn('status', [WaitlistEntry::WAITING, WaitlistEntry::OFFERED])
                ->whereBetween('starts_at', [$dayStart, $dayEnd])
                ->get()->keyBy(fn ($w) => $w->starts_at->format('H:i'))
            : collect();

        $rows = [];
        foreach ($slots as $time) {
            $end = $time->copy()->addMinutes($facility->slot_minutes);
            $cells = [];

            foreach ($resources as $resource) {
                $booking = $bookings->get($resource->id.'@'.$time->format('H:i'));
                $block = ($blocks[$resource->id] ?? collect())
                    ->first(fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($time));

                $state = match (true) {
                    $block !== null => self::BLOCKED,
                    $booking && $viewer && $booking->user_id === $viewer->id => self::MINE,
                    $booking !== null => self::BOOKED,
                    $time->lte(now()) => self::PAST,
                    default => self::FREE,
                };

                $cells[] = [
                    'resource' => $resource,
                    'state' => $state,
                    'booking' => $booking,
                    'block' => $block,
                ];
            }

            $rows[] = [
                'time' => $time,
                'peak' => $facility->isPeak($time),
                'past' => $time->lte(now()),
                'cells' => $cells,
                'full' => collect($cells)->every(fn ($c) => $c['state'] !== self::FREE),
                'waitlisted' => $myWaitlist->has($time->format('H:i')),
            ];
        }

        return ['resources' => $resources, 'rows' => $rows];
    }
}
