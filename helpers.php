<?php
declare(strict_types=1);

// Small shared helpers: escaping, flash messages, redirects, page layout.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape a value for HTML output. Use it on every value you print. */
function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash_set(string $message): void
{
    $_SESSION['flash'] = $message;
}

function flash_get(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** A positive integer id from GET or POST, or null if missing or not a whole number. */
function id_from(int $inputType, string $key): ?int
{
    $id = filter_input($inputType, $key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return ($id === false || $id === null) ? null : $id;
}

/** A query-string value as a string; '' when it is missing or not a string (for example ?q[]=x). */
function get_string(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? $value : '';
}

/** The MySQL driver error number (1062 = duplicate, 1451 = parent row still referenced, 1452 = parent row missing). */
function pdo_error_code(PDOException $e): int
{
    return (int) ($e->errorInfo[1] ?? 0);
}

function find_student(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, year_level FROM students WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function not_found(string $what = 'Student'): void
{
    http_response_code(404);
    page_start('Not found');
    echo '<h1>Not found</h1><p>', h($what), ' not found.</p>',
         '<p><a href="students.php">Back to the student list</a></p>';
    page_end();
    exit;
}

function page_start(string $title): void
{
    $flash = flash_get();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">',
         '<meta name="viewport" content="width=device-width, initial-scale=1">',
         '<title>', h($title), ' - Students</title>',
         '<style>',
         'body{font-family:system-ui,sans-serif;max-width:44rem;margin:0 auto;padding:1rem;line-height:1.5}',
         'nav a{margin-right:1rem}',
         'table{width:100%;border-collapse:collapse;margin:1rem 0}',
         'th,td{text-align:left;padding:.5rem;border-bottom:1px solid #ccc}',
         'label{display:block;margin-top:1rem;font-weight:600}',
         'input,select{padding:.4rem;font:inherit;max-width:100%}',
         'button{padding:.4rem .9rem;font:inherit;margin-top:1rem;cursor:pointer}',
         '.error{color:#b00020;margin:.25rem 0 0}',
         '.flash{background:#e8f5e9;padding:.6rem .9rem;border-radius:4px}',
         '.danger{background:#b00020;color:#fff;border:0;border-radius:4px}',
         '</style></head><body>',
         '<header><nav><a href="students.php">Students</a><a href="add-student.php">Add student</a>',
         '<a href="login.php">Log in</a></nav></header><main>';
    if ($flash !== null) {
        echo '<p class="flash" role="status">', h($flash), '</p>';
    }
}

function page_end(): void
{
    echo '</main></body></html>';
}
