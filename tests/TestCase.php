<?php

namespace Tests;

use App\Models\Facility;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected Facility $facility;

    protected Resource $courtA;

    protected Resource $courtB;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        // A Wednesday morning, so "today" and the week are predictable.
        Carbon::setTestNow('2027-03-10 09:00:00');

        $this->facility = Facility::create([
            'name' => 'Squash', 'slug' => 'squash',
            'slot_minutes' => 45, 'buffer_minutes' => 0,
            'peak_starts' => '17:00', 'peak_ends' => '20:00',
            'booking_window_days' => 7, 'max_active_per_member' => 3, 'max_peak_per_week' => 2,
            'cancel_cutoff_minutes' => 120, 'no_show_limit' => 3, 'no_show_window_days' => 30,
            'no_show_pause_days' => 7, 'waitlist_hold_minutes' => 30,
        ]);
        foreach (range(0, 6) as $day) {
            $this->facility->openingHours()->create(['weekday' => $day, 'opens_at' => '06:00', 'closes_at' => '21:00']);
        }
        $this->courtA = $this->facility->resources()->create(['name' => 'Court A', 'sort' => 0]);
        $this->courtB = $this->facility->resources()->create(['name' => 'Court B', 'sort' => 1]);
    }

    protected function member(array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + ['name' => "Member $n", 'email' => "member$n@example.com", 'password' => 'password']);
    }

    protected function admin(): User
    {
        return $this->member(['role' => 'admin', 'name' => 'Office']);
    }

    protected function at(string $time, int $days = 0): Carbon
    {
        return Carbon::parse(today()->addDays($days)->toDateString().' '.$time);
    }
}
