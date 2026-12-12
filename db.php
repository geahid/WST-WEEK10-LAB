<?php
declare(strict_types=1);

// Opens the one shared PDO connection as $pdo. Every page requires this file.

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing config.php. Copy config.example.php to config.php and fill in your database details.');
}
$config = require $configFile;
$db = $config['db'];

try {
    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['name']};charset={$db['charset']}",
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // errors throw, they don't pass silently
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows come back as name => value
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        ]
    );
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());   // details go to the log, not the browser
    http_response_code(500);
    exit('Sorry, the database is unavailable right now.');
}

// Any exception a page doesn't catch ends here: logged, then a plain message.
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Something went wrong. Please try again.';
});

unset($config, $db, $configFile);   // keep the credentials out of the pages
