# Week 10 notes

## Set up
1. Start Apache and MySQL in XAMPP. Unzip this folder to `C:\xampp\htdocs\week10\`.
2. The Week 9 `wst_school` database must exist. If it doesn't, run `week9\lesson2\setup.sql` first.
3. In phpMyAdmin's SQL tab, paste all of `schema-changes.sql` and click Go. It makes `email` unique and creates the `users` table. It is safe to run again.
4. Open `http://localhost/week10/students.php`.
5. Open `http://localhost/week10/seed-user.php`, create a user (the password is hashed with `password_hash()`), then log in at `login.php`.
6. `config.php` is listed in `.gitignore`, so `git status` should not show it. Commit `config.example.php` instead.

If you rebuild `wst_school` with the Week 9 `setup.sql`, run `schema-changes.sql` again and re-create your user, because the rebuild removes both.

## What each file does
| File | Job |
|---|---|
| `config.php`, `config.example.php` | database login details (the real one is git-ignored) |
| `db.php` | the PDO connection with the three options and a try/catch |
| `helpers.php` | `h()` escaping, flash messages, redirect, page layout |
| `student-form.php` | validation and form markup shared by add and edit |
| `students.php` | list, search, empty states |
| `student.php` | one student and their enrolments, 404 for a bad id, Delete button (POST) |
| `add-student.php`, `edit-student.php`, `delete-student.php` | create, update, delete |
| `auth.php` | `findUserByEmail()`, the only function that knows where users live |
| `login.php` | stand-in for your Week 8 login, to test `auth.php` |
| `seed-user.php` | creates a user with a hashed password (localhost only; delete before deploying) |

## To see the empty list
Students who have enrolments can't be deleted, because `enrolments.student_id` is `ON DELETE RESTRICT`. The app tells you so. To see the empty state, run `DELETE FROM enrolments WHERE id > 0;` and then `DELETE FROM students WHERE id > 0;` in the SQL tab, open `students.php`, then restore with the two SQL files above.

## Task 3 notes (check these against your own files, then reword)
**Which lines changed:** only the body of `findUserByEmail()`. It now runs a prepared `SELECT` on `users` instead of looking in the Week 8 array. The login form, the `password_verify()` check and the session code did not change.

**What if `password_hash` were `VARCHAR(60)`?** A bcrypt hash is exactly 60 characters, so it would fit today. But `PASSWORD_DEFAULT` is allowed to change to a stronger algorithm, and PHP's own docs suggest 255 characters. I tested an argon2id hash (97 characters) on a 60-character column:
- In strict mode the `INSERT` fails loudly with `#1406 Data too long`.
- In non-strict mode the hash is silently cut to 60 characters. `password_verify()` then returns `false`, so that user can never log in. That is the silent kind of failure from Week 9.

## Discussion: what is cleanly separated?
- **Clean:** the connection and credentials (`config.php`, `db.php`), escaping (`h()`), the page layout, the form validation, `find_student()`, and `findUserByEmail()`. Each can change without touching the pages that use it.
- **Not clean:** the SQL on `students`. `students.php`, `student.php`, `add-student.php`, `edit-student.php` and `delete-student.php` each contain their own queries. Renaming a column, or moving the data somewhere else, means edits in all five.
- That gap is what an interface closes: a small set of functions such as `listStudents()` and `createStudent()` that hide where the data lives. I kept the SQL in the pages because the lab asks for it, and only `find_student()` was pulled out. Put your own view in your own words for class.

## Assumptions
I don't have your Week 8 `login.php` or "card 13". The `users` columns (`id`, `email`, `name`, `password_hash`, `created_at`) and the array keys returned by `findUserByEmail()` are my guess. If your card lists different columns, or your Week 8 code expects different keys, change the `SELECT` in `auth.php` (use `AS` aliases) and the `CREATE TABLE`.
