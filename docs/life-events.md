# Life events (backend-symfony)

Status: built: events, upcoming views, birthday ownership, settings, home dashboard, frontend, daily digest email.

## Decisions

- **Life events own birthdays.** A BIRTHDAY event exists per person (at most one active, enforced under the person lock).
  `people_persons.date_of_birth` stays because age categories and safeguarding read it; it is a copy of a *full* birthday.
  - LifeEvents -> People: `BirthDateRegistry::set` (`BirthdayDates`), called after a birthday is recorded, corrected or restored.
    A birthday without a year clears People's copy. Archiving a birthday does not.
  - People -> LifeEvents: `BirthDateChanges` tells every `BirthDateChangeListener` (`BirthdaySync`) when staff set, change or
    clear the date in People. Clearing archives the birthday, unless the birthday is year-less (People held nothing).
  - Neither direction notifies the other, so there is no loop. The backfill in V53 created a birthday for every existing date.
- **Dates** are a month, a day and an optional year (`EventDate`). February 29 is observed on February 28 in common years.
- **Event types are rows** (`life_event_types`): recurrence, participant counts, one-per-person and "shown in calendar" are data.
  Only `BIRTHDAY` is referenced by code. No endpoint edits types yet.
- **Notes and visibility on edit:** `notes` and `visibility` are optional in `PUT`; leaving them out keeps what is stored,
  and sending either needs `life_events.notes.read`. A clerk who cannot see notes therefore cannot wipe or change them.
- **Visibility:** `STAFF` is anyone with `life_events.read`; `RESTRICTED` needs `life_events.notes.read`, and a restricted event
  the viewer may not see looks like it does not exist. Notes need `life_events.notes.read` too.
- **Children's birthdays** show in staff views like anyone else's.
- **Digest recipients** (phase 4) are accounts holding `life_events.digest.receive` through a staff role; each email is
  built from what that account may see. There is no separate recipient table.
- **Church time** comes from `ChurchCalendar` (`PEOPLE_TIME_ZONE`, one setting for the whole system, not yet editable in the app).
  The **week start** is a setting (`life_event_settings`, ISO day, default Monday) changed by `life_events.settings.manage`.

## API (all under `/api/life-events`)

`GET ?type=&status=&limit=&offset=` (records page, `{items, total}`), `GET /types`, `GET /upcoming?scope=today|week|month|year&type=&year=&month=`,
`GET /people/{personId}`, `GET /{id}`,
`POST` (idempotent on `requestId`), `PUT /{id}` (`expectedVersion`), `POST /{id}/archive`, `POST /{id}/restore`.
`GET`/`PUT /api/life-events-settings` (week start, read-only time zone).

## Home dashboard (`src/Dashboard`, `GET /api/dashboard?period=week|month|year`)

Open to any signed-in account; it returns only the sections the caller may see (an account with no grants gets empty sections).
Each statistic carries `label`, `definition`, `period`, `value`, `status` and `asOf`.
- `OK`: a trustworthy number. `STALE`: a number that is probably incomplete (events held but no attendance recorded).
  `UNAVAILABLE`: no number (no events held, or the source failed and was logged). A failing source never hides the others.
- Sources implement `MetricSource` (tagged `dashboard.metric_source`) and name the permission they need.
  Today: `people.read` -> active members and new people; `events.attendance.read` -> attendance at Events (children's ministry sessions are not included).
- Life events: today's observances and the count for the next 7 days, through `LifeEvents\Application\Contract\DashboardEvents`.
- Periods run from their first church day to today, in church time. The month calendar and the year/month/week lists use `/api/life-events/upcoming`.

## Lock order

People involved (sorted by id), then the event row. `BirthdaySync` runs inside People's transaction under the person lock.

## Daily digest email (`app:life-events:send-digest`, every minute from `Schedule.php`)

- **Settings** (`life_event_settings`, `life_events.settings.manage`): on/off, send time (HH:MM), an optional sending time zone
  (empty = the church zone) and "send on empty days" (off by default). The local day of the send is the day listed.
- **Recipients** are active accounts holding `life_events.digest.receive` (found through Identity's `ResponsibleAccountDirectory`,
  at most 25), so changing the recipient list is giving or taking that permission from a role. Each gets their own email, built from
  what *they* may see: no `life_events.read` -> skipped; restricted events only with `life_events.notes.read`; notes never included.
- **Once per recipient per day:** `life_event_digests (local_date, account_id)` is the idempotency key. A run first reserves the
  row (`claim`, `ON CONFLICT DO NOTHING`), so a second run or worker waits and then does nothing. The row holds the outcome, count,
  delivery id and review hash, never an address or text. Outcomes: QUEUED, SKIPPED_EMPTY, SKIPPED_NO_ACCESS, SKIPPED_NO_EMAIL, QUEUE_FAILED.
- **Delivery** goes through `Communications` (`EmailDeliveries::queue('life-events', ...)`), so every attempt and outcome is recorded
  there. The body is built in `DigestContent` (template variables are escaped text and cannot hold a list); everything from data is escaped.
- **Judged again before every send** (`DigestDeliveryEligibility`): digest still on, recipient still active and still holds both
  permissions, address unchanged, content hash unchanged, and not older than 24 hours. Otherwise the delivery is BLOCKED.
- **Retries:** a definite FAILED send is retried by the job (3 attempts in all, matching Communications' limit). An UNKNOWN
  (uncertain) send is never resent, since it may have arrived. Failing to queue is recorded in its own transaction and tried up to
  3 times per day. Nothing retries forever.
- **Operator view:** `GET /api/life-events-digests?date=` (settings permission) lists each recipient's outcome and delivery status;
  the settings dialog shows today's. Failures are also logged by the job.
- **Insufficient dates:** every stored event has a month and a day, so there is nothing to omit; Feb 29 is observed on Feb 28.
- **Deploy note:** the scheduler runs in the `worker` container; restart it so it loads the new `Schedule.php`.

## Left to build

1. An editable church time zone (today `PEOPLE_TIME_ZONE`; only the digest's *sending* zone is a setting).
2. A browser pass on the settings dialog and delivery log: the API and the job are tested end to end, the dialog is type-checked,
   linted and unit-tested but has not been driven in a browser.
3. Children's ministry attendance on the dashboard.

## Frontend (`frontend/src/lifeEvents`, `views/life-events`)

- `api.ts` is the client for everything above plus `GET /api/dashboard`; `presentation.ts` holds the pure date and calendar helpers
  (tested in `tests/life-events.test.ts`). Dates are never turned into JavaScript `Date`s for display, so a browser in another
  time zone cannot move a birthday.
- `LifeEventsListView` has week, month (calendar), year and records tabs (`/life-events?tab=week|month|year|records`).
  `LifeEventDetailView` edits, archives and restores. `WeekStartDialog` changes the week start.
- The home screen (`DashboardView`) shows the statistics with a week/month/year switch, today's events with links to the
  week, month and year views, and the month calendar. Stale and unavailable statistics are labelled, never shown as zero.
- On a phone the calendar shows a dot per busy day and the list under it carries the detail.
- The old `stores/lifeEvents.ts` and `types/lifeEvent.ts` are gone; `PersonDetailView` uses the new client.
