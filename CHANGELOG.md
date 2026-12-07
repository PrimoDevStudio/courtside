# Changelog

## 1.2.0 - 2026-12-07

Ready for a real estate or club, not just the demo.

- `php artisan courtside:install` sets up an empty database and the first admin; Docker does the same from `COURTSIDE_ADMIN_*` variables
- Admin > Facilities: add facilities, add, rename, switch off or remove lanes and courts, reorder, archive and restore; booking rules and opening hours live here now
- Admin > Settings: estate name, contact email, phone, office hours and house rules, shown in the footer and emails
- Weekly closures for classes and coaching, up to a year ahead, reopened one week or all at once
- Reminder emails before each booking, timing set in Settings (or off)
- Member import: paste a list from a spreadsheet, check it, then invite everyone in one go
- Invite and reset emails worded for both cases, and links that last three days instead of one hour
- Clear empty states when no facilities exist yet
- Schedule side panel stays next to the grid on desktop and opens as a sheet on a phone

## 1.1.0 - 2026-12-07

New member and admin design.

- Member home page: next session with cancel, monthly sessions and time booked, today's availability per facility
- Booking page with a week strip, an "only free slots" filter, a legend and a side panel on desktop
- Closure reasons (aqua class, coaching) and admin booking labels shown on the member grid
- My bookings split into upcoming and past tabs, with attendance history
- Admin schedule shows occupancy, peak occupancy, closed slots and waitlist counts for the day
- Shared header, phone bottom navigation and footer across member and admin pages
- Demo mode skips the login: visitors land in the resident view and can switch to the estate office from the header
- Demo data: weekly classes and a few weeks of history for the demo member

## 1.0.0 - 2026-12-06

First release.

- Facilities with resources, opening hours, slot length and changeover gaps
- Phone-first availability grid with one-tap booking
- Booking rules: booking window, upcoming limit, weekly peak limit, cancellation cut-off, no-show pauses
- Double bookings blocked by a unique database constraint, not just application checks
- Waitlist that offers a freed court to the next member and moves on when an offer expires
- My bookings with plain-language cancellation terms and calendar export
- Admin day schedule: book for a member, close courts, cancel, mark no-shows
- Booking rules and opening hours editor
- Member invites by email, units shared by households
- CSV export
- Docker image (FrankenPHP, SQLite) and Railway config, with a demo mode that shows the demo logins and resets nightly
