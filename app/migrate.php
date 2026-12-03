<?php
declare(strict_types=1);
function migrate_bank_and_project():void {
    db()->exec("CREATE TABLE IF NOT EXISTS trash (id CHAR(32) PRIMARY KEY,entity VARCHAR(40) NOT NULL,entity_id CHAR(32) NOT NULL,payload LONGTEXT NOT NULL,deleted_by VARCHAR(190) NOT NULL,deleted_at DATETIME NOT NULL,restored_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $schema=file_get_contents(dirname(__DIR__).'/database/upgrade-002-bank.sql');
    foreach(explode(';',$schema)as $statement)if(trim($statement)!=='')db()->exec($statement);
    $customerSchema=file_get_contents(dirname(__DIR__).'/database/upgrade-005-customers.sql');foreach(explode(';',$customerSchema)as $statement)if(trim($statement)!=='')db()->exec($statement);
    $timeline=file_get_contents(dirname(__DIR__).'/database/upgrade-004-timeline.sql');
    foreach(explode(';',$timeline)as $statement)if(trim($statement)!=='')db()->exec($statement);
    // DDL auto-commits on MySQL. Inspect every column/constraint to resume partial upgrades safely.
    foreach([
        ['bank_transactions','allocations_json',"ALTER TABLE bank_transactions ADD COLUMN allocations_json LONGTEXT NULL"],
        ['bank_transactions','transaction_time',"ALTER TABLE bank_transactions ADD COLUMN transaction_time TIME NULL"],
        ['trash','context_hash','ALTER TABLE trash ADD COLUMN context_hash CHAR(64) NULL'],
        ['contracts','customer_id','ALTER TABLE contracts ADD COLUMN customer_id CHAR(32) NULL'],
        ['files','category',"ALTER TABLE files ADD COLUMN category VARCHAR(30) NOT NULL DEFAULT 'other'"],
        ['files','invoice_id','ALTER TABLE files ADD COLUMN invoice_id CHAR(32) NULL'],
        ['bank_transactions','contract_id','ALTER TABLE bank_transactions ADD COLUMN contract_id CHAR(32) NULL'],
    ] as [$table,$column,$statement]){
        if(!sql('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$table,$column])->fetchColumn())db()->exec($statement);
    }
    foreach([
        ['contracts','fk_contract_customer','ALTER TABLE contracts ADD CONSTRAINT fk_contract_customer FOREIGN KEY(customer_id) REFERENCES customers(id)'],
        ['files','fk_files_invoice','ALTER TABLE files ADD CONSTRAINT fk_files_invoice FOREIGN KEY(invoice_id) REFERENCES invoices(id)'],
        ['bank_transactions','fk_bank_contract','ALTER TABLE bank_transactions ADD CONSTRAINT fk_bank_contract FOREIGN KEY(contract_id) REFERENCES contracts(id)'],
    ]as[$table,$constraint,$statement]){
        if(!sql('SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_NAME=?',[$table,$constraint])->fetchColumn())db()->exec($statement);
    }
    sql('UPDATE bank_transactions t JOIN payments p ON p.id=t.payment_id JOIN invoices i ON i.id=p.invoice_id SET t.contract_id=i.contract_id WHERE t.payment_id IS NOT NULL AND t.contract_id IS NULL');
}
