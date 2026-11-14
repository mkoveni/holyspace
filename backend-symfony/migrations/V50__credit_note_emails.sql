-- The email that carries a credit note to the buyer after a refund (design 5.8). One per credit note; the evidence row lets
-- Events re-judge the frozen delivery before every send (recipient and content unchanged). Unlike the tickets email it does
-- not require the order to be paid: a credit note records a refund that already happened.
CREATE TABLE event_credit_note_emails (
    id UUID PRIMARY KEY,
    credit_note_id UUID NOT NULL UNIQUE REFERENCES event_credit_notes(id),
    order_id UUID NOT NULL REFERENCES event_ticket_orders(id),
    delivery_id UUID NOT NULL UNIQUE,
    review_hash CHAR(64) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL
);
CREATE INDEX event_credit_note_emails_order_idx ON event_credit_note_emails(order_id);
INSERT INTO communication_templates(id,template_key,name,subject,html,variables,status,version,updated_at,published_version) VALUES
 ('10000000-0000-0000-0000-00000000000e','events.credit-note','Events · Your credit note','Credit note {{number}} for {{event}}',
 '<h2>Hello {{name}}</h2><p>We have recorded a refund of {{amount}} for your {{event}} order (reference {{reference}}).</p><p>Credit note {{number}} is attached. It is also shown with your invoice in your ticket wallet.</p><p><a href="{{link}}">Open your tickets and documents</a></p><p>Refunds are paid back by our card provider to the card you used. Your bank decides how long it takes to show.</p>',
 'name,event,amount,number,reference,link','PUBLISHED',0,CURRENT_TIMESTAMP,0);
INSERT INTO communication_template_revisions(template_id,version,subject,html,variables,published_at)
 SELECT id,version,subject,html,variables,updated_at FROM communication_templates WHERE template_key='events.credit-note';
