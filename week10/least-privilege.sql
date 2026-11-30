-- Week 10 Lesson 2, Task 3 (least privilege).
-- Run this as root in phpMyAdmin's SQL tab. Change the password first, and use the same one in config.php.

CREATE USER IF NOT EXISTS 'wst_app'@'localhost' IDENTIFIED BY 'change-me-before-running';

-- Only what the app does: read, add, change and remove ROWS in wst_school.
-- No CREATE, ALTER, DROP, INDEX, GRANT, and nothing on any other database.
GRANT SELECT, INSERT, UPDATE, DELETE ON wst_school.* TO 'wst_app'@'localhost';

FLUSH PRIVILEGES;

-- Check what it has:
SHOW GRANTS FOR 'wst_app'@'localhost';

-- For the DROP TABLE test, make a throwaway table so you never aim DROP at real data:
--   CREATE TABLE wst_school.scratch (id INT);
-- Then, connected as wst_app (not root):
--   DROP TABLE scratch;
-- Copy the exact "command denied" message it gives you.
-- Clean up afterwards, as root:  DROP TABLE wst_school.scratch;
