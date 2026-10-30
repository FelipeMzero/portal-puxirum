-- Add `code` and `is_archived` columns to `turmas` table
-- These are used by the class/certificate management system

ALTER TABLE turmas
  ADD COLUMN code VARCHAR(20) DEFAULT NULL AFTER nome,
  ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER code;
