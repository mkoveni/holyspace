-- The header and footer every HTML email is framed with, edited from Communications. A single row (id = 1): the brand
-- applies to all outgoing HTML mail, and the frame is applied when mail is sent, so approved message content is never altered.
CREATE TABLE communication_email_branding (
    id SMALLINT PRIMARY KEY CHECK (id = 1),
    app_name VARCHAR(80) NOT NULL,
    logo_url VARCHAR(500),
    tagline VARCHAR(120),
    accent_color CHAR(7) NOT NULL CHECK (accent_color ~ '^#[0-9A-Fa-f]{6}$'),
    header_style VARCHAR(10) NOT NULL CHECK (header_style IN ('BRAND', 'LIGHT')),
    footer_text VARCHAR(500),
    version BIGINT NOT NULL DEFAULT 0,
    updated_by UUID,
    updated_at TIMESTAMPTZ NOT NULL
);
INSERT INTO communication_email_branding(id, app_name, logo_url, tagline, accent_color, header_style, footer_text, version, updated_at)
VALUES (1, 'OneChurch', NULL, 'Together, every day', '#1B6B55', 'BRAND', NULL, 0, CURRENT_TIMESTAMP);
