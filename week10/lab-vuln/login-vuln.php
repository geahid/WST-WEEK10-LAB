<?php
declare(strict_types=1);
/*
 * !!! DELIBERATELY VULNERABLE: Week 10 Lesson 2, Task 1 !!!
 * SQL injection demo for your OWN XAMPP only.
 *   - Never commit this folder (it is in .gitignore) and never upload it anywhere.
 *   - Delete the whole lab-vuln folder once you have your screenshots.
 * It refuses to run unless the request comes from this computer.
 */
require __DIR__ . '/../db.php';
require __DIR__ . '/../helpers.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This page only runs on localhost.');
}

$email = '';
$sql = null;
$user = null;
$dbError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Not trimmed on purpose. The payload ends in "-- " (dash dash SPACE): MySQL only treats "--" as a
    // comment when a space follows, and trim() would remove that space.
    $email = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');   // read, but see the note below: nothing checks it

    // THE BUG: the visitor's text is pasted straight into the SQL string.
    $sql = "SELECT id, email, name, password_hash FROM users WHERE email = '" . $email . "'";

    try {
        $user = $pdo->query($sql)->fetch() ?: null;
    } catch (PDOException $e) {
        $dbError = $e->getMessage();                   // shown below so you can see what a broken query looks like
    }
}

// Old-style logic, and the reason the payload works without a password:
// "if the query found a row, they are in". Your Lesson 1 login also ran password_verify() after the lookup.
// The classic vulnerable login does not, because the password check lived inside the SQL. This page copies that.
$loggedIn = $user !== null;

?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>login-vuln (do not deploy)</title>
<style>
body{font-family:system-ui,sans-serif;max-width:44rem;margin:0 auto;padding:1rem;line-height:1.5}
.warn{background:#b00020;color:#fff;padding:.6rem .9rem;border-radius:4px;font-weight:600}
label{display:block;margin-top:1rem;font-weight:600}
input{padding:.4rem;font:inherit;width:100%;max-width:100%;box-sizing:border-box}
button{padding:.4rem .9rem;font:inherit;margin-top:1rem;cursor:pointer}
pre{background:#f4f4f4;padding:.7rem;overflow-x:auto;white-space:pre-wrap;word-break:break-all}
.ok{background:#e8f5e9;padding:.8rem 1rem;border-radius:4px}
.err{color:#b00020}
</style></head><body>
<p class="warn">Deliberately vulnerable page. Localhost only. Delete the lab-vuln folder when you are done.</p>
<h1>Log in (vulnerable)</h1>

<form method="post" autocomplete="off">
  <label for="email">Email</label>
  <!-- type="text", not "email": the browser would refuse the payload before it ever reached PHP -->
  <input id="email" name="email" type="text" value="<?= h($email) ?>">
  <label for="password">Password</label>
  <input id="password" name="password" type="password">
  <div><button type="submit">Log in</button></div>
</form>

<?php if ($sql !== null): ?>
  <h2>The query MySQL received</h2>
  <pre><?= h($sql) ?></pre>
  <?php if ($dbError !== null): ?>
    <p class="err"><strong>MySQL error:</strong> <?= h($dbError) ?></p>
  <?php endif; ?>
<?php endif; ?>

<?php if ($loggedIn): ?>
  <div class="ok">
    <h2>Dashboard</h2>
    <p>Logged in as <strong><?= h($user['name']) ?></strong> (<?= h($user['email']) ?>).</p>
    <p>The password field was never checked.</p>
  </div>
<?php elseif ($sql !== null && $dbError === null): ?>
  <p>Email or password is incorrect.</p>
<?php endif; ?>
</body></html>
