-- Week 10 Lesson 2, Task 3 (transaction): subjects need a slots_left column.
-- Paste the WHOLE file in phpMyAdmin's SQL tab and click Go. Safe to run again:
-- it only adds the column if it is missing, and never resets a count that is already there.
-- (If you rebuild wst_school with the Week 9 setup.sql, run schema-changes.sql and then this file again.)

USE wst_school;

ALTER TABLE subjects
  ADD COLUMN IF NOT EXISTS slots_left SMALLINT UNSIGNED NOT NULL DEFAULT 30;

-- Optional, to see the "no slots left" message: close one subject, then try to enrol in it.
-- UPDATE subjects SET slots_left = 0 WHERE code = 'GE101';
