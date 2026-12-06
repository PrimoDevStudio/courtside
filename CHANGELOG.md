# Changelog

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
