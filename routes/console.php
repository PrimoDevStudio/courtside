<?php

use App\Services\Waitlist;
use Illuminate\Support\Facades\Schedule;

// Pass unanswered waitlist offers to the next person in line.
Schedule::call(fn () => app(Waitlist::class)->expireOffers())->everyMinute()->name('expire-waitlist-offers')->withoutOverlapping();
