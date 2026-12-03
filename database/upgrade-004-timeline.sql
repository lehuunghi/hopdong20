CREATE TABLE IF NOT EXISTS milestones (
 id CHAR(32) PRIMARY KEY, contract_id CHAR(32) NOT NULL, title VARCHAR(200) NOT NULL,
 event_at DATETIME NOT NULL, status ENUM('planned','done','cancelled') NOT NULL,
 note TEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 FOREIGN KEY(contract_id) REFERENCES contracts(id), INDEX idx_milestone(contract_id,event_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
