<?php

namespace Tests\Feature;

use App\Exceptions\BookingRefused;
use App\Models\Block;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    private function book($user, $resource, $start): Booking
    {
        return app(BookingService::class)->book($user, $resource, $start);
    }

    private function assertRefused(string $reason, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Expected a refusal for [$reason].");
        } catch (BookingRefused $e) {
            $this->assertSame($reason, $e->reason, $e->getMessage());
        }
    }

    public function test_a_member_can_book_a_free_slot(): void
    {
        $booking = $this->book($this->member(), $this->courtA, $this->at('10:30'));

        $this->assertTrue($booking->isConfirmed());
        $this->assertSame('11:15', $booking->ends_at->format('H:i'));
        $this->assertFalse($booking->is_peak);
    }

    public function test_slots_must_line_up_with_the_grid(): void
    {
        $this->assertRefused('not_a_slot', fn () => $this->book($this->member(), $this->courtA, $this->at('10:10')));
    }

    public function test_past_and_far_future_slots_are_refused(): void
    {
        $this->assertRefused('past', fn () => $this->book($this->member(), $this->courtA, $this->at('06:00')));
        $this->assertRefused('outside_window', fn () => $this->book($this->member(), $this->courtA, $this->at('10:30', 8)));
    }

    public function test_blocked_courts_cannot_be_booked(): void
    {
        Block::create(['resource_id' => $this->courtA->id, 'starts_at' => $this->at('10:00'), 'ends_at' => $this->at('12:00'), 'reason' => 'Maintenance']);

        $this->assertRefused('blocked', fn () => $this->book($this->member(), $this->courtA, $this->at('10:30')));
        $this->assertTrue($this->book($this->member(), $this->courtB, $this->at('10:30'))->isConfirmed());
    }

    public function test_a_slot_cannot_be_booked_twice(): void
    {
        $this->book($this->member(), $this->courtA, $this->at('10:30'));

        $this->assertRefused('taken', fn () => $this->book($this->member(), $this->courtA, $this->at('10:30')));
        $this->assertSame(1, Booking::confirmed()->count());
    }

    public function test_the_database_rejects_a_duplicate_even_if_rules_are_bypassed(): void
    {
        $user = $this->member();
        Booking::create(['resource_id' => $this->courtA->id, 'user_id' => $user->id, 'starts_at' => $this->at('10:30'), 'ends_at' => $this->at('11:15')]);

        $this->expectException(UniqueConstraintViolationException::class);
        Booking::create(['resource_id' => $this->courtA->id, 'user_id' => $this->member()->id, 'starts_at' => $this->at('10:30'), 'ends_at' => $this->at('11:15')]);
    }

    public function test_a_member_cannot_be_on_two_courts_at_once(): void
    {
        $user = $this->member();
        $this->book($user, $this->courtA, $this->at('10:30'));

        $this->assertRefused('overlap', fn () => $this->book($user, $this->courtB, $this->at('10:30')));
    }

    public function test_upcoming_booking_limit(): void
    {
        $user = $this->member();
        $this->book($user, $this->courtA, $this->at('10:30'));
        $this->book($user, $this->courtA, $this->at('10:30', 1));
        $this->book($user, $this->courtA, $this->at('10:30', 2));

        $this->assertRefused('limit', fn () => $this->book($user, $this->courtA, $this->at('10:30', 3)));
    }

    public function test_peak_limit_is_per_week(): void
    {
        $user = $this->member();
        $this->book($user, $this->courtA, $this->at('17:15'));       // Wednesday
        $this->book($user, $this->courtA, $this->at('17:15', 1));    // Thursday

        $this->assertRefused('peak_limit', fn () => $this->book($user, $this->courtA, $this->at('17:15', 2)));

        // Next week has a fresh allowance. Free up the active limit first.
        Booking::query()->update(['status' => Booking::CANCELLED]);
        $this->assertTrue($this->book($user, $this->courtA, $this->at('17:15', 5))->is_peak);
    }

    public function test_repeated_no_shows_pause_booking(): void
    {
        $user = $this->member();
        foreach ([3, 10, 20] as $daysAgo) {
            Booking::create([
                'resource_id' => $this->courtA->id, 'user_id' => $user->id, 'status' => Booking::NO_SHOW,
                'starts_at' => $this->at('10:30', -$daysAgo), 'ends_at' => $this->at('11:15', -$daysAgo),
            ]);
        }

        $this->assertRefused('paused', fn () => $this->book($user, $this->courtA, $this->at('12:00')));

        // Seven days after the latest miss, the pause lifts.
        $this->travelTo($this->at('09:00', 5));
        $this->assertTrue($this->book($user, $this->courtA, $this->at('12:00'))->isConfirmed());
    }

    public function test_admins_skip_member_limits(): void
    {
        $admin = $this->admin();
        foreach (range(0, 4) as $d) {
            $this->book($admin, $this->courtA, $this->at('17:15', $d));
        }

        $this->assertSame(5, $admin->bookings()->count());
    }
}
