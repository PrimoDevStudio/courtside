<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Notifications\BookingReminder;
use App\Support\Settings;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'bookings:remind';

    protected $description = 'Email members about bookings coming up within the reminder window';

    public function handle(): int
    {
        $hours = (int) Settings::get('reminder_hours', 24);

        if ($hours === 0) {
            return self::SUCCESS;
        }

        $sent = 0;

        Booking::upcoming()->with(['user', 'resource.facility'])
            ->whereNull('reminded_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addHours($hours))
            ->each(function (Booking $booking) use ($hours, &$sent) {
                // Booked inside the window: the confirmation email went out moments ago, so skip it.
                if ($booking->created_at->gt($booking->starts_at->copy()->subHours($hours))) {
                    $booking->forceFill(['reminded_at' => now()])->saveQuietly();

                    return;
                }

                $booking->user->notify(new BookingReminder($booking));
                $booking->forceFill(['reminded_at' => now()])->saveQuietly();
                $sent++;
            });

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
