-- Migration to add recurrence_group_id for grouping recurring appointments
-- Run this after the base schema.sql and migration_teacher_features.sql

USE projet_web_3;

-- Add recurrence_group_id column to appointments table (ignore if already exists)
SET @dbname = DATABASE();
SET @tablename = "appointments";
SET @columnname = "recurrence_group_id";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(64) NULL AFTER course_id")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add index for faster lookups (ignore if already exists)
SET @indexname = "idx_recurrence_group";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (index_name = @indexname)
  ) > 0,
  "SELECT 1",
  CONCAT("CREATE INDEX ", @indexname, " ON ", @tablename, "(recurrence_group_id)")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Note: recurrence_group_id will be a UUID or timestamp-based unique identifier
-- that groups all appointments created from the same recurrence rule

