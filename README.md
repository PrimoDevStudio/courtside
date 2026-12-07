<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo/logo-dark.svg">
    <img src="docs/logo/logo-light.svg" alt="Courtside" height="48">
  </picture>
</h1>

Self-hosted booking for shared pools, squash and tennis courts, padel and meeting rooms. Built for residential estates, small clubs and community schemes that currently run bookings through a group chat or a spreadsheet.

<p>
  <img src="docs/home.png" alt="Member home with the next session, monthly stats and today's availability per facility" width="820">
</p>
<p>
  <img src="docs/member.png" alt="Booking grid on a phone with a slot selected" width="260">
  <img src="docs/schedule.png" alt="Admin day schedule with occupancy figures" width="560">
</p>

Laravel 13, Livewire 4, Tailwind 4. MIT licensed.

## Why another booking app

Before writing any code I read through club and estate managers' complaints about the hosted tools (Playtomic, CourtReserve, Skedda and friends). The same handful came up again and again, so those shaped the feature list:

| What people complain about | What Courtside does |
|---|---|
| Monthly fees per court, and support that does not answer when booking breaks | Self-hosted and free. The booking rules are a small, separately tested service. |
| Marketplace apps take a commission and own the booking experience | Runs on your own domain under your own name. No commission, no marketplace. |
| Penalties members only find out about afterwards | Cancellation and no-show terms are written out in plain language next to every booking, before the cut-off. No fees. |
| Mobile booking is fiddly | The member side is designed for a phone first: pick a day, tap a free slot, confirm. |
| Popular evening slots get hoarded | Weekly peak-hour limits and a cap on upcoming bookings per member. |
| Cancelled slots sit empty | A waitlist offers the freed court to the next person and moves down the list if they do not answer. |
| Software built for big clubs | Only what estates and small clubs use. No leagues, coaching or POS. |

## Features

**Members**

- Home page with the next session, this month's sessions and time booked against last month, and what is still free today at each facility
- Week strip to jump between days in the booking window, with an "only free slots" filter
- Grid per facility with available, taken, class or closed, yours and waitlist states, plus a legend; past slots are hidden
- Booking panel that shows the cancellation terms and your weekly limits before you confirm
- Works on a phone (bottom navigation, sticky confirm bar) and on a desktop (side panel)
- Waitlist for full time slots, with an email offer and a hold period when a court frees up
- My bookings with upcoming and past tabs: cancel, add to calendar (.ics), accept or pass on waitlist offers, see weekly usage and attendance history

**Admins**

- Day schedule across every court in a facility, with bookings, occupancy, peak occupancy, closed slots and waitlist counts
- Book on behalf of a member or for a group (swim squad, coaching)
- Close courts over one or more slots for classes, coaching or maintenance; the reason is shown to members on the grid
- Cancel without penalising the member, mark no-shows
- Edit slot length, changeover gaps, booking window, limits, peak hours, no-show rules and opening hours per facility
- Invite members by email; members belong to a unit so the schedule shows who is who
- CSV export

## How double bookings are prevented

Every confirmed booking stores a `slot_key` (`resource_id@date time`) with a unique index. The column is cleared when a booking is cancelled, so the slot becomes free again. Two members tapping the same slot at the same moment both pass the application checks, but only one insert succeeds; the other gets a `UniqueConstraintViolationException`, which is turned into a friendly "someone just booked this" message.

```
app/
  Services/
    BookingRules.php    # every rule a booking has to pass, admins bypass member limits
    BookingService.php  # book, cancel, move, mark no-show
    Waitlist.php        # join, offer, accept, pass, expire
    Availability.php    # builds the day grid
  Livewire/
    Member/BookCourt.php, Member/MyBookings.php
    Admin/Schedule.php, Admin/Rules.php, Admin/Members.php
```

## Quick start

Requirements: PHP 8.3+, Composer, Node 20+.

```bash
git clone https://github.com/primodevstudio/courtside.git
cd courtside
composer setup
php artisan serve
```

`composer setup` installs dependencies, creates `.env`, sets up a SQLite database with demo data and builds the front end.

Demo logins (password `password` for both):

- Member: `member@example.com`
- Admin: `admin@example.com`

For waitlist offers to expire and emails to send, run these alongside the web server:

```bash
php artisan schedule:work
php artisan queue:work
```

## Configuration

| Variable | Purpose |
|---|---|
| `APP_NAME` | Shown in the browser title and emails |
| `APP_TIMEZONE` | Local time for the facility, e.g. `Europe/London`. All slots use it. |
| `COURTSIDE_SITE_NAME` | Your estate or club name, shown in the admin sidebar and emails |
| `DB_*` | SQLite by default. MySQL, MariaDB and Postgres work too. |
| `MAIL_*` | Any Laravel mail driver for confirmations, invites and waitlist offers |
| `QUEUE_CONNECTION` | `database` by default |

Per-facility rules are edited in the app under Booking rules.

## Production

Point a cron entry at the scheduler and keep a queue worker running, as with any Laravel app:

```
* * * * * cd /path/to/courtside && php artisan schedule:run >> /dev/null 2>&1
```

### Docker and Railway

The `Dockerfile` builds a single container (FrankenPHP, SQLite) that runs migrations on start and keeps the scheduler going inside the container. To run it on [Railway](https://railway.com):

1. New service from this repo. It builds from the `Dockerfile`; set the health check path to `/up`.
2. Add a volume mounted at `/data` (the SQLite database lives there).
3. Set `APP_KEY` (from `php artisan key:generate --show`) and `APP_URL`.
4. Generate a domain or add your own.

Set `DEMO_MODE=true` for a public demo: visitors go straight in as the demo resident, the login page offers one-click entry as a resident or the estate office, a header link switches between the two, and the data is wiped and reseeded on every start and at 03:00 each night. Outgoing mail goes to the log in the container, so invites and reset emails never leave it.

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

The suite covers each booking rule, double-booking at the database level, free and late cancellation, the waitlist hand-off and expiry, the availability grid and the main screens.

## Roadmap

- Reminder emails the evening before
- Recurring bookings for admins (weekly squad sessions)
- Optional payments through [Settle](https://github.com/primodevstudio/settle)
- Week view on the admin schedule
- Docker Compose file

## Licence

MIT. See [LICENSE](LICENSE).
