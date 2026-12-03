CREATE TABLE IF NOT EXISTS bank_accounts (
 id CHAR(32) PRIMARY KEY, name VARCHAR(200) NOT NULL, bank_name VARCHAR(200) NOT NULL,
 account_number VARCHAR(80) NOT NULL, holder VARCHAR(200) NOT NULL,
 opening_balance BIGINT NOT NULL, opening_date DATE NOT NULL, note TEXT NOT NULL,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bank_transactions (
 id CHAR(32) PRIMARY KEY, account_id CHAR(32) NOT NULL,
 counter_account_id CHAR(32) NULL, direction ENUM('in','out','transfer') NOT NULL,
 amount BIGINT UNSIGNED NOT NULL, transaction_date DATE NOT NULL,
 category VARCHAR(100) NOT NULL, counterparty VARCHAR(200) NOT NULL,
 reference VARCHAR(200) NOT NULL, note TEXT NOT NULL, payment_id CHAR(32) NULL UNIQUE,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 FOREIGN KEY(account_id) REFERENCES bank_accounts(id),
 FOREIGN KEY(counter_account_id) REFERENCES bank_accounts(id),
 FOREIGN KEY(payment_id) REFERENCES payments(id), INDEX idx_bank_date(transaction_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bank_files (
 id CHAR(32) PRIMARY KEY, transaction_id CHAR(32) NOT NULL, name VARCHAR(200) NOT NULL,
 size BIGINT UNSIGNED NOT NULL, mime VARCHAR(100) NOT NULL,
 state ENUM('pending','ready') NOT NULL, created_at DATETIME NOT NULL,
 FOREIGN KEY(transaction_id) REFERENCES bank_transactions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
