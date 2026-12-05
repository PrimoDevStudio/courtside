<?php

namespace Tests\Feature;

use App\Exceptions\BookingRefused;
use App\Models\Booking;
use App\Models\WaitlistEntry;
use App\Notifications\BookingConfirmed;
use App\Notifications\WaitlistOffer;
use App\Services\BookingService;
use App\Services\Waitlist;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CancellationAndWaitlistTest extends TestCase
{
    private function bookings(): BookingService
    {
        return app(BookingService::class);
    }

    private function waitlist(): Waitlist
    {
        return app(Waitlist::class);
    }

    public function test_cancelling_before_the_cutoff_is_free(): void
    {
        $booking = $this->bookings()->book($this->member(), $this->courtA, $this->at('17:15'));

        $this->bookings()->cancel($booking);

        $this->assertSame(Booking::CANCELLED, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->slot_key);
    }

    public function test_cancelling_after_the_cutoff_counts_as_a_no_show(): void
    {
        $booking = $this->bookings()->book($this->member(), $this->courtA, $this->at('10:30'));

        $this->bookings()->cancel($booking);

        $this->assertSame(Booking::LATE_CANCELLED, $booking->fresh()->status);
    }

    public function test_admin_cancellations_never_count_against_the_member(): void
    {
        $booking = $this->bookings()->book($this->member(), $this->courtA, $this->at('10:30'));

        $this->bookings()->cancel($booking, $this->admin());

        $this->assertSame(Booking::CANCELLED, $booking->fresh()->status);
    }

    public function test_a_cancelled_slot_can_be_booked_again(): void
    {
        $booking = $this->bookings()->book($this->member(), $this->courtA, $this->at('17:15'));
        $this->bookings()->cancel($booking);

        $again = $this->bookings()->book($this->member(), $this->courtA, $this->at('17:15'));

        $this->assertTrue($again->isConfirmed());
    }

    public function test_a_freed_court_is_offered_to_the_first_member_waiting(): void
    {
        $holderA = $this->member();
        $holderB = $this->member();
        $first = $this->member();
        $second = $this->member();

        $a = $this->bookings()->book($holderA, $this->courtA, $this->at('19:30'));
        $this->bookings()->book($holderB, $this->courtB, $this->at('19:30'));

        $this->waitlist()->join($first, $this->facility, $this->at('19:30'));
        $this->waitlist()->join($second, $this->facility, $this->at('19:30'));

        $this->bookings()->cancel($a);

        $offer = WaitlistEntry::where('user_id', $first->id)->first();
        $this->assertSame(WaitlistEntry::OFFERED, $offer->status);
        $this->assertSame($this->courtA->id, $offer->offered_resource_id);
        $this->assertSame('09:30', $offer->offer_expires_at->format('H:i'));
        $this->assertSame(WaitlistEntry::WAITING, WaitlistEntry::where('user_id', $second->id)->value('status'));
        Notification::assertSentTo($first, WaitlistOffer::class);
        Notification::assertNotSentTo($second, WaitlistOffer::class);
    }

    public function test_accepting_an_offer_books_the_court(): void
    {
        [$holder, $waiter] = [$this->member(), $this->member()];
        $booking = $this->bookings()->book($holder, $this->courtA, $this->at('19:30'));
        $entry = $this->waitlist()->join($waiter, $this->facility, $this->at('19:30'));
        $this->bookings()->cancel($booking);

        $mine = $this->waitlist()->accept($entry->fresh(), $this->bookings());

        $this->assertSame($waiter->id, $mine->user_id);
        $this->assertSame(WaitlistEntry::ACCEPTED, $entry->fresh()->status);
        Notification::assertSentTo($waiter, BookingConfirmed::class);
    }

    public function test_passing_moves_the_offer_down_the_line(): void
    {
        [$holder, $first, $second] = [$this->member(), $this->member(), $this->member()];
        $booking = $this->bookings()->book($holder, $this->courtA, $this->at('19:30'));
        $e1 = $this->waitlist()->join($first, $this->facility, $this->at('19:30'));
        $e2 = $this->waitlist()->join($second, $this->facility, $this->at('19:30'));
        $this->bookings()->cancel($booking);

        $this->waitlist()->pass($e1->fresh());

        $this->assertSame(WaitlistEntry::PASSED, $e1->fresh()->status);
        $this->assertSame(WaitlistEntry::OFFERED, $e2->fresh()->status);
    }

    public function test_unanswered_offers_expire_and_move_on(): void
    {
        [$holder, $first, $second] = [$this->member(), $this->member(), $this->member()];
        $booking = $this->bookings()->book($holder, $this->courtA, $this->at('19:30'));
        $e1 = $this->waitlist()->join($first, $this->facility, $this->at('19:30'));
        $e2 = $this->waitlist()->join($second, $this->facility, $this->at('19:30'));
        $this->bookings()->cancel($booking);

        $this->travel(31)->minutes();
        $this->assertSame(1, $this->waitlist()->expireOffers());

        $this->assertSame(WaitlistEntry::EXPIRED, $e1->fresh()->status);
        $this->assertSame(WaitlistEntry::OFFERED, $e2->fresh()->status);

        $this->expectException(BookingRefused::class);
        $this->waitlist()->accept($e1->fresh(), $this->bookings());
    }

    public function test_offers_never_outlast_the_slot(): void
    {
        [$holder, $waiter] = [$this->member(), $this->member()];
        $booking = $this->bookings()->book($holder, $this->courtA, $this->at('09:45'));
        $this->waitlist()->join($waiter, $this->facility, $this->at('09:45'));

        $this->travelTo($this->at('09:30'));
        $this->bookings()->cancel($booking);

        $this->assertSame('09:45', WaitlistEntry::where('user_id', $waiter->id)->first()->offer_expires_at->format('H:i'));
    }

    public function test_booking_a_slot_yourself_closes_your_waitlist_entry(): void
    {
        $user = $this->member();
        $entry = $this->waitlist()->join($user, $this->facility, $this->at('19:30'));

        $this->bookings()->book($user, $this->courtB, $this->at('19:30'));

        $this->assertSame(WaitlistEntry::ACCEPTED, $entry->fresh()->status);
    }
}
