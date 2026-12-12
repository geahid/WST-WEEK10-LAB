<?php
declare(strict_types=1);
// A stand-in for your Week 8 login.php, so you can test findUserByEmail() here.
// Your real Week 8 file keeps its own code: only the function body in auth.php is new.
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = findUserByEmail($email);

    // Always run password_verify, so an unknown email takes about as long as a wrong password.
    $hash = $user['password_hash'] ?? password_hash('not-a-real-password', PASSWORD_DEFAULT);
    $ok = password_verify($password, $hash) && $user !== null;

    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        flash_set('Welcome back, ' . $user['name'] . '.');
        redirect('students.php');
    }
    $error = 'Email or password is incorrect.';
}

page_start('Log in');
?>
<h1>Log in</h1>
<form method="post">
  <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <label for="email">Email</label>
  <input id="email" name="email" type="email" value="<?= h($email) ?>" autocomplete="username">
  <label for="password">Password</label>
  <input id="password" name="password" type="password" autocomplete="current-password">
  <div><button type="submit">Log in</button></div>
</form>
<?php page_end();
