-- Church life events: birthdays, marriages, baptisms, dedications and any type staff add later.
-- A date is a month and day with an optional year, so a birthday with an unknown year is a valid recurring entry.
CREATE TABLE life_event_types (
    code VARCHAR(40) PRIMARY KEY CHECK (code ~ '^[A-Z][A-Z0-9_]*$'),
    label VARCHAR(80) NOT NULL CHECK (btrim(label) <> ''),
    recurs_annually BOOLEAN NOT NULL,
    min_participants SMALLINT NOT NULL CHECK (min_participants >= 1),
    max_participants SMALLINT NOT NULL,
    one_per_person BOOLEAN NOT NULL DEFAULT FALSE,
    shown_in_calendar BOOLEAN NOT NULL DEFAULT FALSE,
    is_system BOOLEAN NOT NULL DEFAULT FALSE,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order INTEGER NOT NULL DEFAULT 100,
    created_at TIMESTAMPTZ NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL,
    version BIGINT NOT NULL DEFAULT 0,
    CHECK (max_participants >= min_participants)
);

INSERT INTO life_event_types (code, label, recurs_annually, min_participants, max_participants, one_per_person, shown_in_calendar, is_system, sort_order, created_at, updated_at) VALUES
    ('BIRTHDAY', 'Birthday', TRUE, 1, 1, TRUE, TRUE, TRUE, 10, now(), now()),
    ('MARRIAGE', 'Marriage anniversary', TRUE, 1, 2, FALSE, TRUE, TRUE, 20, now(), now()),
    ('BAPTISM', 'Baptism', FALSE, 1, 1, FALSE, FALSE, TRUE, 30, now(), now()),
    ('DEDICATION', 'Dedication', FALSE, 1, 1, FALSE, FALSE, TRUE, 40, now(), now());

CREATE TABLE life_events (
    id UUID PRIMARY KEY,
    type_code VARCHAR(40) NOT NULL REFERENCES life_event_types (code),
    event_month SMALLINT NOT NULL CHECK (event_month BETWEEN 1 AND 12),
    event_day SMALLINT NOT NULL CHECK (event_day BETWEEN 1 AND 31),
    event_year SMALLINT CHECK (event_year IS NULL OR event_year BETWEEN 1800 AND 2200),
    description VARCHAR(300) NOT NULL DEFAULT '',
    notes VARCHAR(2000) NOT NULL DEFAULT '',
    visibility VARCHAR(12) NOT NULL DEFAULT 'STAFF' CHECK (visibility IN ('STAFF', 'RESTRICTED')),
    status VARCHAR(10) NOT NULL DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE', 'ARCHIVED')),
    created_by UUID,
    created_at TIMESTAMPTZ NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL,
    version BIGINT NOT NULL DEFAULT 0,
    CHECK (event_day <= CASE event_month WHEN 2 THEN 29 WHEN 4 THEN 30 WHEN 6 THEN 30 WHEN 9 THEN 30 WHEN 11 THEN 30 ELSE 31 END)
);
-- Recurrence lookups (today, this week, a month on the calendar) filter on month and day.
CREATE INDEX life_events_month_day_idx ON life_events (event_month, event_day) WHERE status = 'ACTIVE';
CREATE INDEX life_events_type_idx ON life_events (type_code, status);

CREATE TABLE life_event_participants (
    event_id UUID NOT NULL REFERENCES life_events (id),
    person_id UUID NOT NULL REFERENCES people_persons (id),
    role VARCHAR(20) NOT NULL CHECK (role IN ('SUBJECT', 'SPOUSE')),
    PRIMARY KEY (event_id, person_id)
);
CREATE INDEX life_event_participants_person_idx ON life_event_participants (person_id);

CREATE TABLE life_events_audit (
    id UUID PRIMARY KEY,
    actor_id UUID,
    target_id VARCHAR(80) NOT NULL,
    action VARCHAR(60) NOT NULL,
    occurred_at TIMESTAMPTZ NOT NULL
);
CREATE INDEX life_events_audit_target_idx ON life_events_audit (target_id, occurred_at);

-- Every person with a full date of birth already has a birthday: life events own it from here on.
WITH born AS (
    SELECT gen_random_uuid() AS event_id, p.id AS person_id, p.date_of_birth AS dob
    FROM people_persons p
    WHERE p.date_of_birth IS NOT NULL AND EXTRACT(YEAR FROM p.date_of_birth) BETWEEN 1800 AND 2200
), created AS (
    INSERT INTO life_events (id, type_code, event_month, event_day, event_year, created_at, updated_at)
        SELECT event_id, 'BIRTHDAY', EXTRACT(MONTH FROM dob), EXTRACT(DAY FROM dob), EXTRACT(YEAR FROM dob), now(), now()
        FROM born
)
INSERT INTO life_event_participants (event_id, person_id, role)
    SELECT event_id, person_id, 'SUBJECT' FROM born;

INSERT INTO permissions (id, code, description) VALUES
    ('00000000-0000-0000-0000-000000000053', 'life_events.read', 'See life events, upcoming birthdays and anniversaries'),
    ('00000000-0000-0000-0000-000000000054', 'life_events.manage', 'Add, edit and archive life events'),
    ('00000000-0000-0000-0000-000000000055', 'life_events.notes.read', 'Read the private notes on life events'),
    ('00000000-0000-0000-0000-000000000056', 'life_events.settings.manage', 'Manage life event types and the daily digest schedule'),
    ('00000000-0000-0000-0000-000000000057', 'life_events.digest.receive', 'Receive the daily birthdays and anniversaries email');
INSERT INTO role_permissions (role_id, permission_id)
    SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
    WHERE r.name = 'administrator'
      AND p.code IN ('life_events.read', 'life_events.manage', 'life_events.notes.read', 'life_events.settings.manage');
