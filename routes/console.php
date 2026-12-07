<?php

use App\Services\Waitlist;
use Illuminate\Support\Facades\Schedule;

// Pass unanswered waitlist offers to the next person in line.
Schedule::call(fn () => app(Waitlist::class)->expireOffers())->everyMinute()->name('expire-waitlist-offers')->withoutOverlapping();

// Public demo only: start from the seeded estate every night.
Schedule::command('demo:reset')->dailyAt('03:00')->when(fn () => config('app.demo'));

// Reminder emails ahead of each booking; the window is set under Admin > Settings.
Schedule::command('bookings:remind')->everyFifteenMinutes()->withoutOverlapping()->skip(fn () => config('app.demo'));
