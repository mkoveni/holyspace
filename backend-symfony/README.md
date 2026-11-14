# OneChurch API (Symfony)

Symfony 8.1 implementation of the OneChurch API, following the architecture of
`../backend-java`. See `AGENTS.md` for conventions.

```
make build && make up      # PostgreSQL (:5434), Mailpit (:8026), app (:8083)
make install               # composer install
make migrate               # apply migrations/V*.sql (shared with the Java app)
make check                 # php-cs-fixer, phpstan, deptrac, phpunit
```

## Contexts

| Context | Purpose |
| --- | --- |
| `IdentityAccess` | Accounts, sessions, permissions, member identity |
| `People` | People directory and member self-service profile |
| `Volunteering` | Serving staffing slice used by Children Ministry and Events, plus teams, roles and memberships under `/api/volunteering/teams` (`docs/porting/volunteering.md`) |
| `Communications` | Email templates, deliveries and dispatch (SMTP via Symfony Mailer); the member inbox and topic preferences under `/api/member/notifications` and `/api/member/notification-preferences`; device push registrations, topic opt-ins and the push outbox (`app:communications:dispatch-push`, Expo) under `/api/member/push` (off until `PUSH_ENABLED`, `PUSH_PROJECT_ID` and a 32-byte `PUSH_TOKEN_KEY` are set) |
| `Events` | Venues, events and recurring series, occurrence calendar and reviewed schedule changes, registration and waitlist, attendance and reports, readiness and closeout, reviewed notices, member self-service and QR attendance passes under `/api/events` and `/api/member/events` |
| `Giving` | Funds, gifts and full reversals, totals, ledger CSV and donor statements, pledges and assignments, acknowledgements, reconciliation batches, verified donor links and online funds under `/api/giving`; the trusted Payments-facing ledger contracts |
| `Payments` | Hosted Payfast and Yoco giving checkout, authenticated provider callbacks (`/api/payments/webhooks/{provider}`), verified charges posted to Giving, completed refunds, settlement reviews, monthly subscriptions, encrypted provider settings and connection checks, Yoco webhook administration and reviewed donor confirmations under `/api/payments`; donor self-service `/api/my-giving` and the one-time `/api/mobile-checkouts/{token}` handoff (all 28 Java routes, `docs/porting/payments.md`) |
| `Communities` | Ministries and groups: directory, membership, leadership, follow-ups, meetings (scheduled through Events, frozen rosters, guests, attendance) and reviewed notices under `/api/communities`, plus the member views `/api/member/communities` and `/api/member/group-meetings` (all 31 Java routes, `docs/porting/communities.md`) |
| `Media` | Pictures stored on the file system (never the database): per-owner versioned image slots, Intervention Image processing (crop, re-encode to WebP, metadata stripped, smaller copies), staff routes `/api/media/{target}/{id}` and the public `/api/public/media/{fileId}` for event and community pictures only (`docs/porting/media.md`; owners adopt it in M5) |
| `ChildrenMinistry` | Modules `Participation`, `Safeguarding`, `Sessions`, `Incidents`, `Messaging`, `Reporting` under `/api/children` and `/api/member/children` |

The Children Ministry, Events, Giving, Communities and Payments ports are documented in `docs/porting/children-ministry.md`, `docs/porting/events.md`, `docs/porting/giving.md`, `docs/porting/communities.md` and `docs/porting/payments.md` (status boards, decisions, risks, deviations).

Giving amounts are integer minor units (report totals are strings), and much of its integrity lives in the migrated PostgreSQL triggers (balanced allocations, immutable evidence, one full reversal, assignment capacity). Request hashes follow Java's `GivingHash` (UTF-16 length prefixes), so do not change `Giving\Application\GivingHash` without updating `GivingHashTest`. `OnlineGivingLedger`, `OnlineFundDirectory`, `DonorIdentity`, `DonorIdentityGuard` and `DonorCheckoutGuard` are published for Payments, which calls them only through those contracts. Every `/api` response is `no-store` with Spring Security's default headers (`Shared\Presentation\SecurityHeadersListener`).

Events publishes `ActivitySource`/`ServingActivityLocks` to Volunteering and `CommunityCalendar`, `CommunityScheduleReader`, `OccurrenceMovementPolicy` and `OccurrenceScheduleListener` to Communities (see `Events\Application\Contract`). Preview hashes (schedule, occurrence change, readiness, notice) are exchanged between a preview and an apply call and are built from Java's record text, so do not reword `Events\Application\JavaText` without updating the golden vectors in `ScheduleHashGoldenTest`.

## Email sending

Sending is off until `COMMUNICATIONS_EMAIL_ENABLED=true` and a sender (`COMMUNICATIONS_EMAIL_FROM`) is configured.
Deliveries are dispatched by `app:communications:dispatch-due`, run every 15 seconds by the scheduler, so production
needs a worker: `php bin/console messenger:consume scheduler_default`. `COMMUNICATIONS_EMAIL_CAPTURE` restricts
the SMTP host to local capture hosts (for example Mailpit).

**Local mail.** `docker compose up -d` (or `make up`) starts Mailpit, the app and a `worker` that runs the scheduler.
The compose file turns sending on in capture mode with `no-reply@onechurch.test`, so every email the app sends lands in
**Mailpit at http://localhost:8026** (not 8025: that port belongs to the Java project's Mailpit). Mail only appears after
something queues it (for example a ticket purchase) and the worker dispatches it, within about 15 seconds. If the inbox
stays empty: check `docker compose ps` shows `worker`, `docker compose logs worker`, and the status of rows in
`communication_email_deliveries`.

**Attachments.** A delivery can carry up to three PDFs of at most 2 MB each (`DeliveryAttachment`). They are stored
insert-only in `communication_delivery_attachments` when the delivery is queued and read back by `DeliveryProcessor` when it
sends. The ticket email attaches the order's invoice, rendered by `Events\Application\TicketInvoicePdf` through the
dependency-free `Shared\Application\SimplePdf`.

## Tests

`make test` runs the suite in parallel with paratest (`TEST_PROCESSES`, default 4). Every worker rebuilds the schema of
its own database (`onechurch_symfony_test_1`, `_2`, ...) and writes pictures to its own directory, which
`tests/bootstrap.php` sets up from the worker number. Test databases run with `synchronous_commit = off`. Use
`make test-serial ARGS='--filter name'` (plain PHPUnit, database `onechurch_symfony_test`) to debug one test. Do not run
two suites against the same databases at once; for a second run copy `phpunit.dist.xml` and change the database name.

## Production

Ubuntu VPS with host nginx and PHP-FPM: see `docs/deployment.md` (server setup, secrets, `deploy/release.sh`, rollback, acceptance checklist).
