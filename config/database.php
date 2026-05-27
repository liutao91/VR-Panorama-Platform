<?php
declare(strict_types=1);

$dbLocalFile = __DIR__ . '/database.local.php';
$localConfig = [];
if (file_exists($dbLocalFile)) {
    $localConfig = require $dbLocalFile;
}

return array_merge([
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_NAME') ?: 'user_system',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
], $localConfig);
