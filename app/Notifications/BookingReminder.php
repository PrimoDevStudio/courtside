<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingReminder extends Notification implements ShouldQueue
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
        $when = $b->starts_at->isToday() ? 'today' : ($b->starts_at->isTomorrow() ? 'tomorrow' : $b->starts_at->format('l j F'));

        $mail = (new MailMessage)
            ->subject("Reminder: {$b->resource->facility->name}, {$b->resource->name} {$when} at {$b->starts_at->format('H:i')}")
            ->line("You're booked on {$b->resource->name} ({$b->resource->facility->name}) {$when} from {$b->starts_at->format('H:i')} to {$b->ends_at->format('H:i')}.");

        $mail = $b->canCancelFreely()
            ? $mail->line("Can't make it? Cancel before ".$b->freeCancellationUntil()->format('D H:i').' so someone else can use the slot.')
            : $mail->line("Can't make it? Cancelling still frees the slot for someone else.");

        return $mail->action('View my bookings', route('bookings'))->salutation(Settings::estateName());
    }
}
