-- Migrasi: tabel jejak aktivitas pengguna (login, CRUD siswa, ubah bobot).
-- Aman dijalankan berulang kali.
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NULL,
    actor VARCHAR(50) NOT NULL DEFAULT 'sistem',
    role VARCHAR(20) NOT NULL DEFAULT '-',
    action VARCHAR(40) NOT NULL,
    entity VARCHAR(40) NOT NULL,
    entity_id INT UNSIGNED NULL,
    detail JSON NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '-',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created (created_at DESC),
    INDEX idx_audit_action (action)
) ENGINE=InnoDB;
