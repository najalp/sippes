-- Skema database SIPPSES (MySQL/MariaDB)
CREATE DATABASE IF NOT EXISTS sippses
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sippses;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'guru') NOT NULL DEFAULT 'guru',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS criteria (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kriteria VARCHAR(50) NOT NULL,
    bobot DECIMAL(4,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nisn VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    asal_sekolah VARCHAR(150) NOT NULL DEFAULT '',
    nilai_ujian DECIMAL(5,2) NOT NULL,
    nilai_raport DECIMAL(5,2) NOT NULL,
    total_skor DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    status_eligible TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_total_skor (total_skor DESC),
    INDEX idx_status (status_eligible),
    INDEX idx_nama (nama),
    INDEX idx_asal_sekolah (asal_sekolah)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS calculation_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    input_data JSON NOT NULL,
    hasil_skor DECIMAL(5,2) NOT NULL,
    hasil_status TINYINT(1) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_calc_student (student_id),
    CONSTRAINT fk_log_student FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE
) ENGINE=InnoDB;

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
