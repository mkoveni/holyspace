-- The daily birthdays and anniversaries email: when it is sent, and a log with one row per recipient per day.
ALTER TABLE life_event_settings
    ADD COLUMN digest_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN digest_send_time TIME NOT NULL DEFAULT '06:00',
    -- NULL means the church time zone.
    ADD COLUMN digest_time_zone VARCHAR(60),
    ADD COLUMN digest_send_empty BOOLEAN NOT NULL DEFAULT FALSE;

-- (local_date, account_id) is the idempotency key: a second run, or a second worker, cannot queue the same email twice.
-- The email itself, its attempts and its outcome live in Communications; delivery_id points to them. No address or
-- message text is kept here.
CREATE TABLE life_event_digests (
    id UUID PRIMARY KEY,
    local_date DATE NOT NULL,
    account_id UUID NOT NULL,
    outcome VARCHAR(20) NOT NULL CHECK (outcome IN ('QUEUED', 'SKIPPED_EMPTY', 'SKIPPED_NO_ACCESS', 'SKIPPED_NO_EMAIL', 'QUEUE_FAILED')),
    event_count INTEGER NOT NULL DEFAULT 0 CHECK (event_count >= 0),
    delivery_id UUID,
    review_hash CHAR(64),
    send_attempts INTEGER NOT NULL DEFAULT 0 CHECK (send_attempts >= 0),
    error_code VARCHAR(40) NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL,
    version BIGINT NOT NULL DEFAULT 0,
    UNIQUE (local_date, account_id),
    CHECK ((outcome = 'QUEUED') = (delivery_id IS NOT NULL AND review_hash IS NOT NULL))
);
CREATE INDEX life_event_digests_date_idx ON life_event_digests (local_date DESC);
