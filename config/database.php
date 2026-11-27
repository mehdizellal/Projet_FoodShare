<?php
declare(strict_types=1);

/** Configuration XAMPP. Les variables d'environnement ont priorité. */
return [
    'host' => getenv('FOODSHARE_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('FOODSHARE_DB_PORT') ?: '3308',
    'database' => getenv('FOODSHARE_DB_NAME') ?: 'FoodShare',
    'username' => getenv('FOODSHARE_DB_USER') ?: 'root',
    'password' => getenv('FOODSHARE_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];