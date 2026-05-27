<?php
declare(strict_types=1);

namespace App;

use PDO;

final class AuthService
{
    private bool $usersTableEnsured = false;
    private bool $loginSessionsTableEnsured = false;

    public function __construct(private PDO $pdo)
    {
    }

    public function register(string $username, string $email, string $password, int $status = 1): int
    {
        $this->ensureUsersTable();
        
        $stmt = $this->pdo->prepare('SELECT username, email FROM users WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute(['username' => $username, 'email' => $email]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            if (strcasecmp($existingUser['username'], $username) === 0) {
                throw new \RuntimeException('该用户名已被注册');
            }
            if (strcasecmp($existingUser['email'], $email) === 0) {
                throw new \RuntimeException('该邮箱已被注册');
            }
            throw new \RuntimeException('用户名或邮箱已存在');
        }

        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users');
        $userCount = (int) $stmt->fetchColumn();
        $groupId = $userCount === 0 ? 1 : 2;
        if ($groupId === 1) {
            $status = 1; // 创始超级管理员默认激活
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, password_hash, group_id, status, created_at, updated_at) VALUES (:username, :email, :password_hash, :group_id, :status, NOW(), NOW())'
        );
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $hashedPassword,
            'group_id' => $groupId,
            'status' => $status,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function login(string $identity, string $password): ?array
    {
        $this->ensureUsersTable();
        $stmt = $this->pdo->prepare('SELECT id, username, email, password_hash, group_id, status, session_version FROM users WHERE email = :email_identity OR username = :username_identity LIMIT 1');
        $stmt->execute([
            'email_identity' => $identity,
            'username_identity' => $identity,
        ]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        if ((int)$user['status'] === 0) {
            throw new \RuntimeException('您的账号正在审核中，请耐心等待');
        }
        if ((int)$user['status'] === -1) {
            throw new \RuntimeException('您的账号已被禁用');
        }
        if ((int)$user['status'] === -2) {
            throw new \RuntimeException('您的账号已被拉黑');
        }

        // 检查用户组是否被禁用
        $groupStmt = $this->pdo->prepare('SELECT disabled FROM user_groups WHERE id = :id LIMIT 1');
        $groupStmt->execute(['id' => $user['group_id']]);
        $group = $groupStmt->fetch();
        if ($group && (int)$group['disabled'] === 1) {
            throw new \RuntimeException('您所属的用户组已被禁用，无法登录');
        }

        // 更新最后登录时间
        $updateStmt = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $updateStmt->execute(['id' => $user['id']]);

        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'group_id' => (int) $user['group_id'],
            'status' => (int) $user['status'],
            'session_version' => (int) $user['session_version'],
        ];
    }

    public function findUserById(int $id): ?array
    {
        $this->ensureUsersTable();
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.username, u.email, u.avatar, u.group_id, u.status, u.session_version, u.created_at, g.name as group_name, g.permissions, g.color, g.icon 
             FROM users u 
             LEFT JOIN user_groups g ON u.group_id = g.id 
             WHERE u.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        $permissions = [];
        if (!empty($user['permissions'])) {
            $permissions = json_decode($user['permissions'], true) ?: [];
        }

        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'avatar' => $user['avatar'] ?? '',
            'group_id' => (int) $user['group_id'],
            'status' => (int) $user['status'],
            'session_version' => (int) $user['session_version'],
            'group_name' => $user['group_name'] ?? '未知用户组',
            'group_color' => $user['color'] ?? '',
            'group_icon' => $user['icon'] ?? '',
            'permissions' => $permissions,
            'is_super_admin' => ($permissions['all'] ?? false) === true,
            'created_at' => $user['created_at'],
        ];
    }

    public function updateProfile(int $id, string $username, string $email): void
    {
        $this->ensureUsersTable();
        
        $stmt = $this->pdo->prepare('SELECT id, username, email FROM users WHERE (username = :username OR email = :email) AND id != :id LIMIT 1');
        $stmt->execute(['username' => $username, 'email' => $email, 'id' => $id]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            if (strcasecmp($existingUser['username'], $username) === 0) {
                throw new \RuntimeException('该用户名已被其他用户使用');
            }
            if (strcasecmp($existingUser['email'], $email) === 0) {
                throw new \RuntimeException('该邮箱已被其他用户使用');
            }
            throw new \RuntimeException('用户名或邮箱已被使用');
        }

        $stmt = $this->pdo->prepare('UPDATE users SET username = :username, email = :email, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'id' => $id,
        ]);
    }

    public function updateAvatar(int $id, ?string $avatarPath): void
    {
        $this->ensureUsersTable();
        $stmt = $this->pdo->prepare('UPDATE users SET avatar = :avatar, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'avatar' => $avatarPath ?? '',
            'id' => $id,
        ]);
    }

    public function verifyPassword(int $id, string $password): bool
    {
        $this->ensureUsersTable();
        $stmt = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        if (!$user) {
            return false;
        }
        return password_verify($password, $user['password_hash']);
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->ensureUsersTable();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash, session_version = session_version + 1, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'password_hash' => $hashedPassword,
            'id' => $id,
        ]);
        $clearRememberStmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $clearRememberStmt->execute(['user_id' => $id]);
    }

    public function bumpSessionVersion(int $id): int
    {
        $this->ensureUsersTable();
        $stmt = $this->pdo->prepare('UPDATE users SET session_version = session_version + 1, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $queryStmt = $this->pdo->prepare('SELECT session_version FROM users WHERE id = :id LIMIT 1');
        $queryStmt->execute(['id' => $id]);
        $version = $queryStmt->fetchColumn();
        return (int) ($version !== false ? $version : 0);
    }

    public function registerLoginSession(int $userId, string $sessionId, int $maxDevices): void
    {
        $this->ensureLoginSessionsTable();
        $normalizedSessionId = trim($sessionId);
        if ($userId <= 0 || $normalizedSessionId === '') {
            return;
        }

        $deviceLimit = max(1, min(10, $maxDevices));
        $upsertStmt = $this->pdo->prepare(
            'INSERT INTO login_sessions (user_id, session_id, last_seen_at, created_at)
             VALUES (:user_id, :session_id, NOW(), NOW())
             ON DUPLICATE KEY UPDATE last_seen_at = NOW()'
        );
        $upsertStmt->execute([
            'user_id' => $userId,
            'session_id' => $normalizedSessionId,
        ]);

        $selectStmt = $this->pdo->prepare(
            'SELECT session_id FROM login_sessions WHERE user_id = :user_id ORDER BY last_seen_at DESC, id DESC'
        );
        $selectStmt->execute(['user_id' => $userId]);
        $sessionIds = $selectStmt->fetchAll(PDO::FETCH_COLUMN);
        if (!is_array($sessionIds) || count($sessionIds) <= $deviceLimit) {
            return;
        }

        $keepSessionIds = array_slice(array_values(array_filter(array_map('strval', $sessionIds))), 0, $deviceLimit);
        if (!$keepSessionIds) {
            return;
        }
        $placeholders = [];
        $params = ['user_id' => $userId];
        foreach ($keepSessionIds as $index => $keepSessionId) {
            $paramName = 'keep_' . $index;
            $placeholders[] = ':' . $paramName;
            $params[$paramName] = $keepSessionId;
        }
        $deleteStmt = $this->pdo->prepare(
            'DELETE FROM login_sessions WHERE user_id = :user_id AND session_id NOT IN (' . implode(', ', $placeholders) . ')'
        );
        $deleteStmt->execute($params);
    }

    public function hasLoginSessions(int $userId): bool
    {
        $this->ensureLoginSessionsTable();
        if ($userId <= 0) {
            return false;
        }
        $stmt = $this->pdo->prepare('SELECT 1 FROM login_sessions WHERE user_id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    public function isLoginSessionValid(int $userId, string $sessionId): bool
    {
        $this->ensureLoginSessionsTable();
        $normalizedSessionId = trim($sessionId);
        if ($userId <= 0 || $normalizedSessionId === '') {
            return false;
        }
        $stmt = $this->pdo->prepare('SELECT 1 FROM login_sessions WHERE user_id = :user_id AND session_id = :session_id LIMIT 1');
        $stmt->execute([
            'user_id' => $userId,
            'session_id' => $normalizedSessionId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function touchLoginSession(int $userId, string $sessionId): void
    {
        $this->ensureLoginSessionsTable();
        $normalizedSessionId = trim($sessionId);
        if ($userId <= 0 || $normalizedSessionId === '') {
            return;
        }
        $stmt = $this->pdo->prepare('UPDATE login_sessions SET last_seen_at = NOW() WHERE user_id = :user_id AND session_id = :session_id');
        $stmt->execute([
            'user_id' => $userId,
            'session_id' => $normalizedSessionId,
        ]);
    }

    public function removeLoginSession(int $userId, string $sessionId): void
    {
        $this->ensureLoginSessionsTable();
        $normalizedSessionId = trim($sessionId);
        if ($userId <= 0 || $normalizedSessionId === '') {
            return;
        }
        $stmt = $this->pdo->prepare('DELETE FROM login_sessions WHERE user_id = :user_id AND session_id = :session_id');
        $stmt->execute([
            'user_id' => $userId,
            'session_id' => $normalizedSessionId,
        ]);
    }

    public function findUserByEmail(string $email): ?array
    {
        $this->ensureUsersTable();
        $stmt = $this->pdo->prepare('SELECT id, email, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return [
            'id' => (int) ($row['id'] ?? 0),
            'email' => (string) ($row['email'] ?? ''),
            'status' => (int) ($row['status'] ?? 0),
        ];
    }

    public function createPasswordResetCode(int $userId, string $email, string $code, int $expiresInMinutes = 10): void
    {
        $this->ensureUsersTable();
        $this->ensurePasswordResetCodesTable();

        $throttleStmt = $this->pdo->prepare('SELECT id FROM password_reset_codes WHERE email = :email AND created_at >= (NOW() - INTERVAL 60 SECOND) ORDER BY id DESC LIMIT 1');
        $throttleStmt->execute(['email' => $email]);
        if ($throttleStmt->fetch(PDO::FETCH_ASSOC)) {
            throw new \RuntimeException('请求过于频繁，请稍后再试');
        }

        $expireStmt = $this->pdo->prepare('UPDATE password_reset_codes SET consumed_at = NOW() WHERE user_id = :user_id AND consumed_at IS NULL');
        $expireStmt->execute(['user_id' => $userId]);

        $hash = password_hash($code, PASSWORD_DEFAULT);
        $insertStmt = $this->pdo->prepare(
            'INSERT INTO password_reset_codes (user_id, email, code_hash, expires_at, attempts, created_at) VALUES (:user_id, :email, :code_hash, DATE_ADD(NOW(), INTERVAL :minutes MINUTE), 0, NOW())'
        );
        $insertStmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $insertStmt->bindValue(':email', $email, PDO::PARAM_STR);
        $insertStmt->bindValue(':code_hash', $hash, PDO::PARAM_STR);
        $insertStmt->bindValue(':minutes', $expiresInMinutes, PDO::PARAM_INT);
        $insertStmt->execute();
    }

    public function resetPasswordByEmailCode(string $email, string $code, string $newPassword): bool
    {
        $this->ensureUsersTable();
        $this->ensurePasswordResetCodesTable();

        $stmt = $this->pdo->prepare(
            'SELECT prc.id, prc.user_id, prc.code_hash, prc.attempts
             FROM password_reset_codes prc
             WHERE prc.email = :email
               AND prc.consumed_at IS NULL
               AND prc.expires_at > NOW()
             ORDER BY prc.id DESC
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$record) {
            return false;
        }

        $recordId = (int) ($record['id'] ?? 0);
        $attempts = (int) ($record['attempts'] ?? 0);
        $codeHash = (string) ($record['code_hash'] ?? '');
        if (!password_verify($code, $codeHash)) {
            $newAttempts = $attempts + 1;
            if ($newAttempts >= 5) {
                $failStmt = $this->pdo->prepare('UPDATE password_reset_codes SET attempts = :attempts, consumed_at = NOW() WHERE id = :id');
                $failStmt->execute(['attempts' => $newAttempts, 'id' => $recordId]);
            } else {
                $failStmt = $this->pdo->prepare('UPDATE password_reset_codes SET attempts = :attempts WHERE id = :id');
                $failStmt->execute(['attempts' => $newAttempts, 'id' => $recordId]);
            }
            return false;
        }

        $userId = (int) ($record['user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }

        $passwordStmt = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $passwordStmt->execute(['id' => $userId]);
        $passwordRow = $passwordStmt->fetch(PDO::FETCH_ASSOC);
        $oldHash = (string) ($passwordRow['password_hash'] ?? '');
        if ($oldHash !== '' && password_verify($newPassword, $oldHash)) {
            throw new \RuntimeException('新密码不能与原密码相同');
        }

        $this->ensureRememberTokensTable();
        $txStarted = false;
        try {
            $txStarted = $this->pdo->beginTransaction();
        } catch (\Throwable $e) {
            $txStarted = false;
        }
        if (!$txStarted) {
            $txStarted = $this->pdo->inTransaction();
        }
        try {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash, session_version = session_version + 1, updated_at = NOW() WHERE id = :id');
            $updateStmt->execute([
                'password_hash' => $hash,
                'id' => $userId,
            ]);

            $consumeStmt = $this->pdo->prepare('UPDATE password_reset_codes SET consumed_at = NOW() WHERE id = :id');
            $consumeStmt->execute(['id' => $recordId]);

            $clearRememberStmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
            $clearRememberStmt->execute(['user_id' => $userId]);

            if ($txStarted && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
            return true;
        } catch (\Throwable $e) {
            if ($txStarted && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function createRememberToken(int $userId, string $token, int $expiresInDays = 30): void
    {
        $this->ensureRememberTokensTable();
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiresInDays} days"));
        $tokenHash = hash('sha256', $token);
        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_tokens (user_id, token, expires_at, created_at) VALUES (:user_id, :token, :expires_at, NOW())'
        );
        $stmt->execute([
            'user_id' => $userId,
            'token' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
    }

    public function findUserByRememberToken(string $token): ?array
    {
        $this->ensureRememberTokensTable();
        $tokenHash = hash('sha256', $token);
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.username, u.email, u.avatar, u.session_version, u.created_at 
             FROM users u 
             INNER JOIN remember_tokens rt ON u.id = rt.user_id 
             WHERE rt.token = :token AND rt.expires_at > NOW() 
             LIMIT 1'
        );
        $stmt->execute(['token' => $tokenHash]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'avatar' => $user['avatar'] ?? '',
            'session_version' => (int) ($user['session_version'] ?? 0),
            'created_at' => $user['created_at'],
        ];
    }

    public function deleteRememberToken(string $token): void
    {
        $this->ensureRememberTokensTable();
        $tokenHash = hash('sha256', $token);
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE token = :token_hash OR token = :token_raw');
        $stmt->execute([
            'token_hash' => $tokenHash,
            'token_raw' => $token,
        ]);
    }

    public function deleteExpiredRememberTokens(): void
    {
        $this->ensureRememberTokensTable();
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE expires_at <= NOW()');
        $stmt->execute();
    }

    public function logUserAuthEvent(int $userId, string $action, string $description, ?string $ipAddress = null): void
    {
        $this->ensureUserAuthLogsTable();
        $normalizedAction = trim($action);
        if (!in_array($normalizedAction, ['login', 'logout'], true)) {
            $normalizedAction = 'login';
        }
        $stmt = $this->pdo->prepare('INSERT INTO user_auth_logs (user_id, action, description, ip_address, created_at) VALUES (:user_id, :action, :description, :ip_address, NOW())');
        $stmt->execute([
            'user_id' => $userId,
            'action' => $normalizedAction,
            'description' => trim($description),
            'ip_address' => $ipAddress !== null ? trim($ipAddress) : null,
        ]);
    }

    private function ensureRememberTokensTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS remember_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                token VARCHAR(255) NOT NULL UNIQUE,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    private function ensureLoginSessionsTable(): void
    {
        if ($this->loginSessionsTableEnsured) {
            return;
        }
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS login_sessions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                session_id VARCHAR(128) NOT NULL,
                last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_session (user_id, session_id),
                INDEX idx_user_seen (user_id, last_seen_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->loginSessionsTableEnsured = true;
    }

    private function ensurePasswordResetCodesTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS password_reset_codes (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                email VARCHAR(120) NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                consumed_at TIMESTAMP NULL DEFAULT NULL,
                attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email (email),
                INDEX idx_user_id (user_id),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    private function ensureUserAuthLogsTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS user_auth_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                action VARCHAR(20) NOT NULL,
                description VARCHAR(255) NOT NULL DEFAULT \'\',
                ip_address VARCHAR(64) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_created (user_id, created_at),
                INDEX idx_action (action)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    private function ensureUsersTable(): void
    {
        if ($this->usersTableEnsured) {
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS user_groups (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(50) NOT NULL UNIQUE,
                permissions JSON NOT NULL,
                color VARCHAR(20) DEFAULT NULL,
                icon VARCHAR(50) DEFAULT NULL,
                storage_limit_gb DECIMAL(10,2) NOT NULL DEFAULT 0,
                is_system TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // 检查并添加 color 字段（兼容已存在的表）
        try {
            $colorColumnStmt = $this->pdo->query("SHOW COLUMNS FROM user_groups LIKE 'color'");
            if (!$colorColumnStmt->fetch()) {
                $this->pdo->exec("ALTER TABLE user_groups ADD COLUMN color VARCHAR(20) DEFAULT NULL AFTER permissions");
            }
        } catch (\Throwable $e) {
            // 忽略错误
        }

        try {
            $iconColumnStmt = $this->pdo->query("SHOW COLUMNS FROM user_groups LIKE 'icon'");
            if (!$iconColumnStmt->fetch()) {
                $this->pdo->exec("ALTER TABLE user_groups ADD COLUMN icon VARCHAR(50) DEFAULT NULL AFTER color");
            }
        } catch (\Throwable $e) {
            // 忽略错误
        }

        try {
            $storageLimitColumnStmt = $this->pdo->query("SHOW COLUMNS FROM user_groups LIKE 'storage_limit_gb'");
            if (!$storageLimitColumnStmt->fetch()) {
                $this->pdo->exec("ALTER TABLE user_groups ADD COLUMN storage_limit_gb DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER icon");
            }
        } catch (\Throwable $e) {
            // 忽略错误
        }

        // 检查并添加 disabled 字段（兼容已存在的表）
        try {
            $disabledColumnStmt = $this->pdo->query("SHOW COLUMNS FROM user_groups LIKE 'disabled'");
            if (!$disabledColumnStmt->fetch()) {
                $this->pdo->exec("ALTER TABLE user_groups ADD COLUMN disabled TINYINT(1) NOT NULL DEFAULT 0 AFTER is_system");
            }
        } catch (\Throwable $e) {
            // 忽略错误
        }

        $stmt = $this->pdo->query('SELECT COUNT(*) FROM user_groups');
        $groupCount = $stmt ? (int) $stmt->fetchColumn() : 0;
        
        if ($groupCount === 0) {
            $this->pdo->exec(
                "INSERT INTO user_groups (id, name, permissions, is_system) VALUES 
                (1, '超级管理员', '{\"all\":true}', 1),
                (2, '普通用户', '{\"login\":true}', 1),
                (3, '管理员', '{\"login\":true,\"create\":true,\"manage_users\":true,\"manage_users_approve\":true,\"manage_users_reject_blacklist\":true,\"manage_users_unban\":true,\"manage_users_edit\":true,\"manage_users_delete\":true,\"manage_settings\":true}', 1)"
            );
        } elseif ($groupCount < 3) {
            // 补充创建可能缺失的系统组
            $stmt = $this->pdo->query("SELECT id FROM user_groups WHERE id = 3");
            if (!$stmt->fetch()) {
                $this->pdo->exec(
                    "INSERT INTO user_groups (id, name, permissions, is_system) VALUES 
                    (3, '管理员', '{\"login\":true,\"create\":true,\"manage_users\":true,\"manage_users_approve\":true,\"manage_users_reject_blacklist\":true,\"manage_users_unban\":true,\"manage_users_edit\":true,\"manage_users_delete\":true,\"manage_settings\":true}', 1)"
                );
            }
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS users (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(60) NOT NULL UNIQUE,
                email VARCHAR(120) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                avatar VARCHAR(255) NOT NULL DEFAULT \'\',
                group_id BIGINT UNSIGNED NOT NULL DEFAULT 2,
                status TINYINT NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $avatarColumnStmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'");
        $avatarColumn = $avatarColumnStmt ? $avatarColumnStmt->fetch() : false;
        if (!$avatarColumn) {
            $this->pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NOT NULL DEFAULT '' AFTER password_hash");
        }

        $groupColumnStmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'group_id'");
        $groupColumn = $groupColumnStmt ? $groupColumnStmt->fetch() : false;
        if (!$groupColumn) {
            $this->pdo->exec("ALTER TABLE users ADD COLUMN group_id BIGINT UNSIGNED NOT NULL DEFAULT 2 AFTER avatar");
            // 将第一个用户设为超级管理员
            $this->pdo->exec("UPDATE users SET group_id = 1 ORDER BY id ASC LIMIT 1");
        }

        $statusColumnStmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
        $statusColumn = $statusColumnStmt ? $statusColumnStmt->fetch() : false;
        if (!$statusColumn) {
            $this->pdo->exec("ALTER TABLE users ADD COLUMN status TINYINT NOT NULL DEFAULT 1 AFTER group_id");
        }

        $sessionVersionStmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'session_version'");
        $sessionVersionCol = $sessionVersionStmt ? $sessionVersionStmt->fetch() : false;
        if (!$sessionVersionCol) {
            $this->pdo->exec("ALTER TABLE users ADD COLUMN session_version INT NOT NULL DEFAULT 0 AFTER status");
        }

        $lastLoginColumnStmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'");
        $lastLoginColumn = $lastLoginColumnStmt ? $lastLoginColumnStmt->fetch() : false;
        if (!$lastLoginColumn) {
            $this->pdo->exec("ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at");
        }

        $this->usersTableEnsured = true;
    }
}
