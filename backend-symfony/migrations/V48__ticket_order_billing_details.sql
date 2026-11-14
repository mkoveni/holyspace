-- Optional billing details a buyer may give for the invoice (design 6.4). They are copied onto the invoice when it is issued;
-- an order without them is invoiced to the buyer's name only.
ALTER TABLE event_ticket_orders
    ADD COLUMN billing_name VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN billing_address VARCHAR(300) NOT NULL DEFAULT '',
    ADD COLUMN billing_vat_number VARCHAR(20) NOT NULL DEFAULT '';
