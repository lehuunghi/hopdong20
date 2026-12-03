ALTER TABLE files ADD COLUMN category VARCHAR(30) NOT NULL DEFAULT 'other';
ALTER TABLE files ADD COLUMN invoice_id CHAR(32) NULL;
ALTER TABLE files ADD CONSTRAINT fk_files_invoice FOREIGN KEY(invoice_id) REFERENCES invoices(id);
ALTER TABLE bank_transactions ADD COLUMN contract_id CHAR(32) NULL;
ALTER TABLE bank_transactions ADD CONSTRAINT fk_bank_contract FOREIGN KEY(contract_id) REFERENCES contracts(id);
UPDATE bank_transactions t JOIN payments p ON p.id=t.payment_id JOIN invoices i ON i.id=p.invoice_id SET t.contract_id=i.contract_id WHERE t.payment_id IS NOT NULL;
