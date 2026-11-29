-- Migrasi: tambah kolom asal sekolah pada data siswa.
-- Aman dijalankan berulang kali (idempotent).
ALTER TABLE students
    ADD COLUMN IF NOT EXISTS asal_sekolah VARCHAR(150) NOT NULL DEFAULT '' AFTER nama;
