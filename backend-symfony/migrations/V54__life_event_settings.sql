-- One row of life event settings, edited by staff instead of through the environment.
CREATE TABLE life_event_settings (
    id SMALLINT PRIMARY KEY CHECK (id = 1),
    week_start SMALLINT NOT NULL CHECK (week_start BETWEEN 1 AND 7),
    updated_by UUID,
    created_at TIMESTAMPTZ NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL,
    version BIGINT NOT NULL DEFAULT 0
);
INSERT INTO life_event_settings (id, week_start, created_at, updated_at) VALUES (1, 1, now(), now());
