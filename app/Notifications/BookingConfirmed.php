<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing('resource.facility');

        return (new MailMessage)
            ->subject("Booked: {$b->resource->name}, {$b->starts_at->format('D j M H:i')}")
            ->line("You're booked on {$b->resource->name} on {$b->starts_at->format('l j F')} from {$b->starts_at->format('H:i')} to {$b->ends_at->format('H:i')}.")
            ->line('Free to cancel until '.$b->freeCancellationUntil()->format('D j M H:i').'.')
            ->action('View my bookings', route('bookings'))
            ->salutation(Settings::estateName());
    }
}
