-- Week 10: two changes to the Week 9 wst_school schema.
-- Paste the WHOLE file in phpMyAdmin's SQL tab and click Go. Safe to run again.
-- (Written for XAMPP's MariaDB. If you rebuild wst_school with the Week 9
--  setup.sql, run this file again, because the rebuild removes both changes.)

USE wst_school;

-- 1. Email must be unique, or "duplicate email" can never happen.
--    This replaces the plain index from the Week 9 EXPLAIN test, if you made it.
DROP INDEX IF EXISTS idx_students_email ON students;
ALTER TABLE students ADD UNIQUE INDEX IF NOT EXISTS uq_students_email (email);

-- 2. The users table for real logins.
--    password_hash is VARCHAR(255) on purpose: see NOTES.md.
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(120) NOT NULL,
  name          VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;
