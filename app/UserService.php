<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class UserService
{
    public function __construct(private PDO $pdo)
    {
    }

    private bool $redemptionTablesEnsured = false;

    public function ensureRedemptionTables(): void
    {
        if ($this->redemptionTablesEnsured) {
            return;
        }

        // Check if columns exist
        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'membership_expires_at'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN membership_expires_at DATETIME NULL DEFAULT NULL');
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'fallback_group_id'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN fallback_group_id INT NULL DEFAULT NULL');
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'pending_target_group_id'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN pending_target_group_id INT NULL DEFAULT NULL');
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'pending_fallback_group_id'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN pending_fallback_group_id INT NULL DEFAULT NULL');
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'pending_effective_at'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN pending_effective_at DATETIME NULL DEFAULT NULL');
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'pending_expires_at'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN pending_expires_at DATETIME NULL DEFAULT NULL');
        }

        // Create redemption_codes table
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS redemption_codes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(64) NOT NULL UNIQUE,
            target_group_id INT NOT NULL,
            fallback_group_id INT NOT NULL,
            duration_days INT NOT NULL,
            used_by_user_id INT NULL DEFAULT NULL,
            used_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        // Update table to add used_by_user_id and used_at columns if they don't exist
        $stmt = $this->pdo->query("SHOW COLUMNS FROM redemption_codes LIKE 'used_by_user_id'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE redemption_codes ADD COLUMN used_by_user_id INT NULL DEFAULT NULL AFTER duration_days');
            $this->pdo->exec('ALTER TABLE redemption_codes ADD COLUMN used_at TIMESTAMP NULL DEFAULT NULL AFTER used_by_user_id');
        }

        // Update table to add created_by_user_id column if it doesn't exist
        $stmt = $this->pdo->query("SHOW COLUMNS FROM redemption_codes LIKE 'created_by_user_id'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE redemption_codes ADD COLUMN created_by_user_id INT NULL DEFAULT NULL AFTER duration_days');
        }

        // Update table to add is_sent column if it doesn't exist
        $stmt = $this->pdo->query("SHOW COLUMNS FROM redemption_codes LIKE 'is_sent'");
        if (!$stmt->fetch()) {
            $this->pdo->exec('ALTER TABLE redemption_codes ADD COLUMN is_sent TINYINT(1) NOT NULL DEFAULT 0 AFTER code');
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM redemption_codes LIKE 'effect_type'");
        if (!$stmt->fetch()) {
            $this->pdo->exec("ALTER TABLE redemption_codes ADD COLUMN effect_type VARCHAR(20) NULL DEFAULT NULL AFTER used_at");
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM redemption_codes LIKE 'effect_expires_at'");
        if (!$stmt->fetch()) {
            $this->pdo->exec("ALTER TABLE redemption_codes ADD COLUMN effect_expires_at DATETIME NULL DEFAULT NULL AFTER effect_type");
        }

        $this->pdo->exec('CREATE TABLE IF NOT EXISTS user_pending_memberships (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            target_group_id INT NOT NULL,
            fallback_group_id INT NOT NULL,
            effective_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_pending (user_id, effective_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->redemptionTablesEnsured = true;
    }

    public function listRedemptionCodes(): array
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->query('
            SELECT c.*, 
                   g1.name as target_group_name, 
                   g1.color as target_group_color,
                   g1.icon as target_group_icon,
                   g2.name as fallback_group_name,
                   u.username as used_by_username,
                   creator.username as created_by_username
            FROM redemption_codes c
            LEFT JOIN user_groups g1 ON c.target_group_id = g1.id
            LEFT JOIN user_groups g2 ON c.fallback_group_id = g2.id
            LEFT JOIN users u ON c.used_by_user_id = u.id
            LEFT JOIN users creator ON c.created_by_user_id = creator.id
            ORDER BY c.id DESC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createRedemptionCode(int $targetGroupId, int $fallbackGroupId, int $durationDays, int $count = 1, int $creatorUserId = null): array
    {
        $this->ensureRedemptionTables();
        $codes = [];
        $stmt = $this->pdo->prepare('INSERT INTO redemption_codes (code, target_group_id, fallback_group_id, duration_days, created_by_user_id) VALUES (?, ?, ?, ?, ?)');
        
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(substr(md5(uniqid('', true)), 0, 12));
            $stmt->execute([$code, $targetGroupId, $fallbackGroupId, $durationDays, $creatorUserId]);
            $codes[] = $code;
        }
        
        return $codes;
    }

    public function deleteRedemptionCode(int $id): void
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->prepare('DELETE FROM redemption_codes WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function markRedemptionCodeAsSent(int $id): void
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->prepare('UPDATE redemption_codes SET is_sent = 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function clearUsedRedemptionCodes(): void
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->prepare('DELETE FROM redemption_codes WHERE used_by_user_id IS NOT NULL');
        $stmt->execute();
    }

    public function clearUnusedRedemptionCodes(): void
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->prepare('DELETE FROM redemption_codes WHERE used_by_user_id IS NULL AND (is_sent IS NULL OR is_sent = 0)');
        $stmt->execute();
    }

    public function clearSentRedemptionCodes(): void
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->prepare('DELETE FROM redemption_codes WHERE used_by_user_id IS NULL AND is_sent = 1');
        $stmt->execute();
    }

    public function redeemCode(string $code, int $userId, bool $allowSameGroupExtend = false, bool $allowStackSchedule = false): void
    {
        $this->ensureRedemptionTables();
        
        // Find code
        $stmt = $this->pdo->prepare('SELECT * FROM redemption_codes WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $redemption = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$redemption) {
            throw new RuntimeException('无效的兑换码');
        }

        if (!empty($redemption['used_by_user_id'])) {
            throw new RuntimeException('该兑换码已被使用');
        }

        // Check user eligibility
        $userStmt = $this->pdo->prepare('SELECT u.*, g.permissions FROM users u LEFT JOIN user_groups g ON u.group_id = g.id WHERE u.id = ?');
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            throw new RuntimeException('用户不存在');
        }

        $permissions = json_decode($user['permissions'] ?? '{}', true) ?: [];
        $hasManageUsersPerm = !empty($permissions['manage_users'])
            || !empty($permissions['manage_users_approve'])
            || !empty($permissions['manage_users_reject_blacklist'])
            || !empty($permissions['manage_users_unban'])
            || !empty($permissions['manage_users_edit'])
            || !empty($permissions['manage_users_delete']);

        if ($user['group_id'] == 1 || $user['group_id'] == 3 || !empty($permissions['all']) || $hasManageUsersPerm || !empty($permissions['manage_settings'])) {
            throw new RuntimeException('管理员及有管理权限的用户无法使用兑换码');
        }

        $currentGroupId = (int)$user['group_id'];
        $targetGroupId = (int)$redemption['target_group_id'];
        $pendingTargetGroupId = (int)($user['pending_target_group_id'] ?? 0);
        $hasPendingStageBeforeRedeem = !empty($user['pending_target_group_id']) && !empty($user['pending_effective_at']) && !empty($user['pending_expires_at']);
        $sameGroupWillRenewCurrentStage = $currentGroupId === $targetGroupId && (!$hasPendingStageBeforeRedeem || $pendingTargetGroupId === $targetGroupId);
        if ($sameGroupWillRenewCurrentStage && !$allowSameGroupExtend) {
            throw new RuntimeException('__SAME_GROUP_CONFIRM_REQUIRED__');
        }

        $hasActiveMembership = !empty($user['membership_expires_at']) && strtotime((string)$user['membership_expires_at']) !== false && strtotime((string)$user['membership_expires_at']) > time();
        if ($hasActiveMembership && !$sameGroupWillRenewCurrentStage && !$allowStackSchedule) {
            $lastQueueStmt = $this->pdo->prepare('
                SELECT target_group_id, expires_at
                FROM user_pending_memberships
                WHERE user_id = ?
                ORDER BY effective_at DESC, id DESC
                LIMIT 1
            ');
            $lastQueueStmt->execute([$userId]);
            $lastQueue = $lastQueueStmt->fetch(PDO::FETCH_ASSOC);

            $nextEffectiveAt = '';
            if ($lastQueue) {
                $nextEffectiveAt = (string)$lastQueue['expires_at'];
            } elseif ($hasPendingStageBeforeRedeem) {
                $nextEffectiveAt = (string)$user['pending_expires_at'];
            } else {
                $nextEffectiveAt = (string)$user['membership_expires_at'];
            }
            $nextExpiresAt = date('Y-m-d H:i:s', strtotime("+{$redemption['duration_days']} days", strtotime($nextEffectiveAt)));
            $targetGroup = $this->getGroupById($targetGroupId);
            $targetGroupName = $targetGroup['name'] ?? ('用户组#' . $targetGroupId);
            $payload = json_encode([
                'target_group_name' => $targetGroupName,
                'effective_at' => date('Y-m-d H:i', strtotime($nextEffectiveAt)),
                'expires_at' => date('Y-m-d H:i', strtotime($nextExpiresAt)),
            ], JSON_UNESCAPED_UNICODE);
            throw new RuntimeException('__STACK_CONFIRM_REQUIRED__' . $payload);
        }

        try {
            $this->pdo->beginTransaction();

            $effectType = ($currentGroupId === $targetGroupId) ? 'renew' : 'upgrade';
            $expiresAt = date('Y-m-d H:i:s', strtotime("+{$redemption['duration_days']} days"));
            $hasPendingStage = !empty($user['pending_target_group_id']) && !empty($user['pending_effective_at']) && !empty($user['pending_expires_at']);

            if ($currentGroupId === $targetGroupId && (!$hasPendingStage || (int)$user['pending_target_group_id'] === $targetGroupId)) {
                $updateStmt = $this->pdo->prepare('
                    UPDATE users
                    SET group_id = ?,
                        fallback_group_id = ?,
                        membership_expires_at = DATE_ADD(
                            CASE
                                WHEN membership_expires_at IS NOT NULL AND membership_expires_at > NOW()
                                    THEN membership_expires_at
                                ELSE NOW()
                            END,
                            INTERVAL ? DAY
                        )
                    WHERE id = ?
                ');
                $updateStmt->execute([
                    $redemption['target_group_id'],
                    $redemption['fallback_group_id'],
                    (int)$redemption['duration_days'],
                    $userId
                ]);
            } else {
                if ($hasActiveMembership) {
                    if ($hasPendingStage) {
                        $lastQueueStmt = $this->pdo->prepare('
                            SELECT id, target_group_id, expires_at
                            FROM user_pending_memberships
                            WHERE user_id = ?
                            ORDER BY effective_at DESC, id DESC
                            LIMIT 1
                        ');
                        $lastQueueStmt->execute([$userId]);
                        $lastQueue = $lastQueueStmt->fetch(PDO::FETCH_ASSOC);
                        if ($lastQueue) {
                            if ((int)$lastQueue['target_group_id'] === (int)$redemption['target_group_id']) {
                                $queueExtendStmt = $this->pdo->prepare('UPDATE user_pending_memberships SET expires_at = DATE_ADD(expires_at, INTERVAL ? DAY) WHERE id = ?');
                                $queueExtendStmt->execute([(int)$redemption['duration_days'], (int)$lastQueue['id']]);
                                $queueReadStmt = $this->pdo->prepare('SELECT expires_at FROM user_pending_memberships WHERE id = ? LIMIT 1');
                                $queueReadStmt->execute([(int)$lastQueue['id']]);
                                $queueRow = $queueReadStmt->fetch(PDO::FETCH_ASSOC);
                                $expiresAt = !empty($queueRow['expires_at']) ? (string)$queueRow['expires_at'] : $expiresAt;
                                $effectType = 'queued_renew';
                                $updateStmt = $queueExtendStmt;
                            } else {
                                $nextEffectiveAt = (string)$lastQueue['expires_at'];
                                $nextExpiresAt = date('Y-m-d H:i:s', strtotime("+{$redemption['duration_days']} days", strtotime($nextEffectiveAt)));
                                $queueInsertStmt = $this->pdo->prepare('INSERT INTO user_pending_memberships (user_id, target_group_id, fallback_group_id, effective_at, expires_at) VALUES (?, ?, ?, ?, ?)');
                                $queueInsertStmt->execute([$userId, $redemption['target_group_id'], $redemption['fallback_group_id'], $nextEffectiveAt, $nextExpiresAt]);
                                $expiresAt = $nextExpiresAt;
                                $effectType = 'queued_upgrade';
                                $updateStmt = $queueInsertStmt;
                            }
                        } else {
                            if ((int)$user['pending_target_group_id'] === (int)$redemption['target_group_id']) {
                                $pendingExtendStmt = $this->pdo->prepare('
                                    UPDATE users
                                    SET pending_expires_at = DATE_ADD(pending_expires_at, INTERVAL ? DAY)
                                    WHERE id = ?
                                ');
                                $pendingExtendStmt->execute([(int)$redemption['duration_days'], $userId]);
                                $pendingReadStmt = $this->pdo->prepare('SELECT pending_expires_at FROM users WHERE id = ? LIMIT 1');
                                $pendingReadStmt->execute([$userId]);
                                $pendingRow = $pendingReadStmt->fetch(PDO::FETCH_ASSOC);
                                $expiresAt = !empty($pendingRow['pending_expires_at']) ? (string)$pendingRow['pending_expires_at'] : $expiresAt;
                                $effectType = 'pending_renew';
                                $updateStmt = $pendingExtendStmt;
                            } else {
                                $nextEffectiveAt = (string)$user['pending_expires_at'];
                                $nextExpiresAt = date('Y-m-d H:i:s', strtotime("+{$redemption['duration_days']} days", strtotime($nextEffectiveAt)));
                                $queueInsertStmt = $this->pdo->prepare('INSERT INTO user_pending_memberships (user_id, target_group_id, fallback_group_id, effective_at, expires_at) VALUES (?, ?, ?, ?, ?)');
                                $queueInsertStmt->execute([$userId, $redemption['target_group_id'], $redemption['fallback_group_id'], $nextEffectiveAt, $nextExpiresAt]);
                                $expiresAt = $nextExpiresAt;
                                $effectType = 'queued_upgrade';
                                $updateStmt = $queueInsertStmt;
                            }
                        }
                    } else {
                        $pendingEffectiveAt = (string)$user['membership_expires_at'];
                        $pendingExpiresAt = date('Y-m-d H:i:s', strtotime("+{$redemption['duration_days']} days", strtotime($pendingEffectiveAt)));
                        $updateStmt = $this->pdo->prepare('
                            UPDATE users
                            SET pending_target_group_id = ?,
                                pending_fallback_group_id = ?,
                                pending_effective_at = ?,
                                pending_expires_at = ?
                            WHERE id = ?
                        ');
                        $updateStmt->execute([
                            $redemption['target_group_id'],
                            $redemption['fallback_group_id'],
                            $pendingEffectiveAt,
                            $pendingExpiresAt,
                            $userId
                        ]);
                        $expiresAt = $pendingExpiresAt;
                        $effectType = 'pending_upgrade';
                    }
                } else {
                    $updateStmt = $this->pdo->prepare('
                        UPDATE users
                        SET group_id = ?,
                            fallback_group_id = ?,
                            membership_expires_at = ?
                        WHERE id = ?
                    ');
                    $updateStmt->execute([
                        $redemption['target_group_id'],
                        $redemption['fallback_group_id'],
                        $expiresAt,
                        $userId
                    ]);
                }
            }
            if ($updateStmt->rowCount() < 1) {
                throw new RuntimeException('会员有效期更新失败，请重试');
            }

            $expireStmt = $this->pdo->prepare('SELECT membership_expires_at FROM users WHERE id = ? LIMIT 1');
            $expireStmt->execute([$userId]);
            $updatedUser = $expireStmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($updatedUser['membership_expires_at'])) {
                $expiresAt = (string)$updatedUser['membership_expires_at'];
            }

            $updateCodeStmt = $this->pdo->prepare('UPDATE redemption_codes SET used_by_user_id = ?, used_at = NOW(), effect_type = ?, effect_expires_at = ? WHERE id = ?');
            $updateCodeStmt->execute([$userId, $effectType, $expiresAt, $redemption['id']]);

            $this->pdo->commit();
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function checkAndRevertExpiredMemberships(): void
    {
        $this->ensureRedemptionTables();
        
        $stmt = $this->pdo->query('
            SELECT id, fallback_group_id, pending_target_group_id, pending_fallback_group_id, pending_effective_at, pending_expires_at
            FROM users 
            WHERE membership_expires_at IS NOT NULL 
              AND membership_expires_at <= NOW()
        ');
        $expiredUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($expiredUsers)) {
            return;
        }

        // Revert user group without changing session_version to prevent forced logout
        foreach ($expiredUsers as $user) {
            $hasPending = !empty($user['pending_target_group_id']) && !empty($user['pending_effective_at']) && !empty($user['pending_expires_at']) && strtotime((string)$user['pending_effective_at']) !== false && strtotime((string)$user['pending_effective_at']) <= time();
            if ($hasPending) {
                $activateStmt = $this->pdo->prepare('
                    UPDATE users
                    SET group_id = pending_target_group_id,
                        fallback_group_id = pending_fallback_group_id,
                        membership_expires_at = pending_expires_at,
                        pending_target_group_id = NULL,
                        pending_fallback_group_id = NULL,
                        pending_effective_at = NULL,
                        pending_expires_at = NULL
                    WHERE id = ?
                ');
                $activateStmt->execute([$user['id']]);
                $nextQueueStmt = $this->pdo->prepare('
                    SELECT id, target_group_id, fallback_group_id, effective_at, expires_at
                    FROM user_pending_memberships
                    WHERE user_id = ?
                    ORDER BY effective_at ASC, id ASC
                    LIMIT 1
                ');
                $nextQueueStmt->execute([$user['id']]);
                $nextQueue = $nextQueueStmt->fetch(PDO::FETCH_ASSOC);
                if ($nextQueue) {
                    $fillPendingStmt = $this->pdo->prepare('
                        UPDATE users
                        SET pending_target_group_id = ?,
                            pending_fallback_group_id = ?,
                            pending_effective_at = ?,
                            pending_expires_at = ?
                        WHERE id = ?
                    ');
                    $fillPendingStmt->execute([
                        $nextQueue['target_group_id'],
                        $nextQueue['fallback_group_id'],
                        $nextQueue['effective_at'],
                        $nextQueue['expires_at'],
                        $user['id']
                    ]);
                    $deleteQueueStmt = $this->pdo->prepare('DELETE FROM user_pending_memberships WHERE id = ?');
                    $deleteQueueStmt->execute([$nextQueue['id']]);
                }
            } else {
                $fallbackId = $user['fallback_group_id'] ?: 2;
                $revertStmt = $this->pdo->prepare('
                    UPDATE users 
                    SET group_id = ?, 
                        membership_expires_at = NULL, 
                        fallback_group_id = NULL,
                        pending_target_group_id = NULL,
                        pending_fallback_group_id = NULL,
                        pending_effective_at = NULL,
                        pending_expires_at = NULL
                    WHERE id = ?
                ');
                $revertStmt->execute([$fallbackId, $user['id']]);
                $clearQueueStmt = $this->pdo->prepare('DELETE FROM user_pending_memberships WHERE user_id = ?');
                $clearQueueStmt->execute([$user['id']]);
            }
        }
    }

    // --- 用户组管理 ---

    public function listGroups(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                g.id, 
                g.name, 
                g.permissions, 
                g.color, 
                g.icon,
                g.storage_limit_gb,
                g.is_system, 
                g.disabled, 
                g.created_at, 
                g.updated_at,
                (SELECT COUNT(*) FROM users WHERE group_id = g.id) as user_count
            FROM user_groups g
            ORDER BY
                CASE g.id
                    WHEN 1 THEN 1
                    WHEN 3 THEN 2
                    WHEN 2 THEN 3
                    ELSE 4
                END ASC,
                g.id ASC
        ');
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($groups as &$group) {
            $group['permissions'] = json_decode($group['permissions'], true) ?: [];
        }
        return $groups;
    }

    public function getGroupById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, permissions, color, icon, storage_limit_gb, is_system, disabled, created_at, updated_at FROM user_groups WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $group = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($group) {
            $group['permissions'] = json_decode($group['permissions'], true) ?: [];
            return $group;
        }
        return null;
    }

    public function listAvailableGroups(): array
    {
        $stmt = $this->pdo->query('
            SELECT id, name, permissions, color, icon, storage_limit_gb, is_system, disabled, created_at, updated_at
            FROM user_groups
            WHERE disabled = 0
            ORDER BY
                CASE id
                    WHEN 1 THEN 1
                    WHEN 3 THEN 2
                    WHEN 2 THEN 3
                    ELSE 4
                END ASC,
                id ASC
        ');
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($groups as &$group) {
            $group['permissions'] = json_decode($group['permissions'], true) ?: [];
        }
        return $groups;
    }

    public function createGroup(string $name, array $permissions, ?string $color = null, ?string $icon = null, float $storageLimitGb = 0.0): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM user_groups WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $name]);
        if ($stmt->fetch()) {
            throw new RuntimeException('用户组名称已存在');
        }

        $stmt = $this->pdo->prepare('INSERT INTO user_groups (name, permissions, color, icon, storage_limit_gb, is_system, created_at, updated_at) VALUES (:name, :permissions, :color, :icon, :storage_limit_gb, 0, NOW(), NOW())');
        $stmt->execute([
            'name' => $name,
            'permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
            'color' => $color,
            'icon' => $icon,
            'storage_limit_gb' => max(0, round($storageLimitGb, 2)),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateGroup(int $id, string $name, array $permissions, ?string $color = null, int $currentUserId = 0, ?string $icon = null, float $storageLimitGb = 0.0): void
    {
        $group = $this->getGroupById($id);
        if (!$group) {
            throw new RuntimeException('用户组不存在');
        }

        if ($currentUserId !== 0) {
            // 获取当前操作者信息
            $currentUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $currentUserStmt->execute(['id' => $currentUserId]);
            $currentUser = $currentUserStmt->fetch(PDO::FETCH_ASSOC);

            // 如果当前操作者不是超级管理员（group_id != 1），不能编辑管理员用户组（id = 1 或 3）
            if ($currentUser && (int)$currentUser['group_id'] !== 1) {
                if ($id === 1 || $id === 3) {
                    throw new RuntimeException('您没有权限编辑管理员用户组');
                }
            }
        }

        $stmt = $this->pdo->prepare('SELECT id FROM user_groups WHERE name = :name AND id != :id LIMIT 1');
        $stmt->execute(['name' => $name, 'id' => $id]);
        if ($stmt->fetch()) {
            throw new RuntimeException('用户组名称已存在');
        }

        if ($group['is_system'] == 1 && $id == 1) {
            // 确保超级管理员组权限不变
            $permissions['all'] = true;
            // 确保所有细分权限也为 true
            $permissions['create_image'] = true;
            $permissions['create_video'] = true;
            $permissions['create_audio'] = true;
            $permissions['create_article'] = true;
            $permissions['create'] = true;
            $permissions['login'] = true;
            $permissions['manage_users'] = true;
            $permissions['manage_users_approve'] = true;
            $permissions['manage_users_reject_blacklist'] = true;
            $permissions['manage_users_unban'] = true;
            $permissions['manage_users_edit'] = true;
            $permissions['manage_users_delete'] = true;
            $permissions['manage_settings'] = true;
        }

        $normalizePermissions = static function (array $perms): array {
            $normalized = [];
            foreach ($perms as $permKey => $permValue) {
                if ((bool) $permValue) {
                    $normalized[(string) $permKey] = true;
                }
            }
            ksort($normalized);
            return $normalized;
        };
        $incomingPermissions = $normalizePermissions($permissions);
        $currentPermissions = is_array($group['permissions'] ?? null) ? $normalizePermissions($group['permissions']) : [];
        $incomingName = trim($name);
        $currentName = trim((string) ($group['name'] ?? ''));
        $incomingColor = trim((string) ($color ?? ''));
        $currentColor = trim((string) ($group['color'] ?? ''));
        $incomingIcon = trim((string) ($icon ?? ''));
        $currentIcon = trim((string) ($group['icon'] ?? ''));
        $incomingStorageLimitGb = max(0, round($storageLimitGb, 2));
        $currentStorageLimitGb = max(0, round((float) ($group['storage_limit_gb'] ?? 0), 2));
        if ($incomingName === $currentName && $incomingPermissions === $currentPermissions && $incomingColor === $currentColor && $incomingIcon === $currentIcon && $incomingStorageLimitGb === $currentStorageLimitGb) {
            throw new RuntimeException('未进行任何修改');
        }

        $stmt = $this->pdo->prepare('UPDATE user_groups SET name = :name, permissions = :permissions, color = :color, icon = :icon, storage_limit_gb = :storage_limit_gb, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
            'color' => $color,
            'icon' => $icon,
            'storage_limit_gb' => $incomingStorageLimitGb,
            'id' => $id,
        ]);
    }

    public function getUserStorageLimitBytes(int $userId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COALESCE(g.storage_limit_gb, 0) AS storage_limit_gb
            FROM users u
            LEFT JOIN user_groups g ON g.id = u.group_id
            WHERE u.id = :user_id
            LIMIT 1
        ');
        $stmt->execute(['user_id' => $userId]);
        $limitGb = (float) ($stmt->fetchColumn() ?: 0);
        if ($limitGb <= 0) {
            return 0;
        }
        return (int) round($limitGb * 1024 * 1024 * 1024);
    }

    public function toggleGroupDisabled(int $id, int $currentUserId = 0): array
    {
        $group = $this->getGroupById($id);
        if (!$group) {
            throw new RuntimeException('用户组不存在');
        }

        // 超级管理员组不可禁用
        if ($id === 1) {
            throw new RuntimeException('超级管理员用户组无法禁用');
        }

        if ($currentUserId !== 0) {
            $currentUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $currentUserStmt->execute(['id' => $currentUserId]);
            $currentUser = $currentUserStmt->fetch(PDO::FETCH_ASSOC);

            if ($currentUser && (int)$currentUser['group_id'] !== 1) {
                throw new RuntimeException('您没有权限操作用户组');
            }
        }

        $newDisabled = $group['disabled'] ? 0 : 1;
        $stmt = $this->pdo->prepare('UPDATE user_groups SET disabled = :disabled, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'disabled' => $newDisabled,
            'id' => $id,
        ]);

        // 如果是禁用用户组（newDisabled = 1），强制该组所有用户下线
        $affectedUsers = 0;
        if ($newDisabled === 1) {
            // 增加 session_version，使用户下次请求时因版本不匹配而被强制下线
            $affectedStmt = $this->pdo->prepare('UPDATE users SET session_version = session_version + 1 WHERE group_id = :group_id');
            $affectedStmt->execute(['group_id' => $id]);
            $affectedUsers = $affectedStmt->rowCount();
        }

        return [
            'disabled' => $newDisabled,
            'affected_users' => $affectedUsers
        ];
    }

    public function deleteGroup(int $id): void
    {
        $group = $this->getGroupById($id);
        if (!$group) {
            throw new RuntimeException('用户组不存在');
        }
        if ($group['is_system'] == 1) {
            throw new RuntimeException('系统内置用户组无法删除');
        }

        // 检查是否有用户属于该组
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE group_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('该用户组下还有用户，无法删除');
        }

        $stmt = $this->pdo->prepare('DELETE FROM user_groups WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    // --- 用户管理 ---

    public function listUsers(int $page = 1, int $limit = 20, string $search = '', array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $limit);

        $whereParts = [];
        $params = [];
        if ($search !== '') {
            $whereParts[] = '(u.username LIKE :search_username OR u.email LIKE :search_email)';
            $params['search_username'] = '%' . $search . '%';
            $params['search_email'] = '%' . $search . '%';
        }
        $groupIds = array_values(array_filter(array_map('intval', (array) ($filters['group_ids'] ?? [])), static fn(int $id): bool => $id > 0));
        if (!empty($groupIds)) {
            $groupKeys = [];
            foreach ($groupIds as $idx => $groupId) {
                $key = 'group_id_' . $idx;
                $groupKeys[] = ':' . $key;
                $params[$key] = $groupId;
            }
            $whereParts[] = 'u.group_id IN (' . implode(',', $groupKeys) . ')';
        }
        $statuses = array_values(array_filter(array_map('intval', (array) ($filters['statuses'] ?? [])), static fn(int $status): bool => in_array($status, [1, 0, -1, -2], true)));
        if (!empty($statuses)) {
            $statusKeys = [];
            foreach ($statuses as $idx => $status) {
                $key = 'status_' . $idx;
                $statusKeys[] = ':' . $key;
                $params[$key] = $status;
            }
            $whereParts[] = 'u.status IN (' . implode(',', $statusKeys) . ')';
        }
        $createdStart = trim((string) ($filters['created_start'] ?? ''));
        if ($createdStart !== '') {
            $whereParts[] = 'u.created_at >= :created_start';
            $params['created_start'] = $createdStart . ' 00:00:00';
        }
        $createdEnd = trim((string) ($filters['created_end'] ?? ''));
        if ($createdEnd !== '') {
            $whereParts[] = 'u.created_at <= :created_end';
            $params['created_end'] = $createdEnd . ' 23:59:59';
        }
        $loginStates = array_values(array_filter(array_map(static fn($v): string => trim((string) $v), (array) ($filters['login_states'] ?? [])), static fn(string $v): bool => in_array($v, ['never', 'logged'], true)));
        $hasLoginStateFilter = !empty($filters['has_login_state']);
        if ($hasLoginStateFilter) {
            if (count($loginStates) === 1) {
                if ($loginStates[0] === 'never') {
                    $whereParts[] = 'u.last_login_at IS NULL';
                } elseif ($loginStates[0] === 'logged') {
                    $whereParts[] = 'u.last_login_at IS NOT NULL';
                }
            } elseif (count($loginStates) === 0) {
                $whereParts[] = '1 = 0';
            }
        }
        $whereSql = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

        // Count total
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users u $whereSql");
        foreach ($params as $key => $value) {
            $countStmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        // Fetch users
        $sql = "SELECT u.id, u.username, u.email, u.avatar, u.group_id, u.status, u.created_at, u.last_login_at, u.membership_expires_at, u.pending_target_group_id, u.pending_effective_at, u.pending_expires_at, g.name as group_name, g.color as group_color, g.icon as group_icon, g.disabled as group_disabled, g.permissions as group_permissions, pg.name as pending_group_name
                FROM users u
                LEFT JOIN user_groups g ON u.group_id = g.id
                LEFT JOIN user_groups pg ON u.pending_target_group_id = pg.id
                $whereSql
                ORDER BY u.id DESC
                LIMIT :limit OFFSET :offset";
                
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Decode permissions JSON
        foreach ($users as &$user) {
            $user['permissions'] = json_decode($user['group_permissions'] ?? '{}', true) ?: [];
            $user['pending_queue'] = [];
            unset($user['group_permissions']);
        }
        unset($user);

        if (!empty($users)) {
            $this->ensureRedemptionTables();
            $userIds = array_values(array_map(static fn(array $item): int => (int) ($item['id'] ?? 0), $users));
            $userIds = array_values(array_filter($userIds, static fn(int $id): bool => $id > 0));
            if (!empty($userIds)) {
                $queueByUserId = [];
                $placeholders = implode(',', array_fill(0, count($userIds), '?'));
                $queueSql = "SELECT q.user_id, q.target_group_id, q.effective_at, q.expires_at, g.name AS target_group_name
                             FROM user_pending_memberships q
                             LEFT JOIN user_groups g ON q.target_group_id = g.id
                             WHERE q.user_id IN ($placeholders)
                             ORDER BY q.user_id ASC, q.effective_at ASC, q.id ASC";
                $queueStmt = $this->pdo->prepare($queueSql);
                foreach ($userIds as $idx => $id) {
                    $queueStmt->bindValue($idx + 1, $id, PDO::PARAM_INT);
                }
                $queueStmt->execute();
                $queueRows = $queueStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($queueRows as $row) {
                    $uid = (int) ($row['user_id'] ?? 0);
                    if ($uid <= 0) {
                        continue;
                    }
                    if (!isset($queueByUserId[$uid])) {
                        $queueByUserId[$uid] = [];
                    }
                    $queueByUserId[$uid][] = $row;
                }
                foreach ($users as &$user) {
                    $uid = (int) ($user['id'] ?? 0);
                    $user['pending_queue'] = $queueByUserId[$uid] ?? [];
                }
                unset($user);
            }
        }

        return [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'users' => $users,
        ];
    }

    public function createUser(string $username, string $email, string $password, int $groupId): int
    {
        if ($groupId === 1) {
            throw new RuntimeException('不能将新用户设置为超级管理员');
        }

        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute(['username' => $username, 'email' => $email]);
        if ($stmt->fetch()) {
            throw new RuntimeException('用户名或邮箱已存在');
        }

        $group = $this->getGroupById($groupId);
        if (!$group) {
            throw new RuntimeException('所选用户组不存在');
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, password_hash, group_id, created_at, updated_at) VALUES (:username, :email, :password_hash, :group_id, NOW(), NOW())'
        );
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $hashedPassword,
            'group_id' => $groupId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateUser(int $id, string $username, string $email, int $groupId, string $password = '', int $currentUserId = 0): void
    {
        $this->ensureRedemptionTables();
        if ($id !== 1 && $groupId === 1) {
            throw new RuntimeException('不能将其他用户设置为超级管理员');
        }

        // 越权保护：只有超级管理员自己能修改自己的信息，其他管理员无权修改 ID=1 的账号
        if ($id === 1 && $currentUserId !== 1) {
            throw new RuntimeException('您没有权限修改超级管理员账号');
        }

        // 获取被修改用户的当前信息
        $targetUserStmt = $this->pdo->prepare('SELECT username, email, group_id FROM users WHERE id = :id LIMIT 1');
        $targetUserStmt->execute(['id' => $id]);
        $targetUser = $targetUserStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$targetUser) {
            throw new RuntimeException('用户不存在');
        }

        // 检查是否有任何修改，如果没有任何修改，直接返回
        if ($password === '' && 
            $targetUser['username'] === $username && 
            $targetUser['email'] === $email && 
            (int)$targetUser['group_id'] === $groupId) {
            throw new RuntimeException('未进行任何修改');
        }

        $targetGroupId = (int)$targetUser['group_id'];

        $currentGroupId = 0;
        if ($currentUserId !== 0) {
            // 获取当前操作者的信息
            $currentUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $currentUserStmt->execute(['id' => $currentUserId]);
            $currentUser = $currentUserStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$currentUser) {
                throw new RuntimeException('当前操作者信息获取失败');
            }
            $currentGroupId = (int)$currentUser['group_id'];
        } else {
            // 系统操作（如邮件快捷审核）
            $currentGroupId = 1; // 赋予超级管理员权限以跳过越权检查
        }

        // 如果当前操作者不是超级管理员（group_id != 1）
        if ($currentGroupId !== 1) {
            // 禁止修改其他管理员（group_id == 3 且不是自己）
            if ($targetGroupId === 3 && $id !== $currentUserId) {
                throw new RuntimeException('您没有权限修改其他管理员的信息');
            }
            // 禁止自己修改自己的用户组
            if ($id === $currentUserId && $groupId !== $targetGroupId) {
                throw new RuntimeException('您不能修改自己的所属用户组');
            }
        }

        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id LIMIT 1');
        $stmt->execute(['username' => $username, 'email' => $email, 'id' => $id]);
        if ($stmt->fetch()) {
            throw new RuntimeException('用户名或邮箱已被使用');
        }

        $group = $this->getGroupById($groupId);
        if (!$group) {
            throw new RuntimeException('所选用户组不存在');
        }
        if ($currentGroupId !== 1) {
            $permissions = is_array($group['permissions'] ?? null) ? $group['permissions'] : [];
            $hasAnyManageUsersPerm = !empty($permissions['manage_users'])
                || !empty($permissions['manage_users_approve'])
                || !empty($permissions['manage_users_reject_blacklist'])
                || !empty($permissions['manage_users_unban'])
                || !empty($permissions['manage_users_edit'])
                || !empty($permissions['manage_users_delete']);
            if (!empty($permissions['all']) || $hasAnyManageUsersPerm || !empty($permissions['manage_settings'])) {
                throw new RuntimeException('您没有权限分配该用户组');
            }
        }

        // Prevent changing Super Admin's group ID if they are the only Super Admin
        // Simplify: just don't let ID=1 be anything other than group 1
        if ($id === 1 && $groupId !== 1) {
            throw new RuntimeException('不能修改创始超级管理员的用户组');
        }

        $isGroupChanged = (int)$targetUser['group_id'] !== $groupId;
        if ($password !== '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare('UPDATE users SET username = :username, email = :email, group_id = :group_id, password_hash = :password_hash, membership_expires_at = CASE WHEN :is_group_changed_for_expire = 1 THEN NULL ELSE membership_expires_at END, fallback_group_id = CASE WHEN :is_group_changed_for_fallback = 1 THEN NULL ELSE fallback_group_id END, pending_target_group_id = CASE WHEN :is_group_changed_for_pending_target = 1 THEN NULL ELSE pending_target_group_id END, pending_fallback_group_id = CASE WHEN :is_group_changed_for_pending_fallback = 1 THEN NULL ELSE pending_fallback_group_id END, pending_effective_at = CASE WHEN :is_group_changed_for_pending_effective = 1 THEN NULL ELSE pending_effective_at END, pending_expires_at = CASE WHEN :is_group_changed_for_pending_expires = 1 THEN NULL ELSE pending_expires_at END, session_version = session_version + 1, updated_at = NOW() WHERE id = :id');
            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'group_id' => $groupId,
                'password_hash' => $hashedPassword,
                'is_group_changed_for_expire' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_fallback' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_target' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_fallback' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_effective' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_expires' => $isGroupChanged ? 1 : 0,
                'id' => $id,
            ]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE users SET username = :username, email = :email, group_id = :group_id, membership_expires_at = CASE WHEN :is_group_changed_for_expire = 1 THEN NULL ELSE membership_expires_at END, fallback_group_id = CASE WHEN :is_group_changed_for_fallback = 1 THEN NULL ELSE fallback_group_id END, pending_target_group_id = CASE WHEN :is_group_changed_for_pending_target = 1 THEN NULL ELSE pending_target_group_id END, pending_fallback_group_id = CASE WHEN :is_group_changed_for_pending_fallback = 1 THEN NULL ELSE pending_fallback_group_id END, pending_effective_at = CASE WHEN :is_group_changed_for_pending_effective = 1 THEN NULL ELSE pending_effective_at END, pending_expires_at = CASE WHEN :is_group_changed_for_pending_expires = 1 THEN NULL ELSE pending_expires_at END, session_version = session_version + 1, updated_at = NOW() WHERE id = :id');
            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'group_id' => $groupId,
                'is_group_changed_for_expire' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_fallback' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_target' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_fallback' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_effective' => $isGroupChanged ? 1 : 0,
                'is_group_changed_for_pending_expires' => $isGroupChanged ? 1 : 0,
                'id' => $id,
            ]);
        }
        if ($isGroupChanged) {
            $clearQueueStmt = $this->pdo->prepare('DELETE FROM user_pending_memberships WHERE user_id = ?');
            $clearQueueStmt->execute([$id]);
        }
    }

    public function hasMembershipStages(int $userId): bool
    {
        $this->ensureRedemptionTables();
        $stmt = $this->pdo->prepare('SELECT membership_expires_at, pending_target_group_id, pending_effective_at, pending_expires_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }
        if (!empty($row['membership_expires_at'])) {
            return true;
        }
        if (!empty($row['pending_target_group_id']) && !empty($row['pending_effective_at']) && !empty($row['pending_expires_at'])) {
            return true;
        }
        $queueStmt = $this->pdo->prepare('SELECT id FROM user_pending_memberships WHERE user_id = :user_id LIMIT 1');
        $queueStmt->execute(['user_id' => $userId]);
        return (bool) $queueStmt->fetch(PDO::FETCH_ASSOC);
    }

    public function listUserAuthLogs(int $userId, int $limit = 200): array
    {
        $this->ensureUserAuthLogsTable();
        $limit = max(1, min(500, $limit));
        $stmt = $this->pdo->prepare(
            "SELECT created_at, action, description, ip_address
             FROM user_auth_logs
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT {$limit}"
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(static function (array $row): array {
            return [
                'created_at' => (string) ($row['created_at'] ?? ''),
                'action' => (string) ($row['action'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'ip_address' => (string) ($row['ip_address'] ?? ''),
            ];
        }, $rows);
    }

    public function clearUserAuthLogs(int $userId): int
    {
        $this->ensureUserAuthLogsTable();
        $stmt = $this->pdo->prepare('DELETE FROM user_auth_logs WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        return max(0, (int) $stmt->rowCount());
    }

    public function clearAllUserAuthLogs(): int
    {
        $this->ensureUserAuthLogsTable();
        $stmt = $this->pdo->prepare('DELETE FROM user_auth_logs');
        $stmt->execute();
        return max(0, (int) $stmt->rowCount());
    }

    public function deleteUser(int $id, int $currentUserId = 0): void
    {
        if ($id === 1) {
            throw new RuntimeException('不能删除创始超级管理员');
        }

        if ($currentUserId !== 0) {
            // 获取当前操作者信息
            $currentUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $currentUserStmt->execute(['id' => $currentUserId]);
            $currentUser = $currentUserStmt->fetch(PDO::FETCH_ASSOC);

            // 获取被删除者信息
            $targetUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $targetUserStmt->execute(['id' => $id]);
            $targetUser = $targetUserStmt->fetch(PDO::FETCH_ASSOC);

            if ($currentUser && $targetUser && (int)$currentUser['group_id'] !== 1) {
                if ((int)$targetUser['group_id'] === 1 || (int)$targetUser['group_id'] === 3) {
                    throw new RuntimeException('您没有权限删除管理员账号');
                }
            }
        }
        
        // 尝试从黑名单中移除
        $userStmt = $this->pdo->prepare('SELECT username, email FROM users WHERE id = :id');
        $userStmt->execute(['id' => $id]);
        $user = $userStmt->fetch();
        if ($user) {
            $this->removeFromBlacklist($user['username'], $user['email']);
        }
        
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        
        // 可选：删除用户关联的文件、文章等
    }

    // --- 用户状态与黑名单管理 ---

    public function updateUserStatus(int $id, int $status, int $currentUserId = 0): void
    {
        if ($id === 1 && $status !== 1) {
            throw new RuntimeException('不能修改创始超级管理员的状态');
        }

        if ($currentUserId !== 0) {
            $currentUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $currentUserStmt->execute(['id' => $currentUserId]);
            $currentUser = $currentUserStmt->fetch(PDO::FETCH_ASSOC);

            $targetUserStmt = $this->pdo->prepare('SELECT group_id FROM users WHERE id = :id LIMIT 1');
            $targetUserStmt->execute(['id' => $id]);
            $targetUser = $targetUserStmt->fetch(PDO::FETCH_ASSOC);

            if ($currentUser && $targetUser && (int)$currentUser['group_id'] !== 1) {
                if ((int)$targetUser['group_id'] === 1 || (int)$targetUser['group_id'] === 3) {
                    throw new RuntimeException('您没有权限修改管理员账号的状态');
                }
            }
        }

        $stmt = $this->pdo->prepare('UPDATE users SET status = :status, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);
    }

    private function ensureBlacklistTable(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS registration_blacklist (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(60) NULL,
            email VARCHAR(120) NULL,
            reason VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_blacklist_username (username),
            UNIQUE KEY uniq_blacklist_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    private function ensureUserAuthLogsTable(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS user_auth_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            action VARCHAR(20) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT \'\',
            ip_address VARCHAR(64) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_created (user_id, created_at),
            INDEX idx_action (action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function isBlacklisted(string $username, string $email): bool
    {
        $this->ensureBlacklistTable();
        $stmt = $this->pdo->prepare('SELECT id FROM registration_blacklist WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute(['username' => $username, 'email' => $email]);
        return (bool)$stmt->fetch();
    }

    public function addToBlacklist(string $username, string $email, string $reason = ''): void
    {
        $this->ensureBlacklistTable();
        $stmt = $this->pdo->prepare('INSERT IGNORE INTO registration_blacklist (username, email, reason) VALUES (:username, :email, :reason)');
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'reason' => $reason
        ]);
    }

    public function removeFromBlacklist(string $username, string $email): void
    {
        $this->ensureBlacklistTable();
        $stmt = $this->pdo->prepare('DELETE FROM registration_blacklist WHERE username = :username OR email = :email');
        $stmt->execute(['username' => $username, 'email' => $email]);
    }

    // --- 邮件审核 Token 管理 ---

    private function ensureTokenTable(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS email_action_tokens (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            token_hash VARCHAR(64) NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            action VARCHAR(20) NOT NULL,
            role VARCHAR(20) NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            used_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token (token_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function createEmailActionToken(int $userId, string $action, string $role, int $ttlSeconds = 86400): string
    {
        $this->ensureTokenTable();
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        
        $stmt = $this->pdo->prepare('INSERT INTO email_action_tokens (token_hash, user_id, action, role, expires_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))');
        $stmt->execute([$hash, $userId, $action, $role, $ttlSeconds]);
        
        return $token;
    }

    public function consumeEmailActionToken(string $token): ?array
    {
        if ($token === '') return null;
        $this->ensureTokenTable();
        $hash = hash('sha256', $token);
        
        try {
            $this->pdo->beginTransaction();
            
            $stmt = $this->pdo->prepare('SELECT * FROM email_action_tokens WHERE token_hash = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$hash]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$row || $row['used_at'] !== null || strtotime($row['expires_at']) < time()) {
                $this->pdo->rollBack();
                return null;
            }
            
            $updateStmt = $this->pdo->prepare('UPDATE email_action_tokens SET used_at = NOW() WHERE id = ?');
            $updateStmt->execute([$row['id']]);
            
            $this->pdo->commit();
            return $row;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return null;
        }
    }
}
