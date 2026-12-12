<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

/**
 * Find one user by email. Returns [id, email, name, password_hash] or null.
 *
 * This is the ONLY function that knows where users live. The Week 8 version
 * read a hard-coded array; this one reads the users table. Nothing that calls
 * it (the login form, password_verify, the session code) needs to change.
 * If your Week 8 array used different key names, adjust the column names or
 * add AS aliases in the SELECT below so the returned array has the same keys.
 */
function findUserByEmail(string $email): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, email, name, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}
