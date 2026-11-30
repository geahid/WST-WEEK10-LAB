# Week 10 Lesson 2: Now you build

## Set up
1. Extract `week10-lesson2.zip` into `C:\xampp\htdocs\` (it already contains the `week10` folder, so it merges into yours). It replaces only `.gitignore`, `helpers.php`, `student.php` and `students.php`. It does not contain `config.php`, so yours stays as it is.
2. phpMyAdmin > SQL tab: paste all of `lesson2-schema.sql` and click Go. It adds `subjects.slots_left` (default 30). Safe to run again.
3. If you rebuild `wst_school` with the Week 9 `setup.sql`, run `schema-changes.sql`, then `lesson2-schema.sql`, and re-create your user.

New or changed files: `lab-vuln/login-vuln.php`, `lab-vuln/login-fixed.php` (both git-ignored), `students.php` (sorting), `student.php` (enrol form), `enrolment.php`, `enrol-student.php`, `transaction-demo.php`, `least-privilege.sql`, `lesson2-schema.sql`, `helpers.php` (+ `get_string()`).

## Task 1: break your own login
1. Open `http://localhost/week10/lab-vuln/login-vuln.php`.
2. Email: `' OR '1'='1' -- ` (note the space after the two dashes). Password: anything.
3. Screenshot the "query MySQL received" box, then the Dashboard.
4. Optional: type a single `'` and screenshot the MySQL syntax error. That error is how an attacker learns the page is injectable.
5. To get in as one named user instead of "the first row": `youradmin@email' -- `.

Which character did what (reword for your evidence):
- The first `'` closes the string the page opened, so the email becomes empty.
- `OR '1'='1'` adds a condition that is always true, so every user row matches and the page takes the first.
- `-- ` (dash, dash, space) starts a comment, which hides the page's own closing quote that would otherwise cause a syntax error.

Things that would have stopped you, so you can explain them:
- The page does not `trim()` the email. Trimming would remove the space after `--`, and `--'` is not a comment.
- The field is `type="text"`. With `type="email"` the browser refuses the payload before PHP sees it.
- The page logs in if the query returns a row. Your Lesson 1 login also ran `password_verify()` after the lookup, which would have rejected this particular payload. The classic vulnerable login checks the password inside the SQL, so this page copies that. Note that `password_verify()` is not a real defence: a UNION payload could supply a hash of its own.

When done: delete the whole `lab-vuln` folder.

## Task 2: fix it, then fail to break it
1. Open `lab-vuln/login-fixed.php` and send the same payload. It shows "Invalid email or password".
2. The debug box shows the bound value (`string(16) "' OR '1'='1' -- "`) and `bool(false)` from the query. MySQL looked for a user whose email is literally that string, and none exists. The quote never had any power, because the SQL text and the value travel separately.
3. Add `Mary O'Brien` (any email) at `add-student.php`. It is stored as `Mary O'Brien` and shown through `h()` as `Mary O&#039;Brien` in the HTML, which the browser displays as `Mary O'Brien`. No code change was needed: prepared statements and `h()` already handle it.

## Task 3: challenge
**a. Sorting.** Click the Name / Email / Year headings on `students.php`, or try `?sort=year&dir=desc`. Try `?sort=junk`, `?sort=name;DROP TABLE students` and `?dir=sideways`: all give the default order with no error.
ORDER BY takes a column name, and a `?` placeholder can only be a value, so the visitor sends a key and the page looks up the SQL text in an array. Written for "card 9"; I don't have that card, so check the key names against it.

**b. Transaction.** Open `transaction-demo.php` and click Run. It prints the SELECT result before, inside and after: the enrolment row exists inside the transaction, and is gone after the rollback. The real feature is on any student page ("Enrol in a subject"). To see "no slots left": `UPDATE subjects SET slots_left = 0 WHERE code = 'GE101';`

**c. Least privilege.**
1. Edit the password in `least-privilege.sql`, run it as root, and put the same user and password in `config.php`. Reload the app and use it.
2. Make the scratch table (commented in that file), then connect as `wst_app` and run `DROP TABLE scratch;`.
   - phpMyAdmin logs in as root by default in XAMPP. Easiest is the command line: `C:\xampp\mysql\bin\mysql.exe -u wst_app -p wst_school`
   - Expected, on MariaDB: `ERROR 1142 (42000): DROP command denied to user 'wst_app'@'localhost' for table ...`. Copy your own exact message.

## Assumptions
- `slots_left` did not exist, so `lesson2-schema.sql` adds it (SMALLINT UNSIGNED, default 30).
- The lab says "Invalid email or password", so the Task 2 page uses that wording. Your real `login.php` still says "Email or password is incorrect."
- No login is required for enrolling, same as the other student pages.
- `seed-user.php` and `transaction-demo.php` only run on localhost. Delete both before deploying.

## Discussion starters (put yours in your own words)
- The fix is one habit, but it has to be applied at every query, by every person, every time. One tired late-night page is enough.
- Copied snippets and old tutorials carry the old pattern with them.
- Deadlines reward "it works" and security failures are invisible until someone exploits them.
- Code nobody reviews, internal admin pages and "temporary" scripts that never got deleted (like `login-vuln.php`) are where it survives.
- Old systems stay in production for years, and rewriting working code is rarely anyone's priority.
