-- The church's own time zone: "today" for ages, gifts, birthdays and the dashboard. NULL means the deployment default.
CREATE TABLE church_settings (
    id SMALLINT PRIMARY KEY CHECK (id = 1),
    time_zone VARCHAR(64),
    updated_by UUID,
    updated_at TIMESTAMPTZ NOT NULL
);
INSERT INTO church_settings (id, time_zone, updated_at) VALUES (1, NULL, now());
