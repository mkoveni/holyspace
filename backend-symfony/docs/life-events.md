
## Church time zone

The church-wide time zone lives in `church_settings` (one row, V56) and is read through `Shared\Application\ChurchTimeZones`
by `ChurchCalendar`, so Giving, Payments, People, the dashboard and the digest all share it. Until someone chooses one the
`PEOPLE_TIME_ZONE` deployment default applies. It is edited with the other settings (`PUT /api/life-events-settings`,
`churchTimeZone`, requires `life_events.settings.manage`) and audited as `church_time_zone.changed`. It is deliberately not
cached so the long-running worker follows a change at once. Stored dates are never rewritten; only "today" moves.

## Dashboard

Period labels read like "1 Nov to 28 Nov 2026". "Children attending" counts different children checked in during the period
(permission `children.read`, through the `AttendanceCounts` contract of children's ministry).
