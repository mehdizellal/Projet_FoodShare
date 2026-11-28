<?php
declare(strict_types=1);
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2); $key = trim($key); $value = trim($value);
        if (!preg_match('/^FOODSHARE_[A-Z_]+$/', $key) || getenv($key) !== false) continue;
        if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true) && substr($value, -1) === $value[0]) $value = substr($value, 1, -1);
        putenv($key . '=' . $value);
    }
}
return [
 'host' => getenv('FOODSHARE_DB_HOST') ?: '127.0.0.1',
 'port' => getenv('FOODSHARE_DB_PORT') ?: '3306',
 'database' => getenv('FOODSHARE_DB_NAME') ?: 'foodshare',
 'username' => getenv('FOODSHARE_DB_USER') ?: 'foodshare_app',
 'password' => getenv('FOODSHARE_DB_PASSWORD') !== false ? getenv('FOODSHARE_DB_PASSWORD') : '',
 'charset' => 'utf8mb4',
];
