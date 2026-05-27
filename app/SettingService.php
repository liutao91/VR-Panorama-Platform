<?php
declare(strict_types=1);

namespace App;

use PDO;

final class SettingService
{
    private PDO $pdo;

    private bool $tableEnsured = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function ensureTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
                setting_value TEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        $this->tableEnsured = true;
    }

    public function all(): array
    {
        $this->ensureTable();
        $stmt = $this->pdo->query('SELECT setting_key, setting_value FROM settings');
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? (string) $value : $default;
    }

    public function set(string $key, string $value): bool
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?');
        return $stmt->execute([$key, $value, $value]);
    }
}
