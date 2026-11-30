<?php
declare(strict_types=1);
// Creates a user whose password is hashed with password_hash().
// You never type a hash into the database yourself.
// Localhost only. DELETE THIS FILE before you deploy anywhere public.
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This page only runs on localhost.');
}

$values = ['email' => '', 'name' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['email'] = trim((string) ($_POST['email'] ?? ''));
    $values['name'] = trim((string) ($_POST['name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 120) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($values['name'] === '' || mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Name is required (up to 100 characters).';
    }
    // bcrypt only uses the first 72 bytes, so refuse longer passwords instead of cutting them silently.
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors['password'] = 'Password must be 8 to 72 characters.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (email, name, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$values['email'], $values['name'], password_hash($password, PASSWORD_DEFAULT)]);
            flash_set('User created. You can log in now.');
            redirect('login.php');
        } catch (PDOException $e) {
            if (pdo_error_code($e) === 1062) {
                $errors['email'] = 'That email already has an account.';
            } else {
                throw $e;
            }
        }
    }
}

page_start('Create user');
?>
<h1>Create user</h1>
<form method="post" novalidate>
  <label for="email">Email</label>
  <input id="email" name="email" type="email" value="<?= h($values['email']) ?>">
  <?php if (isset($errors['email'])): ?><p class="error"><?= h($errors['email']) ?></p><?php endif; ?>
  <label for="name">Name</label>
  <input id="name" name="name" value="<?= h($values['name']) ?>">
  <?php if (isset($errors['name'])): ?><p class="error"><?= h($errors['name']) ?></p><?php endif; ?>
  <label for="password">Password (8 to 72 characters)</label>
  <input id="password" name="password" type="password" autocomplete="new-password">
  <?php if (isset($errors['password'])): ?><p class="error"><?= h($errors['password']) ?></p><?php endif; ?>
  <div><button type="submit">Create user</button></div>
</form>
<?php page_end();
