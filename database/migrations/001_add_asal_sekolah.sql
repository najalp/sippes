-- Migrasi: tambah kolom asal sekolah pada data siswa.
-- Portabel untuk MySQL 5.7+ dan MariaDB (tidak memakai ADD COLUMN IF NOT EXISTS).
SET @col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'students'
      AND COLUMN_NAME = 'asal_sekolah'
);
SET @sql = IF(
    @col = 0,
    CONCAT('ALTER TABLE students ADD COLUMN asal_sekolah VARCHAR(150) NOT NULL DEFAULT ', QUOTE(''), ' AFTER nama'),
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
