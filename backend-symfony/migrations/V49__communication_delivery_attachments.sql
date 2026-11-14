-- Files that travel with an approved email (first use: the invoice PDF of a ticket order). They are frozen when the
-- delivery is queued and never edited, so what the sender approved is exactly what the recipient receives.
CREATE TABLE communication_delivery_attachments (
    id UUID PRIMARY KEY,
    delivery_id UUID NOT NULL REFERENCES communication_email_deliveries(id) ON DELETE CASCADE,
    position INTEGER NOT NULL CHECK (position BETWEEN 0 AND 2),
    filename VARCHAR(80) NOT NULL CHECK (filename ~ '^[A-Za-z0-9._-]{1,80}$'),
    content_type VARCHAR(40) NOT NULL CHECK (content_type = 'application/pdf'),
    content BYTEA NOT NULL,
    size_bytes INTEGER NOT NULL CHECK (size_bytes BETWEEN 1 AND 2097152 AND size_bytes = octet_length(content)),
    sha256 CHAR(64) NOT NULL,
    UNIQUE (delivery_id, position)
);

CREATE FUNCTION communication_attachments_immutable() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'delivery attachments are insert-only';
END;
$$;
CREATE TRIGGER communication_attachments_no_update BEFORE UPDATE ON communication_delivery_attachments
    FOR EACH ROW EXECUTE FUNCTION communication_attachments_immutable();
