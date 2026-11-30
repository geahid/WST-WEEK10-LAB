<?php
declare(strict_types=1);
/*
 * Week 10 Lesson 2, Task 2: the same page as login-vuln.php with the lookup back on prepare/execute.
 * It also var_dump()s what MySQL was given and what came back, so you can say exactly why the payload fails.
 * Debug output like this must never ship: it is only here for your evidence. Localhost only.
 */
require __DIR__ . '/../db.php';
require __DIR__ . '/../helpers.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This page only runs on localhost.');
}

$email = '';
$user = null;
$error = null;
$debug = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = (string) ($_POST['email'] ?? '');         // untrimmed, so this is the exact same input as login-vuln.php
    $password = (string) ($_POST['password'] ?? '');

    // THE FIX: the SQL text is fixed, and the visitor's text travels separately as a bound value.
    $template = 'SELECT id, email, name, password_hash FROM users WHERE email = ?';
    $stmt = $pdo->prepare($template);
    $stmt->execute([$email]);
    $user = $stmt->fetch() ?: null;

    ob_start();
    echo "SQL text sent to MySQL:\n", $template, "\n\nValue bound to the ? (MySQL compares the column to exactly this string):\n";
    var_dump($email);
    echo "\nvar_dump of what the query returned:\n";
    var_dump($user ?? false);                          // bool(false) means: no row has that literal email
    $debug = ob_get_clean();

    $dummy = password_hash('not-a-real-password', PASSWORD_DEFAULT);
    $ok = password_verify($password, $user['password_hash'] ?? $dummy) && $user !== null;
    if (!$ok) {
        $user = null;
        $error = 'Invalid email or password';
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>login-fixed (debug)</title>
<style>
body{font-family:system-ui,sans-serif;max-width:44rem;margin:0 auto;padding:1rem;line-height:1.5}
.note{background:#fff3cd;padding:.6rem .9rem;border-radius:4px}
label{display:block;margin-top:1rem;font-weight:600}
input{padding:.4rem;font:inherit;width:100%;max-width:100%;box-sizing:border-box}
button{padding:.4rem .9rem;font:inherit;margin-top:1rem;cursor:pointer}
pre{background:#f4f4f4;padding:.7rem;overflow-x:auto;white-space:pre-wrap;word-break:break-all}
.ok{background:#e8f5e9;padding:.8rem 1rem;border-radius:4px}
.err{color:#b00020}
</style></head><body>
<p class="note">Debug copy of the fixed login. Shows var_dump output for your Task 2 evidence. Localhost only.</p>
<h1>Log in (fixed)</h1>

<form method="post" autocomplete="off">
  <label for="email">Email</label>
  <input id="email" name="email" type="text" value="<?= h($email) ?>">
  <label for="password">Password</label>
  <input id="password" name="password" type="password">
  <div><button type="submit">Log in</button></div>
</form>

<?php if ($error !== null): ?>
  <p class="err" role="alert"><?= h($error) ?></p>
<?php endif; ?>

<?php if ($debug !== null): ?>
  <h2>What MySQL was given, and what came back</h2>
  <pre><?= h($debug) ?></pre>
<?php endif; ?>

<?php if ($user !== null): ?>
  <div class="ok">
    <h2>Dashboard</h2>
    <p>Logged in as <strong><?= h($user['name']) ?></strong> (<?= h($user['email']) ?>).</p>
  </div>
<?php endif; ?>
</body></html>
