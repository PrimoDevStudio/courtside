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
- Add facilities and their lanes, courts or rooms, reorder them, take one out of use or archive a whole facility
- Weekly closures for classes and coaching, reopened one week at a time or all together
- Invite members by email or paste a list from a spreadsheet; members belong to a unit so the schedule shows who is who
- Estate name, contact details, house rules and reminder timing edited in the app
- Reminder email before each booking, at a time you choose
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

## Try it

Requirements: PHP 8.3+, Composer, Node 20+.

```bash
git clone https://github.com/primodevstudio/courtside.git
cd courtside
composer setup
php artisan serve
```

`composer setup` installs dependencies, creates `.env`, builds the front end and loads a demo estate with a pool, squash and tennis, fifteen residents and a few weeks of bookings. Log in as `member@example.com` or `admin@example.com`, password `password`.

## Run it for your estate or club

```bash
git clone https://github.com/primodevstudio/courtside.git
cd courtside
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan courtside:install
```

`courtside:install` creates an empty database and asks for your estate name and the first admin's login. No demo data is loaded. Then, in the app:

1. **Admin > Facilities**: add each facility (Pool, Squash, Padel, Meeting room), how many lanes, courts or rooms it has, the slot length, opening hours and fair-use rules.
2. **Admin > Settings**: contact email, phone, office hours and house rules for the footer, and when reminder emails go out.
3. **Admin > Members**: invite residents one by one or paste a list from a spreadsheet (name, email, unit). Each gets an email to choose a password.
4. **Admin > Schedule**: put regular classes and coaching in as weekly closures so members can see them.

Mail needs to work for invites, confirmations, reminders and waitlist offers. Set the `MAIL_*` variables for your provider (SMTP, Postmark, Resend, SES or anything Laravel supports).

Keep the scheduler running; it expires waitlist offers and sends reminders:

```
* * * * * cd /path/to/courtside && php artisan schedule:run >> /dev/null 2>&1
```

and a queue worker if `QUEUE_CONNECTION` is not `sync`:

```bash
php artisan queue:work
```

## Configuration

| Variable | Purpose |
|---|---|
| `APP_URL` | The address members use. Links in emails point here. |
| `APP_TIMEZONE` | Local time for your facilities, e.g. `Europe/London`. All slots use it. |
| `COURTSIDE_SITE_NAME` | Default estate name before it is set under Admin > Settings |
| `DB_*` | SQLite by default. MySQL, MariaDB and Postgres work too. |
| `MAIL_*` | Any Laravel mail driver |
| `QUEUE_CONNECTION` | `database` by default; `sync` sends mail during the request |
| `PASSWORD_LINK_MINUTES` | How long invite and reset links work. 4320 (three days) by default. |

Everything else (facilities, rules, hours, contact details, reminders) is edited in the app.

## Docker and Railway

The `Dockerfile` builds a single container (FrankenPHP, SQLite) that runs migrations on start and keeps the scheduler going inside the container.

```bash
docker build -t courtside .
docker run -p 8080:8080 -v courtside-data:/data \
  -e APP_KEY=base64:... -e APP_URL=http://localhost:8080 \
  -e COURTSIDE_SITE_NAME="Harbour View" \
  -e COURTSIDE_ADMIN_EMAIL=office@harbourview.test \
  -e COURTSIDE_ADMIN_PASSWORD=choose-a-long-one \
  courtside
```

On first start the `COURTSIDE_ADMIN_*` variables create the admin account; after that they are ignored. Leave out the password to have one generated and printed in the logs.

To run it on [Railway](https://railway.com):

1. New service from this repo. It builds from the `Dockerfile`; set the health check path to `/up`.
2. Add a volume mounted at `/data` (the SQLite database lives there).
3. Set `APP_KEY` (from `php artisan key:generate --show`), `APP_URL`, `APP_TIMEZONE`, the `COURTSIDE_ADMIN_*` variables and your `MAIL_*` settings.
4. Generate a domain or add your own.

Set `DEMO_MODE=true` for a public demo instead: visitors go straight in as the demo resident, the login page offers one-click entry as a resident or the estate office, a header link switches between the two, and the data is wiped and reseeded on every start and at 03:00 each night. Keep the default `MAIL_MAILER=log` for a demo so nothing leaves the container.

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

The suite covers each booking rule, double-booking at the database level, free and late cancellation, the waitlist hand-off and expiry, the availability grid and the main screens.

## Roadmap

- Recurring bookings for admins (weekly squad sessions held by a member)
- Optional payments through [Settle](https://github.com/primodevstudio/settle)
- Week view on the admin schedule

## Licence

MIT. See [LICENSE](LICENSE).
