<?php

namespace App\Notifications;

use App\Models\WaitlistEntry;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistOffer extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public WaitlistEntry $entry) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->entry->loadMissing('offeredResource');

        return (new MailMessage)
            ->subject("A slot opened up: {$e->offeredResource->name}, {$e->starts_at->format('D H:i')}")
            ->line("{$e->offeredResource->name} is free on {$e->starts_at->format('l j F')} at {$e->starts_at->format('H:i')}, and you're first on the waitlist.")
            ->line('It is held for you until '.$e->offer_expires_at->format('H:i').'.')
            ->action('Take it', route('bookings'))
            ->salutation(Settings::estateName());
    }
}
