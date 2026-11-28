-- Tickets bought while signed in (the mobile app) are remembered against the account, so they appear in "My tickets" on
-- any device the member signs in on. Public buyers stay account-less; the column is null for them.
ALTER TABLE event_ticket_orders ADD COLUMN account_id UUID;
CREATE INDEX event_ticket_orders_account_idx ON event_ticket_orders(account_id, created_at) WHERE account_id IS NOT NULL;
