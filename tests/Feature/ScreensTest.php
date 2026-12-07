<?php

namespace Tests\Feature;

use App\Livewire\Admin\Facilities;
use App\Livewire\Admin\Schedule;
use App\Livewire\Member\BookCourt;
use App\Livewire\Member\Home;
use App\Livewire\Member\MyBookings;
use App\Models\Block;
use App\Models\WaitlistEntry;
use App\Services\Availability;
use App\Services\BookingService;
use App\Services\Waitlist;
use Livewire\Livewire;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Log in');
    }

    public function test_demo_mode_skips_the_login(): void
    {
        $this->get('/demo/member')->assertNotFound();

        config(['app.demo' => true]);
        $member = $this->member(['email' => 'member@example.com']);
        $admin = $this->member(['email' => 'admin@example.com', 'role' => 'admin']);

        $this->get('/')->assertRedirect(route('demo', 'member'));
        $this->get('/demo/member')->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($member);

        $this->get('/demo/admin')->assertRedirect(route('admin.schedule'));
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('View as a resident');
    }

    public function test_members_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->member())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_login_and_logout(): void
    {
        $user = $this->member(['email' => 'kirsten@example.com']);

        $this->post('/login', ['email' => 'kirsten@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'kirsten@example.com', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_availability_grid_states(): void
    {
        $me = $this->member();
        app(BookingService::class)->book($me, $this->courtA, $this->at('10:30'));
        app(BookingService::class)->book($this->member(), $this->courtB, $this->at('10:30'));

        $grid = app(Availability::class)->grid($this->facility, today(), $me);
        $row = collect($grid['rows'])->first(fn ($r) => $r['time']->format('H:i') === '10:30');
        $early = $grid['rows'][0];

        $this->assertSame('06:00', $early['time']->format('H:i'));
        $this->assertSame('past', $early['cells'][0]['state']);
        $this->assertSame(['mine', 'booked'], array_column($row['cells'], 'state'));
        $this->assertTrue($row['full']);
        $this->assertCount(20, $grid['rows']); // 06:00 to 20:15, 45 minutes each
    }

    public function test_booking_from_the_grid(): void
    {
        $user = $this->member();

        Livewire::actingAs($user)->test(BookCourt::class)
            ->assertSee('Court A')
            ->call('select', $this->courtA->id, '17:15')
            ->assertSee('Free cancellation until 15:15')
            ->call('book')
            ->assertSee('Booked Court A at 17:15');

        $this->assertSame(1, $user->bookings()->confirmed()->count());
    }

    public function test_home_shows_the_next_session_and_cancels_it(): void
    {
        $user = $this->member();
        app(BookingService::class)->book($user, $this->courtA, today()->setTime(17, 15));

        Livewire::actingAs($user)->test(Home::class)
            ->assertSee('Your next session')
            ->assertSee('Squash, Court A')
            ->assertSee('Sessions')
            ->set('confirmingCancel', true)
            ->call('cancelNext')
            ->assertSee('Cancelled');

        $this->assertSame(0, $user->bookings()->confirmed()->count());
    }

    public function test_day_picker_stays_inside_the_booking_window(): void
    {
        $component = Livewire::actingAs($this->member())->test(BookCourt::class);

        $component->call('pickDay', today()->addDays(2)->toDateString())->assertSet('date', today()->addDays(2)->toDateString());
        $component->call('pickDay', today()->subDay()->toDateString())->assertSet('date', today()->addDays(2)->toDateString());
        $component->call('pickDay', today()->addDays(60)->toDateString())->assertSet('date', today()->addDays(2)->toDateString());
    }

    public function test_refusals_are_shown_to_the_member(): void
    {
        app(BookingService::class)->book($this->member(), $this->courtA, $this->at('17:15'));

        Livewire::actingAs($this->member())->test(BookCourt::class)
            ->call('select', $this->courtA->id, '17:15')
            ->call('book')
            ->assertSee('Someone just booked Court A at 17:15');
    }

    public function test_joining_the_waitlist_when_full(): void
    {
        app(BookingService::class)->book($this->member(), $this->courtA, $this->at('19:30'));
        app(BookingService::class)->book($this->member(), $this->courtB, $this->at('19:30'));
        $user = $this->member();

        Livewire::actingAs($user)->test(BookCourt::class)
            ->assertSee('Join waitlist')
            ->call('joinWaitlist', '19:30')
            ->assertSee('On waitlist');

        $this->assertDatabaseHas('waitlist_entries', ['user_id' => $user->id, 'status' => WaitlistEntry::WAITING]);
    }

    public function test_my_bookings_shows_rules_and_takes_an_offer(): void
    {
        $user = $this->member();
        $booking = app(BookingService::class)->book($user, $this->courtA, $this->at('17:15'));
        $holder = $this->member();
        $theirs = app(BookingService::class)->book($holder, $this->courtB, $this->at('19:30'));
        $entry = app(Waitlist::class)->join($user, $this->facility, $this->at('19:30'));
        app(BookingService::class)->cancel($theirs);

        Livewire::actingAs($user)->test(MyBookings::class)
            ->assertSee('A slot opened up')
            ->assertSee('Free to cancel until 15:15')
            ->call('accept', $entry->id)
            ->assertSee("It's yours: Court B at 19:30");

        $this->assertSame(2, $user->bookings()->confirmed()->count());
    }

    public function test_admin_blocks_and_books_from_the_schedule(): void
    {
        $member = $this->member();

        Livewire::actingAs($this->admin())->test(Schedule::class)
            ->call('openCell', $this->courtA->id, '12:00')
            ->set('blockReason', 'Resurfacing')
            ->set('blockSlots', 2)
            ->call('block')
            ->assertSee('Resurfacing')
            ->call('openCell', $this->courtB->id, '12:00')
            ->set('memberId', $member->id)
            ->call('bookForMember')
            ->assertSee($member->name);

        $this->assertSame('13:30', Block::first()->ends_at->format('H:i'));
        $this->assertSame(1, $member->bookings()->count());
    }

    public function test_admin_updates_rules(): void
    {
        Livewire::actingAs($this->admin())->test(Facilities::class)
            ->set('form.max_peak_per_week', 4)
            ->set('form.peak_starts', '18:00')
            ->set('hours.0.open', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Saved');

        $this->facility->refresh();
        $this->assertSame(4, $this->facility->max_peak_per_week);
        $this->assertFalse($this->facility->openingHours()->where('weekday', 0)->exists());
    }

    public function test_admin_exports_bookings_as_csv(): void
    {
        app(BookingService::class)->book($this->member(['name' => 'Ana Silva']), $this->courtA, $this->at('17:15'));

        $response = $this->actingAs($this->admin())->get('/admin/export?from='.today()->toDateString().'&to='.today()->addDays(6)->toDateString());

        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Date,Start,End,Facility', $csv);
        $this->assertStringContainsString('17:15,18:00,Squash,"Court A","Ana Silva"', $csv);
    }
}
