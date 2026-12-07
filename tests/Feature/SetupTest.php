<?php

namespace Tests\Feature;

use App\Livewire\Admin\Facilities;
use App\Livewire\Admin\Members;
use App\Livewire\Admin\Schedule;
use App\Livewire\Admin\Settings as SettingsPage;
use App\Livewire\Member\BookCourt;
use App\Models\Block;
use App\Models\Facility;
use App\Models\User;
use App\Notifications\BookingReminder;
use App\Services\BookingService;
use App\Support\Settings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SetupTest extends TestCase
{
    public function test_install_creates_the_first_admin_once(): void
    {
        $this->artisan('courtside:install', [
            '--estate' => 'Harbour View', '--name' => 'Front desk',
            '--email' => 'Desk@Harbour.test', '--password' => 'long-enough-pass',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $admin = User::where('email', 'desk@harbour.test')->first();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('long-enough-pass', $admin->password));
        $this->assertSame('Harbour View', Settings::estateName());

        $this->artisan('courtside:install', ['--email' => 'other@harbour.test', '--no-interaction' => true])
            ->expectsOutputToContain('already installed')
            ->assertSuccessful();
        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_install_refuses_a_short_password_and_needs_an_email(): void
    {
        $this->artisan('courtside:install', ['--no-interaction' => true])->assertFailed();
        $this->artisan('courtside:install', ['--email' => 'a@b.test', '--password' => 'short', '--no-interaction' => true])->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_admin_creates_a_facility_with_numbered_spaces(): void
    {
        Livewire::actingAs($this->admin())->test(Facilities::class)
            ->call('startCreating')
            ->set('new.name', 'Padel')
            ->set('new.unit', 'Court')
            ->set('new.count', 3)
            ->set('new.slot_minutes', 90)
            ->call('create')
            ->assertHasNoErrors()
            ->assertSee('Padel is set up');

        $padel = Facility::where('slug', 'padel')->first();
        $this->assertSame(['Court 1', 'Court 2', 'Court 3'], $padel->resources()->pluck('name')->all());
        $this->assertSame(90, $padel->slot_minutes);
        $this->assertSame(7, $padel->openingHours()->count());
    }

    public function test_admin_renames_adds_and_removes_spaces(): void
    {
        $member = $this->member();
        app(BookingService::class)->book($member, $this->courtB, today()->setTime(12, 0));

        $page = Livewire::actingAs($this->admin())->test(Facilities::class)
            ->set('name', 'Squash courts')
            ->set('resources.0.name', 'Glass court')
            ->call('addResource')
            ->assertSet('resources.2.name', 'Court C')
            ->call('removeResource', 1)
            ->assertSee('has bookings')
            ->call('save')
            ->assertHasNoErrors();

        $this->facility->refresh();
        $this->assertSame('Squash courts', $this->facility->name);
        $this->assertSame(['Glass court', 'Court B', 'Court C'], $this->facility->resources()->pluck('name')->all());
        $this->assertFalse($this->courtB->fresh()->active);
    }

    public function test_archived_facilities_disappear_for_members(): void
    {
        Livewire::actingAs($this->admin())->test(Facilities::class)->call('archive')->assertSee('is archived');

        Livewire::actingAs($this->member())->test(BookCourt::class)->assertSee('Nothing to book yet');
        $this->assertNotNull($this->facility->fresh()->archived_at);
    }

    public function test_settings_show_in_the_footer(): void
    {
        Livewire::actingAs($this->admin())->test(SettingsPage::class)
            ->set('form.estate_name', 'Harbour View')
            ->set('form.contact_email', 'desk@harbour.test')
            ->set('form.house_rules', 'No glass on the pool deck.')
            ->call('save')
            ->assertHasNoErrors();

        $this->actingAs($this->member())->get('/')
            ->assertSee('Harbour View')
            ->assertSee('desk@harbour.test')
            ->assertSee('No glass on the pool deck.');
    }

    public function test_weekly_closures_repeat_and_reopen_together(): void
    {
        $page = Livewire::actingAs($this->admin())->test(Schedule::class)
            ->call('openCell', $this->courtA->id, '09:45')
            ->set('blockReason', 'Junior coaching')
            ->set('blockSlots', 2)
            ->set('blockWeeks', 4)
            ->call('block')
            ->assertSee('every Wednesday for 4 weeks');

        $blocks = Block::orderBy('starts_at')->get();
        $this->assertCount(4, $blocks);
        $this->assertSame('2027-03-31 09:45', $blocks->last()->starts_at->format('Y-m-d H:i'));
        $this->assertSame(1, $blocks->pluck('series')->unique()->count());

        $page->call('unblockSeries', $blocks[1]->id);
        $this->assertSame(1, Block::count());
    }

    public function test_reminders_go_out_once_and_skip_late_bookings(): void
    {
        $member = $this->member();
        $early = app(BookingService::class)->book($member, $this->courtA, today()->addDays(2)->setTime(7, 30));

        Carbon::setTestNow(today()->addDay()->setTime(20, 0));
        $late = app(BookingService::class)->book($member, $this->courtB, today()->addDay()->setTime(9, 0));

        $this->artisan('bookings:remind')->assertSuccessful();
        $this->artisan('bookings:remind')->assertSuccessful();

        Notification::assertSentToTimes($member, BookingReminder::class, 1);
        Notification::assertSentTo($member, BookingReminder::class, fn ($n) => $n->booking->is($early));
        $this->assertNotNull($late->fresh()->reminded_at);
    }

    public function test_reminders_can_be_turned_off(): void
    {
        Settings::put(['reminder_hours' => 0]);
        $member = $this->member();
        app(BookingService::class)->book($member, $this->courtA, today()->addDays(2)->setTime(7, 30));
        Carbon::setTestNow(today()->addDay()->setTime(20, 0));

        $this->artisan('bookings:remind')->assertSuccessful();
        Notification::assertNotSentTo($member, BookingReminder::class);
    }

    public function test_members_import_from_a_pasted_list(): void
    {
        $this->member(['email' => 'taken@example.com']);

        Livewire::actingAs($this->admin())->test(Members::class)
            ->set('importing', true)
            ->set('paste', "Name,Email,Unit\nAna Silva,ana@example.com,2\nBad Row,not-an-email\nDupe,taken@example.com\nTom Becker\ttom@example.com\t18")
            ->call('previewImport')
            ->assertSee('Not a valid email')
            ->assertSee('Already a member')
            ->call('import')
            ->assertSee('Imported 2 members');

        $tom = User::where('email', 'tom@example.com')->first();
        $this->assertSame('18', $tom->unit->name);
        Notification::assertSentTo($tom, ResetPassword::class);
    }
}
