CREATE TABLE IF NOT EXISTS users (
 id CHAR(32) PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, role ENUM('admin','viewer') NOT NULL,
 created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS contracts (
 id CHAR(32) PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE, title VARCHAR(200) NOT NULL,
 partner VARCHAR(200) NOT NULL, direction ENUM('receivable','payable') NOT NULL,
 amount BIGINT UNSIGNED NOT NULL, signed_date DATE NOT NULL, end_date DATE NULL,
 planned_date DATE NULL, completed_date DATE NULL,
 status ENUM('draft','active','completed','terminated') NOT NULL,
 note TEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 INDEX idx_contract_end(end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS invoices (
 id CHAR(32) PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE, contract_id CHAR(32) NOT NULL,
 amount BIGINT UNSIGNED NOT NULL, issued_date DATE NOT NULL, due_date DATE NOT NULL,
 note TEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 FOREIGN KEY(contract_id) REFERENCES contracts(id), INDEX idx_due(due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS payments (
 id CHAR(32) PRIMARY KEY, invoice_id CHAR(32) NOT NULL, amount BIGINT UNSIGNED NOT NULL,
 paid_date DATE NOT NULL, reference VARCHAR(200) NOT NULL, note TEXT NOT NULL,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 FOREIGN KEY(invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS files (
 id CHAR(32) PRIMARY KEY, contract_id CHAR(32) NOT NULL, name VARCHAR(200) NOT NULL,
 size BIGINT UNSIGNED NOT NULL, mime VARCHAR(100) NOT NULL,
 state ENUM('pending','ready') NOT NULL, created_at DATETIME NOT NULL,
 FOREIGN KEY(contract_id) REFERENCES contracts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS audit (
 id CHAR(32) PRIMARY KEY, actor VARCHAR(190) NOT NULL, action VARCHAR(40) NOT NULL,
 entity VARCHAR(40) NOT NULL, entity_id CHAR(32) NOT NULL, detail LONGTEXT NOT NULL,
 created_at DATETIME NOT NULL, INDEX idx_audit_time(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip_hash CHAR(64) NOT NULL,
 created_at DATETIME NOT NULL, INDEX idx_attempt(ip_hash,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_state (
 id INT PRIMARY KEY, storage_used BIGINT UNSIGNED NOT NULL DEFAULT 0,
 installed TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO app_state(id,storage_used,installed) VALUES(1,0,0);
