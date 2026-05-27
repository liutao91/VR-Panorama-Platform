<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class WorkbenchContentService
{
    private static bool $globalEnsured = false;
    private bool $ensured = false;

    public function __construct(private PDO $pdo, private string $publicRoot)
    {
    }

    public function ensureTables(): void
    {
        if ($this->ensured || self::$globalEnsured) {
            $this->ensured = true;
            return;
        }
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS media_folders (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                media_type VARCHAR(20) NOT NULL,
                parent_id BIGINT UNSIGNED NULL,
                folder_name VARCHAR(120) NOT NULL,
                deleted_at TIMESTAMP NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_type_parent (user_id, media_type, parent_id),
                INDEX idx_user_type_deleted (user_id, media_type, deleted_at),
                INDEX idx_user_type_parent_deleted (user_id, media_type, parent_id, deleted_at),
                INDEX idx_parent (parent_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS media_files (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                media_type VARCHAR(20) NOT NULL,
                folder_id BIGINT UNSIGNED NULL,
                file_name VARCHAR(255) NOT NULL,
                storage_path VARCHAR(255) NOT NULL,
                mime_type VARCHAR(120) NOT NULL,
                file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
                thumb_path VARCHAR(255) DEFAULT NULL,
                deleted_at TIMESTAMP NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_type_folder (user_id, media_type, folder_id),
                INDEX idx_user_type_name (user_id, media_type, file_name),
                INDEX idx_user_type_deleted (user_id, media_type, deleted_at),
                INDEX idx_user_type_folder_deleted (user_id, media_type, folder_id, deleted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS articles (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                folder_id BIGINT UNSIGNED NULL,
                article_title VARCHAR(255) NOT NULL,
                article_content LONGTEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_folder (user_id, folder_id),
                INDEX idx_user_title (user_id, article_title)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS panorama_categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                parent_id BIGINT UNSIGNED NULL,
                name VARCHAR(120) NOT NULL,
                link VARCHAR(255) DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_parent (parent_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS panorama_projects (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                file_id BIGINT UNSIGNED NOT NULL,
                category_id BIGINT UNSIGNED NULL,
                category_name VARCHAR(120) DEFAULT NULL,
                project_desc TEXT DEFAULT NULL,
                editor_state LONGTEXT NOT NULL,
                active_scene_id VARCHAR(64) DEFAULT NULL,
                share_access_mode VARCHAR(16) NOT NULL DEFAULT \'allow\',
                share_password_hash VARCHAR(255) DEFAULT NULL,
                share_password_plain VARCHAR(255) DEFAULT NULL,
                community_visible TINYINT(1) NOT NULL DEFAULT 1,
                view_count INT UNSIGNED NOT NULL DEFAULT 0,
                public_token VARCHAR(32) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_file_id (file_id),
                UNIQUE KEY uniq_public_token (public_token),
                INDEX idx_user_file (user_id, file_id),
                INDEX idx_user_category (user_id, category_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        
        // 兼容之前没有 parent_id 的情况，尝试添加该字段
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_categories LIKE 'parent_id'");
            if (!$stmt->fetch()) {
                $this->pdo->exec('ALTER TABLE panorama_categories ADD COLUMN parent_id BIGINT UNSIGNED NULL AFTER id, ADD INDEX idx_parent (parent_id)');
            }
        } catch (\Throwable $e) {
            // 忽略由于各种原因导致的修改列失败
        }

        // 兼容旧版 panorama_projects：补充分享访问控制字段
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_projects LIKE 'share_access_mode'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD COLUMN share_access_mode VARCHAR(16) NOT NULL DEFAULT 'allow' AFTER active_scene_id");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_projects LIKE 'share_password_hash'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD COLUMN share_password_hash VARCHAR(255) DEFAULT NULL AFTER share_access_mode");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_projects LIKE 'share_password_plain'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD COLUMN share_password_plain VARCHAR(255) DEFAULT NULL AFTER share_password_hash");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_projects LIKE 'community_visible'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD COLUMN community_visible TINYINT(1) NOT NULL DEFAULT 1 AFTER share_password_plain");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_projects LIKE 'view_count'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD COLUMN view_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER community_visible");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM panorama_projects LIKE 'public_token'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD COLUMN public_token VARCHAR(32) DEFAULT NULL AFTER view_count");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW INDEX FROM panorama_projects WHERE Key_name = 'uniq_public_token'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE panorama_projects ADD UNIQUE KEY uniq_public_token (public_token)");
            }
        } catch (\Throwable $e) {
            // 忽略索引补充失败，避免阻断页面
        }

        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM media_folders LIKE 'deleted_at'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE media_folders ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER folder_name");
            }
        } catch (\Throwable $e) {
        }
        try {
            $stmt = $this->pdo->query("SHOW INDEX FROM media_folders WHERE Key_name = 'idx_user_type_deleted'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE media_folders ADD INDEX idx_user_type_deleted (user_id, media_type, deleted_at)");
            }
        } catch (\Throwable $e) {
        }
        try {
            $stmt = $this->pdo->query("SHOW INDEX FROM media_folders WHERE Key_name = 'idx_user_type_parent_deleted'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE media_folders ADD INDEX idx_user_type_parent_deleted (user_id, media_type, parent_id, deleted_at)");
            }
        } catch (\Throwable $e) {
        }

        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM media_files LIKE 'deleted_at'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE media_files ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER thumb_path");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW INDEX FROM media_files WHERE Key_name = 'idx_user_type_deleted'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE media_files ADD INDEX idx_user_type_deleted (user_id, media_type, deleted_at)");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }
        try {
            $stmt = $this->pdo->query("SHOW INDEX FROM media_files WHERE Key_name = 'idx_user_type_folder_deleted'");
            if (!$stmt->fetch()) {
                $this->pdo->exec("ALTER TABLE media_files ADD INDEX idx_user_type_folder_deleted (user_id, media_type, folder_id, deleted_at)");
            }
        } catch (\Throwable $e) {
            // 忽略字段补充失败，避免阻断页面
        }

        $this->backfillPanoramaProjectPublicTokens();
        $this->ensured = true;
        self::$globalEnsured = true;
    }

    private function migrateLegacyPanoramaSharePassword(int $projectId, array &$row): void
    {
        $passwordPlain = trim((string) ($row['share_password_plain'] ?? ''));
        $passwordHash = trim((string) ($row['share_password_hash'] ?? ''));
        if ($projectId <= 0 || $passwordPlain === '') {
            return;
        }
        if ($passwordHash === '') {
            $passwordHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
        }
        $stmt = $this->pdo->prepare('UPDATE panorama_projects SET share_password_hash = ?, share_password_plain = NULL WHERE file_id = ?');
        $stmt->execute([$passwordHash !== '' ? $passwordHash : null, $projectId]);
        $row['share_password_hash'] = $passwordHash;
        $row['share_password_plain'] = null;
    }

    private function resolvePanoramaCategory(?int $categoryId): array
    {
        if ($categoryId === null || $categoryId <= 0) {
            return ['id' => null, 'name' => null];
        }
        $stmt = $this->pdo->prepare('SELECT id, name FROM panorama_categories WHERE id = ? LIMIT 1');
        $stmt->execute([$categoryId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('所选分类不存在');
        }
        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => trim((string) ($row['name'] ?? '')) !== '' ? trim((string) ($row['name'] ?? '')) : null,
        ];
    }

    public function incrementPanoramaProjectViewCount(int $projectId): void
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            return;
        }
        $viewedKey = 'viewed_project_' . $projectId;
        if (!empty($_COOKIE[$viewedKey]) || !empty($_SESSION[$viewedKey])) {
            return;
        }
        $upStmt = $this->pdo->prepare('UPDATE panorama_projects SET view_count = view_count + 1 WHERE file_id = ?');
        $upStmt->execute([$projectId]);
        $_SESSION[$viewedKey] = '1';
        if (!headers_sent()) {
            setcookie($viewedKey, '1', time() + 3600, '/');
        }
    }

    public function verifyPanoramaProjectSharePassword(int $projectId, string $inputPassword): bool
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            return false;
        }
        $password = trim($inputPassword);
        if ($password === '') {
            return false;
        }
        $stmt = $this->pdo->prepare('SELECT share_password_hash, share_password_plain FROM panorama_projects WHERE file_id = ? LIMIT 1');
        $stmt->execute([$projectId]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }
        $passwordHash = trim((string) ($row['share_password_hash'] ?? ''));
        $passwordPlain = trim((string) ($row['share_password_plain'] ?? ''));
        if ($passwordHash !== '' && password_verify($password, $passwordHash)) {
            if ($passwordPlain !== '') {
                $clearStmt = $this->pdo->prepare('UPDATE panorama_projects SET share_password_plain = NULL WHERE file_id = ?');
                $clearStmt->execute([$projectId]);
            }
            return true;
        }
        if ($passwordPlain !== '' && hash_equals($passwordPlain, $password)) {
            $newHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
            $upgradeStmt = $this->pdo->prepare('UPDATE panorama_projects SET share_password_hash = ?, share_password_plain = NULL WHERE file_id = ?');
            $upgradeStmt->execute([$newHash, $projectId]);
            return true;
        }
        return false;
    }

    private function generateRandomPanoramaPublicToken(int $length = 11): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $maxIndex = strlen($alphabet) - 1;
        $token = '';
        for ($i = 0; $i < $length; $i++) {
            $token .= $alphabet[random_int(0, $maxIndex)];
        }
        return $token;
    }

    private function createUniquePanoramaPublicToken(): string
    {
        for ($try = 0; $try < 20; $try++) {
            $token = $this->generateRandomPanoramaPublicToken();
            $stmt = $this->pdo->prepare('SELECT 1 FROM panorama_projects WHERE public_token = ? LIMIT 1');
            $stmt->execute([$token]);
            if (!$stmt->fetchColumn()) {
                return $token;
            }
        }
        throw new RuntimeException('生成项目访问短码失败，请稍后重试');
    }

    private function backfillPanoramaProjectPublicTokens(): void
    {
        try {
            $stmt = $this->pdo->query("SELECT file_id FROM panorama_projects WHERE public_token IS NULL OR public_token = '' LIMIT 100");
            $projects = $stmt ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
            if (!$projects) {
                return;
            }
            $updateStmt = $this->pdo->prepare("UPDATE panorama_projects SET public_token = ? WHERE file_id = ? AND (public_token IS NULL OR public_token = '')");
            foreach ($projects as $projectIdRaw) {
                $projectId = (int) $projectIdRaw;
                if ($projectId <= 0) {
                    continue;
                }
                $updateStmt->execute([$this->createUniquePanoramaPublicToken(), $projectId]);
            }
        } catch (\Throwable $e) {
            // 忽略历史数据回填失败，避免阻断主流程
        }
    }

    public function ensurePanoramaProjectPublicToken(int $projectId): string
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            throw new RuntimeException('项目不存在');
        }
        $stmt = $this->pdo->prepare('SELECT public_token FROM panorama_projects WHERE file_id = ? LIMIT 1');
        $stmt->execute([$projectId]);
        $token = trim((string) ($stmt->fetchColumn() ?: ''));
        if ($token !== '') {
            return $token;
        }
        $newToken = $this->createUniquePanoramaPublicToken();
        $updateStmt = $this->pdo->prepare("UPDATE panorama_projects SET public_token = ? WHERE file_id = ? AND (public_token IS NULL OR public_token = '')");
        $updateStmt->execute([$newToken, $projectId]);
        $stmt->execute([$projectId]);
        $token = trim((string) ($stmt->fetchColumn() ?: ''));
        if ($token !== '') {
            return $token;
        }
        throw new RuntimeException('生成项目访问短码失败');
    }

    public function listFolders(int $userId, string $type, string $trashMode = 'active'): array
    {
        $this->ensureTables();
        if (!in_array($trashMode, ['active', 'deleted', 'all'], true)) {
            $trashMode = 'active';
        }
        $where = ' WHERE user_id = ? AND media_type = ? ';
        if ($trashMode === 'active') {
            $where .= ' AND deleted_at IS NULL ';
        } elseif ($trashMode === 'deleted') {
            $where .= ' AND deleted_at IS NOT NULL ';
        }
        $stmt = $this->pdo->prepare('SELECT id, parent_id, folder_name, created_at, updated_at, deleted_at FROM media_folders' . $where . 'ORDER BY folder_name ASC');
        $stmt->execute([$userId, $type]);
        return $stmt->fetchAll() ?: [];
    }

    public function createFolder(int $userId, string $type, string $name, ?int $parentId): void
    {
        $this->ensureTables();
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('文件夹名称不能为空');
        }
        if ($this->existsFolderNameAtLevel($userId, $type, $parentId, $name)) {
            throw new RuntimeException('同一层级已存在同名文件夹');
        }
        $stmt = $this->pdo->prepare('INSERT INTO media_folders (user_id, media_type, parent_id, folder_name) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $type, $parentId, $name]);
    }

    public function renameFolder(int $userId, string $type, int $id, string $newName): void
    {
        $this->ensureTables();
        $newName = trim($newName);
        if ($newName === '') {
            throw new RuntimeException('文件夹名称不能为空');
        }
        $sel = $this->pdo->prepare('SELECT parent_id FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ? AND deleted_at IS NULL LIMIT 1');
        $sel->execute([$id, $userId, $type]);
        $row = $sel->fetch();
        if (!$row) {
            throw new RuntimeException('文件夹不存在');
        }
        $parentId = $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
        if ($this->existsFolderNameAtLevel($userId, $type, $parentId, $newName, $id)) {
            throw new RuntimeException('同一层级已存在同名文件夹');
        }
        $stmt = $this->pdo->prepare('UPDATE media_folders SET folder_name = ? WHERE id = ? AND user_id = ? AND media_type = ? AND deleted_at IS NULL');
        $stmt->execute([$newName, $id, $userId, $type]);
        if ($stmt->rowCount() < 1) {
            throw new RuntimeException('文件夹不存在');
        }
    }

    public function deleteFolders(int $userId, string $type, array $ids): void
    {
        $this->ensureTables();
        $ids = $this->normalizeFolderIds($ids);
        if (!$ids) {
            return;
        }
        $allFolders = $this->listFolders($userId, $type, 'all');
        $childrenMap = [];
        $validSet = [];
        foreach ($allFolders as $folder) {
            $fid = (int) $folder['id'];
            $validSet[$fid] = true;
            $pid = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
            $key = $pid === null ? 'root' : (string) $pid;
            if (!isset($childrenMap[$key])) {
                $childrenMap[$key] = [];
            }
            $childrenMap[$key][] = $fid;
        }
        $ids = array_values(array_filter($ids, static fn(int $id): bool => isset($validSet[$id])));
        if (!$ids) {
            return;
        }
        $allDeleteIds = $this->expandFolderIds($ids, $childrenMap);
        if (!$allDeleteIds) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($allDeleteIds), '?'));
        if ($type === 'article') {
            $paramsArticles = $allDeleteIds;
            $paramsArticles[] = $userId;
            $delArticles = $this->pdo->prepare('DELETE FROM articles WHERE folder_id IN (' . $placeholders . ') AND user_id = ?');
            $delArticles->execute($paramsArticles);
        } else {
            $paramsFiles = $allDeleteIds;
            $paramsFiles[] = $userId;
            $paramsFiles[] = $type;
            $selFiles = $this->pdo->prepare('SELECT storage_path, thumb_path, media_type FROM media_files WHERE folder_id IN (' . $placeholders . ') AND user_id = ? AND media_type = ?');
            $selFiles->execute($paramsFiles);
            foreach (($selFiles->fetchAll() ?: []) as $row) {
                $this->deleteStoredMediaPaths((string) ($row['storage_path'] ?? ''), (string) ($row['thumb_path'] ?? ''), (string) ($row['media_type'] ?? ''));
            }
            $delFiles = $this->pdo->prepare('DELETE FROM media_files WHERE folder_id IN (' . $placeholders . ') AND user_id = ? AND media_type = ?');
            $delFiles->execute($paramsFiles);
        }
        $paramsFolders = $allDeleteIds;
        $paramsFolders[] = $userId;
        $paramsFolders[] = $type;
        $delFolders = $this->pdo->prepare('DELETE FROM media_folders WHERE id IN (' . $placeholders . ') AND user_id = ? AND media_type = ?');
        $delFolders->execute($paramsFolders);
    }

    public function listFileIdsInFoldersRecursive(int $userId, string $type, array $folderIds): array
    {
        $this->ensureTables();
        $folderIds = $this->normalizeFolderIds($folderIds);
        if (!$folderIds) {
            return [];
        }

        $allFolders = $this->listFolders($userId, $type, 'all');
        $childrenMap = [];
        $validSet = [];
        foreach ($allFolders as $folder) {
            $fid = (int) ($folder['id'] ?? 0);
            if ($fid <= 0) {
                continue;
            }
            $validSet[$fid] = true;
            $pid = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
            $key = $pid === null ? 'root' : (string) $pid;
            $childrenMap[$key][] = $fid;
        }

        $folderIds = array_values(array_filter($folderIds, static fn(int $id): bool => isset($validSet[$id])));
        if (!$folderIds) {
            return [];
        }
        $allTargetFolderIds = $this->expandFolderIds($folderIds, $childrenMap);
        if (!$allTargetFolderIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($allTargetFolderIds), '?'));
        $params = $allTargetFolderIds;
        $params[] = $userId;
        $params[] = $type;
        $stmt = $this->pdo->prepare('SELECT id FROM media_files WHERE folder_id IN (' . $placeholders . ') AND user_id = ? AND media_type = ?');
        $stmt->execute($params);

        $result = [];
        foreach (($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $result[$v] = true;
            }
        }
        return array_map('intval', array_keys($result));
    }

    public function listFiles(int $userId, string $type, ?int $folderId, string $search, string $sort, string $trashMode = 'active'): array
    {
        $this->ensureTables();
        if (!in_array($trashMode, ['active', 'deleted'], true)) {
            $trashMode = 'active';
        }
        $where = ' WHERE user_id = :uid AND media_type = :type ';
        $params = ['uid' => $userId, 'type' => $type];
        $where .= $trashMode === 'deleted' ? ' AND deleted_at IS NOT NULL ' : ' AND deleted_at IS NULL ';
        if ($search !== '') {
            $where .= ' AND file_name LIKE :search ';
            $params['search'] = '%' . $search . '%';
            if ($trashMode !== 'deleted' && $folderId) {
                $allFolders = $this->listFolders($userId, $type);
                $childrenMap = [];
                foreach ($allFolders as $folder) {
                    $pid = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
                    $key = $pid === null ? 'root' : (string) $pid;
                    $childrenMap[$key][] = (int)$folder['id'];
                }
                $expandedIds = $this->expandFolderIds([$folderId], $childrenMap);
                $expandedIds[] = $folderId; // Include current folder
                
                $placeholders = implode(',', array_map(fn($i) => ':f' . $i, array_keys($expandedIds)));
                foreach ($expandedIds as $i => $id) {
                    $params['f' . $i] = $id;
                }
                $where .= ' AND folder_id IN (' . $placeholders . ') ';
            }
        } else {
            if ($trashMode !== 'deleted') {
                if ($folderId) {
                    $where .= ' AND folder_id = :folder_id ';
                    $params['folder_id'] = $folderId;
                } else {
                    $where .= ' AND folder_id IS NULL ';
                }
            }
        }

        $orderBy = $trashMode === 'deleted'
            ? 'deleted_at DESC'
            : match ($sort) {
                'updated_asc' => 'updated_at ASC',
                'created_desc' => 'created_at DESC',
                'created_asc' => 'created_at ASC',
                'name_asc' => 'file_name ASC',
                'name_desc' => 'file_name DESC',
                default => 'updated_at DESC',
            };
        if ($type === 'panorama') {
            $sql = 'SELECT mf.id, mf.folder_id, mf.file_name, mf.storage_path, mf.thumb_path, mf.mime_type, mf.file_size, mf.created_at, mf.updated_at,
                           COALESCE(pp.share_access_mode, \'allow\') AS share_access_mode,
                           COALESCE(pp.community_visible, 1) AS community_visible,
                           pp.editor_state
                    FROM media_files mf
                    LEFT JOIN panorama_projects pp ON pp.file_id = mf.id AND pp.user_id = mf.user_id
                    ' . str_replace(' WHERE ', ' WHERE mf.', $where) . '
                    ORDER BY mf.' . $orderBy;
        } else {
            $sql = 'SELECT id, folder_id, file_name, storage_path, thumb_path, mime_type, file_size, created_at, updated_at FROM media_files ' . $where . ' ORDER BY ' . $orderBy;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function moveFilesToRecycleBin(int $userId, string $type, array $ids): int
    {
        $this->ensureTables();
        $normalized = [];
        foreach ($ids as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $normalized[$v] = true;
            }
        }
        $targetIds = array_map('intval', array_keys($normalized));
        if (!$targetIds) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($targetIds), '?'));
        $params = $targetIds;
        $params[] = $userId;
        $params[] = $type;
        $stmt = $this->pdo->prepare('UPDATE media_files SET deleted_at = NOW() WHERE id IN (' . $placeholders . ') AND user_id = ? AND media_type = ? AND deleted_at IS NULL');
        $stmt->execute($params);
        return (int) $stmt->rowCount();
    }

    public function moveFoldersToRecycleBin(int $userId, string $type, array $ids): int
    {
        $this->ensureTables();
        $ids = $this->normalizeFolderIds($ids);
        if (!$ids) {
            return 0;
        }
        $allFolders = $this->listFolders($userId, $type, 'all');
        $childrenMap = [];
        $validSet = [];
        foreach ($allFolders as $folder) {
            $fid = (int) ($folder['id'] ?? 0);
            if ($fid <= 0) continue;
            $validSet[$fid] = true;
            $pid = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
            $key = $pid === null ? 'root' : (string) $pid;
            if (!isset($childrenMap[$key])) {
                $childrenMap[$key] = [];
            }
            $childrenMap[$key][] = $fid;
        }
        $ids = array_values(array_filter($ids, static fn(int $id): bool => isset($validSet[$id])));
        if (!$ids) {
            return 0;
        }
        $allIds = $this->expandFolderIds($ids, $childrenMap);
        if (!$allIds) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($allIds), '?'));
        $params = $allIds;
        $params[] = $userId;
        $params[] = $type;
        $upFolders = $this->pdo->prepare('UPDATE media_folders SET deleted_at = NOW() WHERE id IN (' . $placeholders . ') AND user_id = ? AND media_type = ? AND deleted_at IS NULL');
        $upFolders->execute($params);
        $upFiles = $this->pdo->prepare('UPDATE media_files SET deleted_at = NOW() WHERE folder_id IN (' . $placeholders . ') AND user_id = ? AND media_type = ? AND deleted_at IS NULL');
        $upFiles->execute($params);
        return (int) $upFolders->rowCount();
    }

    public function emptyRecycleBin(int $userId, string $type): int
    {
        $this->ensureTables();
        $folderStmt = $this->pdo->prepare('SELECT id FROM media_folders WHERE user_id = ? AND media_type = ? AND deleted_at IS NOT NULL');
        $folderStmt->execute([$userId, $type]);
        $folderIds = array_values(array_filter(array_map('intval', $folderStmt->fetchAll(PDO::FETCH_COLUMN) ?: [])));
        if ($folderIds) {
            $this->deleteFolders($userId, $type, $folderIds);
        }
        $fileStmt = $this->pdo->prepare('SELECT id FROM media_files WHERE user_id = ? AND media_type = ? AND deleted_at IS NOT NULL');
        $fileStmt->execute([$userId, $type]);
        $ids = array_values(array_filter(array_map('intval', $fileStmt->fetchAll(PDO::FETCH_COLUMN) ?: [])));
        if ($ids) {
            $this->deleteFiles($userId, $ids);
        }
        return count($folderIds) + count($ids);
    }

    public function restoreFilesFromRecycleBin(int $userId, string $type, array $ids): int
    {
        $this->ensureTables();
        $normalized = [];
        foreach ($ids as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $normalized[$v] = true;
            }
        }
        $targetIds = array_map('intval', array_keys($normalized));
        if (!$targetIds) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($targetIds), '?'));
        $selParams = $targetIds;
        $selParams[] = $userId;
        $selParams[] = $type;
        $folderSel = $this->pdo->prepare('SELECT id, folder_id FROM media_files WHERE id IN (' . $placeholders . ') AND user_id = ? AND media_type = ? AND deleted_at IS NOT NULL');
        $folderSel->execute($selParams);
        $visited = [];
        $up = $this->pdo->prepare('UPDATE media_files SET deleted_at = NULL, folder_id = ? WHERE id = ? AND user_id = ? AND media_type = ? AND deleted_at IS NOT NULL');
        $restored = 0;
        foreach (($folderSel->fetchAll() ?: []) as $row) {
            $fileId = (int) ($row['id'] ?? 0);
            if ($fileId <= 0) continue;
            $folderId = $row['folder_id'] !== null ? (int) $row['folder_id'] : null;
            $targetFolderId = null;
            if ($folderId !== null) {
                $targetFolderId = $this->ensureFolderPathRestored($userId, $type, $folderId, $visited);
            }
            $up->execute([$targetFolderId, $fileId, $userId, $type]);
            $restored += (int) $up->rowCount();
        }
        return $restored;
    }

    public function restoreFoldersFromRecycleBin(int $userId, string $type, array $ids): int
    {
        $this->ensureTables();
        $ids = $this->normalizeFolderIds($ids);
        if (!$ids) {
            return 0;
        }
        $count = 0;
        $visited = [];
        foreach ($ids as $id) {
            $restoredId = $this->restoreFolderTreeInternal($userId, $type, $id, $visited);
            if ($restoredId !== null) {
                $count++;
            }
        }
        return $count;
    }

    private function ensureFolderPathRestored(int $userId, string $type, int $folderId, array &$visited): ?int
    {
        if ($folderId <= 0) {
            return null;
        }
        if (isset($visited[$folderId])) {
            return null;
        }
        $visited[$folderId] = true;
        $sel = $this->pdo->prepare('SELECT id, parent_id, folder_name, deleted_at FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
        $sel->execute([$folderId, $userId, $type]);
        $row = $sel->fetch();
        if (!$row) {
            return null;
        }
        $parentId = $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
        $folderName = (string) ($row['folder_name'] ?? '');

        $activeParentId = null;
        if ($parentId !== null) {
            $parentSel = $this->pdo->prepare('SELECT deleted_at FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
            $parentSel->execute([$parentId, $userId, $type]);
            $parentDeletedAt = $parentSel->fetchColumn();
            if ($parentDeletedAt === false) {
                $activeParentId = null;
            } elseif ($parentDeletedAt === null) {
                $activeParentId = $parentId;
            } else {
                $activeParentId = $this->ensureFolderPathRestored($userId, $type, $parentId, $visited);
            }
        }

        $existingStmt = $this->pdo->prepare('SELECT id FROM media_folders WHERE user_id = ? AND media_type = ? AND (parent_id <=> ?) AND folder_name = ? AND deleted_at IS NULL LIMIT 1');
        $existingStmt->execute([$userId, $type, $activeParentId, $folderName]);
        $existingId = (int) ($existingStmt->fetchColumn() ?: 0);

        if ($existingId > 0 && $existingId !== $folderId) {
            return $existingId;
        }

        if ($row['deleted_at'] !== null) {
            $up = $this->pdo->prepare('UPDATE media_folders SET parent_id = ?, deleted_at = NULL WHERE id = ? AND user_id = ? AND media_type = ? AND deleted_at IS NOT NULL');
            $up->execute([$activeParentId, $folderId, $userId, $type]);
        }
        return $folderId;
    }

    private function restoreFolderTreeInternal(int $userId, string $type, int $folderId, array &$visited): ?int
    {
        if ($folderId <= 0) {
            return null;
        }
        if (isset($visited[$folderId])) {
            return null;
        }
        $visited[$folderId] = true;
        $sel = $this->pdo->prepare('SELECT id, parent_id, folder_name, deleted_at FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
        $sel->execute([$folderId, $userId, $type]);
        $row = $sel->fetch();
        if (!$row) {
            return null;
        }
        $parentId = $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
        $folderName = (string) ($row['folder_name'] ?? '');

        $activeParentId = null;
        if ($parentId !== null) {
            $parentSel = $this->pdo->prepare('SELECT deleted_at FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
            $parentSel->execute([$parentId, $userId, $type]);
            $parentDeletedAt = $parentSel->fetchColumn();
            if ($parentDeletedAt === false) {
                $activeParentId = null;
            } elseif ($parentDeletedAt === null) {
                $activeParentId = $parentId;
            } else {
                $activeParentId = $this->restoreFolderTreeInternal($userId, $type, $parentId, $visited);
            }
        }

        $existingStmt = $this->pdo->prepare('SELECT id FROM media_folders WHERE user_id = ? AND media_type = ? AND (parent_id <=> ?) AND folder_name = ? AND deleted_at IS NULL LIMIT 1');
        $existingStmt->execute([$userId, $type, $activeParentId, $folderName]);
        $existingId = (int) ($existingStmt->fetchColumn() ?: 0);
        if ($existingId > 0 && $existingId !== $folderId) {
            $this->mergeFolderTreeInto($userId, $type, $folderId, $existingId, $visited);
            return $existingId;
        }

        $up = $this->pdo->prepare('UPDATE media_folders SET parent_id = ?, deleted_at = NULL WHERE id = ? AND user_id = ? AND media_type = ?');
        $up->execute([$activeParentId, $folderId, $userId, $type]);

        $this->pdo->prepare('UPDATE media_files SET deleted_at = NULL WHERE user_id = ? AND media_type = ? AND folder_id = ? AND deleted_at IS NOT NULL')
            ->execute([$userId, $type, $folderId]);

        $childStmt = $this->pdo->prepare('SELECT id FROM media_folders WHERE user_id = ? AND media_type = ? AND parent_id = ?');
        $childStmt->execute([$userId, $type, $folderId]);
        foreach (($childStmt->fetchAll(PDO::FETCH_COLUMN) ?: []) as $cid) {
            $this->restoreFolderTreeInternal($userId, $type, (int) $cid, $visited);
        }
        return $folderId;
    }

    private function mergeFolderTreeInto(int $userId, string $type, int $fromFolderId, int $toFolderId, array &$visited): void
    {
        $this->pdo->prepare('UPDATE media_files SET folder_id = ?, deleted_at = NULL WHERE user_id = ? AND media_type = ? AND folder_id = ?')
            ->execute([$toFolderId, $userId, $type, $fromFolderId]);

        $childStmt = $this->pdo->prepare('SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = ? AND parent_id = ?');
        $childStmt->execute([$userId, $type, $fromFolderId]);
        foreach (($childStmt->fetchAll() ?: []) as $child) {
            $childId = (int) ($child['id'] ?? 0);
            $childName = (string) ($child['folder_name'] ?? '');
            if ($childId <= 0) continue;
            $existingStmt = $this->pdo->prepare('SELECT id FROM media_folders WHERE user_id = ? AND media_type = ? AND parent_id = ? AND folder_name = ? AND deleted_at IS NULL LIMIT 1');
            $existingStmt->execute([$userId, $type, $toFolderId, $childName]);
            $existingId = (int) ($existingStmt->fetchColumn() ?: 0);
            if ($existingId > 0 && $existingId !== $childId) {
                $this->mergeFolderTreeInto($userId, $type, $childId, $existingId, $visited);
                $this->pdo->prepare('DELETE FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ?')->execute([$childId, $userId, $type]);
                continue;
            }
            $this->pdo->prepare('UPDATE media_folders SET parent_id = ?, deleted_at = NULL WHERE id = ? AND user_id = ? AND media_type = ?')
                ->execute([$toFolderId, $childId, $userId, $type]);
            $this->restoreFolderTreeInternal($userId, $type, $childId, $visited);
        }

        $this->pdo->prepare('DELETE FROM media_folders WHERE id = ? AND user_id = ? AND media_type = ?')->execute([$fromFolderId, $userId, $type]);
    }

    public function setPanoramaProjectCommunityVisible(int $userId, int $projectId, bool $visible): array
    {
        $this->ensureTables();
        $projectId = (int) $projectId;
        if ($projectId <= 0) {
            throw new RuntimeException('项目ID无效');
        }
        $sel = $this->pdo->prepare('SELECT 1 FROM panorama_projects WHERE user_id = ? AND file_id = ? LIMIT 1');
        $sel->execute([$userId, $projectId]);
        if (!$sel->fetchColumn()) {
            throw new RuntimeException('项目不存在或未初始化');
        }
        $up = $this->pdo->prepare('UPDATE panorama_projects SET community_visible = ? WHERE user_id = ? AND file_id = ?');
        $up->execute([$visible ? 1 : 0, $userId, $projectId]);
        return [
            'project_id' => $projectId,
            'community_visible' => $visible ? 1 : 0,
        ];
    }

    public function savePanoramaProject(int $userId, array $payload): array
    {
        $this->ensureTables();
        $projectId = isset($payload['project_id']) ? (int) $payload['project_id'] : 0;
        $projectName = trim((string) ($payload['project_name'] ?? ''));
        $projectDesc = trim((string) ($payload['project_desc'] ?? ''));
        $categoryId = isset($payload['category_id']) && $payload['category_id'] !== '' ? (int) $payload['category_id'] : null;
        $activeSceneId = trim((string) ($payload['active_scene_id'] ?? ''));
        $editorState = (string) ($payload['editor_state'] ?? '');
        $coverThumb = trim((string) ($payload['cover_thumb'] ?? ''));
        $communityVisibleRaw = strtolower(trim((string) ($payload['community_visible'] ?? '1')));
        $communityVisible = !in_array($communityVisibleRaw, ['0', 'false', 'off', 'no'], true);

        if ($projectName === '') {
            throw new RuntimeException('项目名称不能为空');
        }
        if (mb_strlen($projectName) > 255) {
            throw new RuntimeException('项目名称过长');
        }
        if ($editorState === '') {
            throw new RuntimeException('项目数据不能为空');
        }
        $decodedState = json_decode($editorState, true);
        if (!is_array($decodedState)) {
            throw new RuntimeException('项目数据格式无效');
        }
        if ($coverThumb !== '' && mb_strlen($coverThumb) > 255) {
            $coverThumb = mb_substr($coverThumb, 0, 255);
        }
        if ($activeSceneId !== '' && !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $activeSceneId)) {
            $activeSceneId = '';
        }
        $resolvedCategory = $this->resolvePanoramaCategory($categoryId);
        $categoryId = $resolvedCategory['id'];
        $categoryName = $resolvedCategory['name'];

        $created = false;
        $savedProjectId = 0;
        $this->pdo->beginTransaction();
        try {
            if ($projectId > 0) {
                $sel = $this->pdo->prepare('SELECT id FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
                $sel->execute([$projectId, $userId, 'panorama']);
                if (!$sel->fetch()) {
                    throw new RuntimeException('项目不存在或无权限');
                }
                $oldStateRaw = '';
                $oldStmt = $this->pdo->prepare('SELECT editor_state FROM panorama_projects WHERE file_id = ? AND user_id = ? LIMIT 1');
                $oldStmt->execute([$projectId, $userId]);
                $oldStateRaw = (string) ($oldStmt->fetchColumn() ?: '');
                if ($oldStateRaw !== '') {
                    $this->deletePanoramaProjectSceneCoverFilesDiff($userId, $projectId, $oldStateRaw, $editorState);
                }
                $up = $this->pdo->prepare('UPDATE media_files SET file_name = ?, mime_type = ?, file_size = 0, thumb_path = ? WHERE id = ? AND user_id = ? AND media_type = ?');
                $up->execute([$projectName, 'application/json', $coverThumb !== '' ? $coverThumb : null, $projectId, $userId, 'panorama']);
                $savedProjectId = $projectId;
            } else {
                $ins = $this->pdo->prepare('INSERT INTO media_files (user_id, media_type, folder_id, file_name, storage_path, mime_type, file_size, thumb_path) VALUES (?, ?, NULL, ?, ?, ?, 0, ?)');
                $ins->execute([$userId, 'panorama', $projectName, '', 'application/json', $coverThumb !== '' ? $coverThumb : null]);
                $savedProjectId = (int) $this->pdo->lastInsertId();
                $created = true;
            }

            $publicToken = $this->createUniquePanoramaPublicToken();
            $upsert = $this->pdo->prepare(
                'INSERT INTO panorama_projects (user_id, file_id, category_id, category_name, project_desc, editor_state, active_scene_id, community_visible, public_token)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    user_id = VALUES(user_id),
                    category_id = VALUES(category_id),
                    category_name = VALUES(category_name),
                    project_desc = VALUES(project_desc),
                    editor_state = VALUES(editor_state),
                    active_scene_id = VALUES(active_scene_id),
                    community_visible = VALUES(community_visible),
                    public_token = COALESCE(public_token, VALUES(public_token)),
                    updated_at = CURRENT_TIMESTAMP'
            );
            $upsert->execute([
                $userId,
                $savedProjectId,
                $categoryId,
                $categoryName !== '' ? $categoryName : null,
                $projectDesc !== '' ? $projectDesc : null,
                $editorState,
                $activeSceneId !== '' ? $activeSceneId : null,
                $communityVisible ? 1 : 0,
                $publicToken
            ]);

            $this->pdo->commit();
            return [
                'project_id' => $savedProjectId,
                'created' => $created
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function savePanoramaProjectSceneCover(int $userId, int $projectId, string $sceneId, string $sceneFolderId, string $imageDataUrl): array
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            throw new RuntimeException('项目ID无效');
        }
        $sceneId = trim($sceneId);
        $sceneFolderId = trim($sceneFolderId);
        if ($sceneId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $sceneId)) {
            throw new RuntimeException('场景ID无效');
        }
        if ($sceneFolderId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $sceneFolderId)) {
            throw new RuntimeException('分组ID无效');
        }
        $sel = $this->pdo->prepare('SELECT id FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
        $sel->execute([$projectId, $userId, 'panorama']);
        if (!$sel->fetch()) {
            throw new RuntimeException('项目不存在或无权限');
        }
        $thumbSize = $this->getThumbPixelSizeSetting();
        $binary = $this->decodeDataUrlImage($imageDataUrl);
        $relativeDir = 'uploads/panorama-project-scene-covers/' . $userId . '/' . $projectId;
        $relativePath = $relativeDir . '/scene_' . $sceneId . '.jpg';
        $absoluteDir = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir)) {
            @mkdir($absoluteDir, 0777, true);
        }
        $absolutePath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $this->writeSquareJpegThumbnailFromImageBytes($binary, $absolutePath, $thumbSize, 86);
        return [
            'thumb_path' => $relativePath,
            'thumb_version' => (string) (int) (microtime(true) * 1000)
        ];
    }

    private function getThumbPixelSizeSetting(): int
    {
        $value = 300;
        try {
            $stmt = $this->pdo->query('SELECT setting_value FROM settings WHERE setting_key = \'image_thumb_size\' LIMIT 1');
            $raw = $stmt ? $stmt->fetchColumn() : null;
            if ($raw !== false && $raw !== null) {
                $candidate = (int) $raw;
                if ($candidate > 0) {
                    $value = $candidate;
                }
            }
        } catch (\Throwable $e) {
        }
        $value = max(64, min(2000, $value));
        return $value;
    }

    private function decodeDataUrlImage(string $dataUrl): string
    {
        $raw = trim($dataUrl);
        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/i', $raw, $m)) {
            throw new RuntimeException('截图格式无效');
        }
        $base64 = (string) ($m[2] ?? '');
        $binary = base64_decode($base64, true);
        if (!is_string($binary) || $binary === '') {
            throw new RuntimeException('截图解码失败');
        }
        return $binary;
    }

    private function writeSquareJpegThumbnailFromImageBytes(string $binary, string $targetPath, int $thumbSize, int $quality): void
    {
        if (!function_exists('imagecreatefromstring')) {
            throw new RuntimeException('服务器未启用GD库');
        }
        $src = @imagecreatefromstring($binary);
        if (!$src) {
            throw new RuntimeException('截图解析失败');
        }
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $side = min($srcW, $srcH);
        if ($side <= 0) {
            imagedestroy($src);
            throw new RuntimeException('截图尺寸无效');
        }
        $sx = (int) floor(($srcW - $side) / 2);
        $sy = (int) floor(($srcH - $side) / 2);
        $dst = imagecreatetruecolor($thumbSize, $thumbSize);
        if (!$dst) {
            imagedestroy($src);
            throw new RuntimeException('缩略图生成失败');
        }
        $bg = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $bg);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $thumbSize, $thumbSize, $side, $side);
        @imageinterlace($dst, true);
        $ok = @imagejpeg($dst, $targetPath, max(60, min(95, $quality)));
        imagedestroy($src);
        imagedestroy($dst);
        if (!$ok) {
            throw new RuntimeException('写入缩略图失败');
        }
    }

    private function deletePanoramaProjectSceneCoverFilesDiff(int $userId, int $projectId, string $oldStateRaw, string $newStateRaw): void
    {
        $oldState = json_decode($oldStateRaw, true);
        $newState = json_decode($newStateRaw, true);
        if (!is_array($oldState) || !is_array($newState)) {
            return;
        }
        $oldScenes = isset($oldState['scenes']) && is_array($oldState['scenes']) ? $oldState['scenes'] : [];
        $newScenes = isset($newState['scenes']) && is_array($newState['scenes']) ? $newState['scenes'] : [];
        $normalizePath = static function (string $path): string {
            $raw = trim($path);
            if ($raw === '') {
                return '';
            }
            $parsed = parse_url($raw, PHP_URL_PATH);
            $rawPath = is_string($parsed) && $parsed !== '' ? $parsed : $raw;
            $rawPath = preg_replace('/\?.*$/', '', $rawPath);
            return ltrim((string) $rawPath, '/');
        };
        $oldMap = [];
        foreach ($oldScenes as $scene) {
            if (!is_array($scene)) {
                continue;
            }
            $id = trim((string) ($scene['id'] ?? ''));
            $folderId = trim((string) ($scene['folderId'] ?? ''));
            if ($id === '' || $folderId === '') {
                continue;
            }
            $key = $id . '|' . $folderId;
            $oldMap[$key] = trim((string) ($scene['thumb'] ?? ''));
        }
        $newThumbSet = [];
        $newMap = [];
        foreach ($newScenes as $scene) {
            if (!is_array($scene)) {
                continue;
            }
            $id = trim((string) ($scene['id'] ?? ''));
            $folderId = trim((string) ($scene['folderId'] ?? ''));
            if ($id === '' || $folderId === '') {
                continue;
            }
            $key = $id . '|' . $folderId;
            $thumb = trim((string) ($scene['thumb'] ?? ''));
            $newMap[$key] = $thumb;
            $normalizedThumb = $normalizePath($thumb);
            if ($normalizedThumb !== '') {
                $newThumbSet[$normalizedThumb] = true;
            }
        }
        $pathsToDelete = [];
        foreach ($oldMap as $key => $oldThumb) {
            if ($oldThumb === '') {
                continue;
            }
            $newThumb = array_key_exists($key, $newMap) ? (string) $newMap[$key] : null;
            if ($newThumb === null) {
                $pathsToDelete[] = $oldThumb;
                continue;
            }
            if ($newThumb !== $oldThumb) {
                $pathsToDelete[] = $oldThumb;
            }
        }
        if (!$pathsToDelete) {
            return;
        }
        $prefix = 'uploads/panorama-project-scene-covers/' . $userId . '/' . $projectId . '/';
        foreach ($pathsToDelete as $path) {
            $rel = trim((string) $path);
            if ($rel === '') {
                continue;
            }
            $rel = $normalizePath($rel);
            if ($rel === '' || isset($newThumbSet[$rel])) {
                continue;
            }
            if (strpos($rel, $prefix) !== 0) {
                continue;
            }
            $abs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
    }

    public function getPanoramaProject(int $userId, int $projectId): ?array
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT mf.id, mf.file_name, mf.thumb_path, pp.category_id, pp.category_name, pp.project_desc, pp.editor_state, pp.active_scene_id,
                    COALESCE(pp.share_access_mode, \'allow\') AS share_access_mode, pp.share_password_hash, pp.share_password_plain, pp.public_token
             FROM media_files mf
             LEFT JOIN panorama_projects pp ON pp.file_id = mf.id AND pp.user_id = mf.user_id
             WHERE mf.id = ? AND mf.user_id = ? AND mf.media_type = ?
             LIMIT 1'
        );
        $stmt->execute([$projectId, $userId, 'panorama']);
        $row = $stmt->fetch();
        if ($row) {
            $resolvedProjectId = (int) ($row['id'] ?? 0);
            if ($resolvedProjectId > 0) {
                $this->migrateLegacyPanoramaSharePassword($resolvedProjectId, $row);
            }
        }
        return $row ?: null;
    }

    public function getPanoramaProjectForView(int $projectId): ?array
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT mf.id, mf.user_id, mf.file_name, mf.thumb_path, pp.category_id, pp.category_name, pp.project_desc, pp.editor_state, pp.active_scene_id,
                    COALESCE(pp.share_access_mode, \'allow\') AS share_access_mode, pp.share_password_hash, pp.share_password_plain, pp.public_token
             FROM media_files mf
             LEFT JOIN panorama_projects pp ON pp.file_id = mf.id AND pp.user_id = mf.user_id
             WHERE mf.id = ? AND mf.media_type = ?
             LIMIT 1'
        );
        $stmt->execute([$projectId, 'panorama']);
        $row = $stmt->fetch();
        if ($row) {
            $resolvedProjectId = (int) ($row['id'] ?? 0);
            if ($resolvedProjectId > 0) {
                $this->migrateLegacyPanoramaSharePassword($resolvedProjectId, $row);
            }
        }
        return $row ?: null;
    }

    public function getPanoramaProjectForPublicToken(string $publicToken): ?array
    {
        $this->ensureTables();
        $token = trim($publicToken);
        if ($token === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT mf.id, mf.user_id, mf.file_name, mf.thumb_path, pp.category_id, pp.category_name, pp.project_desc, pp.editor_state, pp.active_scene_id,
                    COALESCE(pp.share_access_mode, \'allow\') AS share_access_mode, pp.share_password_hash, pp.share_password_plain, pp.public_token
             FROM media_files mf
             INNER JOIN panorama_projects pp ON pp.file_id = mf.id AND pp.user_id = mf.user_id
             WHERE pp.public_token = ? AND mf.media_type = ?
             LIMIT 1'
        );
        $stmt->execute([$token, 'panorama']);
        $row = $stmt->fetch();
        if ($row) {
            $projectId = (int) ($row['id'] ?? 0);
            if ($projectId > 0) {
                $this->migrateLegacyPanoramaSharePassword($projectId, $row);
            }
        }
        return $row ?: null;
    }

    public function getPanoramaProjectShareSettings(int $userId, int $projectId): ?array
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT mf.id,
                    COALESCE(pp.share_access_mode, \'allow\') AS share_access_mode,
                    pp.share_password_hash,
                    pp.share_password_plain,
                    pp.public_token
             FROM media_files mf
             LEFT JOIN panorama_projects pp ON pp.file_id = mf.id AND pp.user_id = mf.user_id
             WHERE mf.id = ? AND mf.user_id = ? AND mf.media_type = ?
             LIMIT 1'
        );
        $stmt->execute([$projectId, $userId, 'panorama']);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $resolvedProjectId = (int) ($row['id'] ?? 0);
        if ($resolvedProjectId > 0) {
            $this->migrateLegacyPanoramaSharePassword($resolvedProjectId, $row);
        }
        return [
            'project_id' => $resolvedProjectId,
            'share_access_mode' => (string) ($row['share_access_mode'] ?? 'allow'),
            'has_password' => !empty($row['share_password_hash']),
            'public_token' => (string) ($row['public_token'] ?? ''),
        ];
    }

    public function updatePanoramaProjectShareSettings(int $userId, int $projectId, string $accessMode, string $password): array
    {
        $this->ensureTables();
        if ($projectId <= 0) {
            throw new RuntimeException('项目不存在');
        }
        $mode = strtolower(trim($accessMode));
        if (!in_array($mode, ['allow', 'deny', 'password'], true)) {
            throw new RuntimeException('访问权限类型无效');
        }
        $pwd = trim($password);
        if ($mode === 'password' && $pwd === '') {
            throw new RuntimeException('密码访问必须设置密码');
        }
        if ($pwd !== '' && mb_strlen($pwd) > 64) {
            throw new RuntimeException('密码长度不能超过 64 个字符');
        }
        $passwordHash = $mode === 'password' ? password_hash($pwd, PASSWORD_DEFAULT) : null;

        $sel = $this->pdo->prepare('SELECT id FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
        $sel->execute([$projectId, $userId, 'panorama']);
        if (!$sel->fetch()) {
            throw new RuntimeException('项目不存在或无权限');
        }

        $publicToken = $this->createUniquePanoramaPublicToken();
        $upsert = $this->pdo->prepare(
            'INSERT INTO panorama_projects (
                user_id, file_id, category_id, category_name, project_desc, editor_state, active_scene_id, share_access_mode, share_password_hash, share_password_plain, public_token
             ) VALUES (?, ?, NULL, NULL, NULL, ?, NULL, ?, ?, NULL, ?)
             ON DUPLICATE KEY UPDATE
                share_access_mode = VALUES(share_access_mode),
                share_password_hash = VALUES(share_password_hash),
                share_password_plain = NULL,
                public_token = COALESCE(public_token, VALUES(public_token)),
                updated_at = CURRENT_TIMESTAMP'
        );
        $upsert->execute([
            $userId,
            $projectId,
            '{}',
            $mode,
            $passwordHash,
            $publicToken
        ]);

        return [
            'project_id' => $projectId,
            'share_access_mode' => $mode,
            'has_password' => $mode === 'password',
        ];
    }

    public function uploadFiles(int $userId, string $type, ?int $folderId, array $files, array $settings = []): void
    {
        $this->ensureTables();
        if (!isset($files['name']) || !is_array($files['name'])) {
            throw new RuntimeException('未检测到上传文件');
        }
        
        // 获取设置
        $imageForceCompress = ($settings['image_force_compress'] ?? '1') === '1';
        $imageMaxSizePixel = (int) ($settings['image_max_size_pixel'] ?? 1920);
        $imageThumbSize = (int) ($settings['image_thumb_size'] ?? 300);
        $imageQuality = (int) ($settings['image_quality'] ?? 85);
        $videoMaxSize = (int) ($settings['video_max_size'] ?? 500) * 1024 * 1024; // MB to bytes
        $audioMaxSize = (int) ($settings['audio_max_size'] ?? 50) * 1024 * 1024; // MB to bytes
        $videoAllowedFormats = array_values(array_filter(array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', (string) ($settings['video_allowed_formats'] ?? 'mp4,webm,ogg')))));
        $audioAllowedFormats = array_values(array_filter(array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', (string) ($settings['audio_allowed_formats'] ?? 'mp3,wav,ogg')))));
        $videoAllowedMimeMap = [
            'mp4' => ['video/mp4', 'application/mp4'],
            'webm' => ['video/webm'],
            'ogg' => ['video/ogg', 'application/ogg'],
            'mov' => ['video/quicktime'],
            'mkv' => ['video/x-matroska'],
            'avi' => ['video/x-msvideo'],
            'wmv' => ['video/x-ms-wmv'],
            'm4v' => ['video/x-m4v', 'video/mp4'],
            'flv' => ['video/x-flv'],
        ];
        $audioAllowedMimeMap = [
            'mp3' => ['audio/mpeg', 'audio/mp3'],
            'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave'],
            'ogg' => ['audio/ogg', 'application/ogg'],
            'webm' => ['audio/webm'],
            'm4a' => ['audio/mp4', 'audio/x-m4a'],
            'flac' => ['audio/flac', 'audio/x-flac', 'application/flac', 'application/x-flac'],
            'aac' => ['audio/aac', 'audio/x-aac'],
            'wma' => ['audio/x-ms-wma'],
        ];
        $imageAllowedMimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        
        $incomingNames = [];
        foreach ($files['name'] as $originName) {
            $n = trim((string) $originName);
            if ($n === '') {
                continue;
            }
            if (isset($incomingNames[$n])) {
                throw new RuntimeException('同一层级已存在同名文件：' . $n);
            }
            $incomingNames[$n] = true;
            if ($this->existsFileNameAtLevel($userId, $type, $folderId, $n)) {
                throw new RuntimeException('同一层级已存在同名文件：' . $n);
            }
        }
        $userDir = 'u_' . $userId . DIRECTORY_SEPARATOR . date('Ym');
        $targetDir = $this->publicRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $userDir;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('上传目录创建失败');
        }
        $count = count($files['name']);
        $successCount = 0;
        $failureReasons = [];
        $appendFailure = static function (array &$reasons, string $origin, string $reason): void {
            $origin = trim($origin);
            $label = $origin !== '' ? ('《' . $origin . '》') : '文件';
            $reasons[] = $label . $reason;
        };
        for ($i = 0; $i < $count; $i++) {
            $origin = (string) ($files['name'][$i] ?? '');
            if ((int) ($files['error'][$i] ?? 1) !== 0) {
                $appendFailure($failureReasons, $origin, '上传失败（文件传输异常）');
                continue;
            }
            $tmpName = (string) ($files['tmp_name'][$i] ?? '');
            if ($tmpName === '' || $origin === '') {
                $appendFailure($failureReasons, $origin, '上传失败（缺少临时文件）');
                continue;
            }
            
            $fileSize = (int) ($files['size'][$i] ?? 0);
            $mime = (string) ($files['type'][$i] ?? 'application/octet-stream');
            $ext = strtolower(pathinfo($origin, PATHINFO_EXTENSION));
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $detectedMime = (string) finfo_file($finfo, $tmpName);
                    finfo_close($finfo);
                    if ($detectedMime !== '') {
                        $mime = $detectedMime;
                    }
                }
            }
            
            // 检查文件大小限制
            if ($type === 'video' && $fileSize > $videoMaxSize) {
                $appendFailure($failureReasons, $origin, '超过视频大小限制');
                continue;
            }
            if ($type === 'audio' && $fileSize > $audioMaxSize) {
                $appendFailure($failureReasons, $origin, '超过音频大小限制');
                continue;
            }
            
            // 检查格式限制
            if ($type === 'video' && !in_array($ext, $videoAllowedFormats, true)) {
                $appendFailure($failureReasons, $origin, '视频格式不被允许');
                continue;
            }
            if ($type === 'audio' && !in_array($ext, $audioAllowedFormats, true)) {
                $appendFailure($failureReasons, $origin, '音频格式不被允许');
                continue;
            }
            if ($type === 'image' && !isset($imageAllowedMimeMap[$mime])) {
                $appendFailure($failureReasons, $origin, '图片格式不被允许');
                continue;
            }
            if ($type === 'video') {
                $allowedVideoMimes = $videoAllowedMimeMap[$ext] ?? [];
                $dynamicVideoMimes = array_values(array_unique(array_filter([
                    'video/' . $ext,
                    'video/x-' . $ext,
                    'application/' . $ext,
                    'application/x-' . $ext,
                ])));
                $allowedVideoMimes = array_values(array_unique(array_merge($allowedVideoMimes, $dynamicVideoMimes, ['application/octet-stream'])));
                if (!in_array($mime, $allowedVideoMimes, true) && strpos($mime, 'video/') !== 0) {
                    $appendFailure($failureReasons, $origin, '视频 MIME 类型不匹配');
                    continue;
                }
            }
            if ($type === 'audio') {
                $allowedAudioMimes = $audioAllowedMimeMap[$ext] ?? [];
                $dynamicAudioMimes = array_values(array_unique(array_filter([
                    'audio/' . $ext,
                    'audio/x-' . $ext,
                    'application/' . $ext,
                    'application/x-' . $ext,
                ])));
                $allowedAudioMimes = array_values(array_unique(array_merge($allowedAudioMimes, $dynamicAudioMimes, ['application/octet-stream'])));
                if (!in_array($mime, $allowedAudioMimes, true) && strpos($mime, 'audio/') !== 0) {
                    $appendFailure($failureReasons, $origin, '音频 MIME 类型不匹配');
                    continue;
                }
            }
            
            $safeName = $this->safeFileName($origin);
            $base = pathinfo($safeName, PATHINFO_FILENAME);
            $unique = $base . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
            
            // 处理图片压缩和缩略图
            $thumbPath = null;
            if ($type === 'image' && $imageForceCompress && function_exists('getimagesize')) {
                $sizeInfo = @getimagesize($tmpName);
                if (!is_array($sizeInfo) || !isset($sizeInfo[0], $sizeInfo[1])) {
                    $appendFailure($failureReasons, $origin, '无法读取图片信息');
                    continue;
                }
                [$width, $height] = $sizeInfo;
                try {
                    $this->assertImageProcessable($width, $height);
                } catch (RuntimeException $e) {
                    $appendFailure($failureReasons, $origin, $e->getMessage());
                    continue;
                }
                $imageExt = $imageAllowedMimeMap[$mime] ?? 'jpg';
                
                // 如果需要压缩
                if ($width > $imageMaxSizePixel || $height > $imageMaxSizePixel) {
                    $finalName = $unique . '.' . $imageExt;
                    $relative = 'uploads/' . $type . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $userDir) . '/' . $finalName;
                    $targetPath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    
                    try {
                        // 压缩图片
                        $this->compressImage($tmpName, $targetPath, $imageMaxSizePixel, $imageQuality);
                        
                        // 生成缩略图
                        $thumbName = $unique . '_thumb.' . $imageExt;
                        $thumbRelative = 'uploads/' . $type . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $userDir) . '/' . $thumbName;
                        $thumbPath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);
                        $this->createThumbnail($tmpName, $thumbPath, $imageThumbSize, $imageQuality);
                        $thumbPath = $thumbRelative;
                        
                        $mime = array_search($imageExt, $imageAllowedMimeMap, true) ?: 'image/jpeg';
                    } catch (Throwable $e) {
                        if (is_file($targetPath)) {
                            @unlink($targetPath);
                        }
                        if (isset($thumbPath) && is_string($thumbPath)) {
                            $thumbAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbPath);
                            if (is_file($thumbAbs)) {
                                @unlink($thumbAbs);
                            }
                        }
                        $appendFailure($failureReasons, $origin, '图片处理失败');
                        continue;
                    }
                } else {
                    $finalName = $unique . '.' . $imageExt;
                    $relative = 'uploads/' . $type . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $userDir) . '/' . $finalName;
                    $targetPath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    if (!@move_uploaded_file($tmpName, $targetPath)) {
                        $appendFailure($failureReasons, $origin, '保存图片失败');
                        continue;
                    }
                    try {
                        // 生成缩略图
                        $thumbName = $unique . '_thumb.' . $imageExt;
                        $thumbRelative = 'uploads/' . $type . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $userDir) . '/' . $thumbName;
                        $thumbPath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);
                        $this->createThumbnail($targetPath, $thumbPath, $imageThumbSize, $imageQuality);
                        $thumbPath = $thumbRelative;
                    } catch (Throwable $e) {
                        if (is_file($targetPath)) {
                            @unlink($targetPath);
                        }
                        if (isset($thumbPath) && is_string($thumbPath)) {
                            $thumbAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbPath);
                            if (is_file($thumbAbs)) {
                                @unlink($thumbAbs);
                            }
                        }
                        $appendFailure($failureReasons, $origin, '生成缩略图失败');
                        continue;
                    }
                }
            } else {
                if ($type === 'image') {
                    $ext = $imageAllowedMimeMap[$mime] ?? '';
                } else {
                    $ext = pathinfo($safeName, PATHINFO_EXTENSION);
                }
                $finalName = $ext !== '' ? ($unique . '.' . $ext) : $unique;
                $relative = 'uploads/' . $type . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $userDir) . '/' . $finalName;
                $targetPath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (!@move_uploaded_file($tmpName, $targetPath)) {
                    $appendFailure($failureReasons, $origin, '保存文件失败');
                    continue;
                }
            }
            
            try {
                $stmt = $this->pdo->prepare('INSERT INTO media_files (user_id, media_type, folder_id, file_name, storage_path, mime_type, file_size, thumb_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$userId, $type, $folderId, $origin, $relative, $mime, $fileSize, $thumbPath]);
                $successCount++;
            } catch (Throwable $e) {
                if (isset($targetPath) && is_file($targetPath)) {
                    @unlink($targetPath);
                }
                if (is_string($thumbPath) && $thumbPath !== '') {
                    $thumbAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbPath);
                    if (is_file($thumbAbs)) {
                        @unlink($thumbAbs);
                    }
                }
                $appendFailure($failureReasons, $origin, '写入数据库失败');
            }
        }

        if ($successCount === 0) {
            if (empty($failureReasons)) {
                throw new RuntimeException('上传失败，请检查文件后重试');
            }
            $failureReasons = array_values(array_unique($failureReasons));
            throw new RuntimeException('上传失败：' . implode('；', array_slice($failureReasons, 0, 3)));
        }
    }
    
    private function parseIniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }
        if ($value === '-1') {
            return -1;
        }
        $unit = strtolower(substr($value, -1));
        $number = (float) $value;
        switch ($unit) {
            case 'g':
                return (int) round($number * 1024 * 1024 * 1024);
            case 'm':
                return (int) round($number * 1024 * 1024);
            case 'k':
                return (int) round($number * 1024);
            default:
                return (int) round((float) $value);
        }
    }

    private function assertImageProcessable(int $width, int $height): void
    {
        if ($width <= 0 || $height <= 0) {
            throw new RuntimeException('无法读取图片信息');
        }
        $memoryLimit = $this->parseIniBytes((string) ini_get('memory_limit'));
        if ($memoryLimit <= 0 || !function_exists('memory_get_usage')) {
            return;
        }
        $availableMemory = $memoryLimit - (int) memory_get_usage(true);
        $estimatedBytes = (int) (($width * $height * 8) + 16 * 1024 * 1024);
        if ($estimatedBytes > $availableMemory) {
            throw new RuntimeException('图片分辨率过大，服务器内存不足，请先压缩后再上传');
        }
    }

    private function compressImage(string $source, string $target, int $maxSize, int $quality): void
    {
        list($width, $height) = getimagesize($source);
        if (!$width || !$height) return;
        
        $ratio = min($maxSize / $width, $maxSize / $height);
        $newWidth = (int) ($width * $ratio);
        $newHeight = (int) ($height * $ratio);
        
        $sourceImage = null;
        $mime = mime_content_type($source);
        switch ($mime) {
            case 'image/jpeg':
                $sourceImage = @imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $sourceImage = @imagecreatefrompng($source);
                break;
            case 'image/gif':
                $sourceImage = @imagecreatefromgif($source);
                break;
            case 'image/webp':
                $sourceImage = @imagecreatefromwebp($source);
                break;
        }
        
        if (!$sourceImage) {
            copy($source, $target);
            return;
        }
        
        $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // 保持透明度支持
        if ($mime === 'image/png' || $mime === 'image/webp' || $mime === 'image/gif') {
            imagealphablending($resizedImage, false);
            imagesavealpha($resizedImage, true);
            $transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
            imagefill($resizedImage, 0, 0, $transparent);
        }
        
        imagecopyresampled($resizedImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        if (file_exists($target)) {
            @unlink($target);
        }
        
        if ($mime === 'image/png') {
            imagepng($resizedImage, $target, (int) round(9 * (100 - $quality) / 100));
        } elseif ($mime === 'image/webp') {
            imagewebp($resizedImage, $target, $quality);
        } elseif ($mime === 'image/gif') {
            imagegif($resizedImage, $target);
        } else {
            imagejpeg($resizedImage, $target, $quality);
        }
        
        imagedestroy($sourceImage);
        imagedestroy($resizedImage);
    }
    
    private function createThumbnail(string $source, string $target, int $thumbSize, int $quality): void
    {
        list($width, $height) = getimagesize($source);
        if (!$width || !$height) return;
        
        $ratio = min($thumbSize / $width, $thumbSize / $height);
        $newWidth = (int) ($width * $ratio);
        $newHeight = (int) ($height * $ratio);
        
        $sourceImage = null;
        $mime = mime_content_type($source);
        switch ($mime) {
            case 'image/jpeg':
                $sourceImage = @imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $sourceImage = @imagecreatefrompng($source);
                break;
            case 'image/gif':
                $sourceImage = @imagecreatefromgif($source);
                break;
            case 'image/webp':
                $sourceImage = @imagecreatefromwebp($source);
                break;
        }
        
        if (!$sourceImage) {
            // 如果GD库无法处理或不支持的格式，尝试直接复制或不做处理
            return;
        }
        
        $thumbImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // 保持透明度支持
        if ($mime === 'image/png' || $mime === 'image/webp' || $mime === 'image/gif') {
            imagealphablending($thumbImage, false);
            imagesavealpha($thumbImage, true);
            $transparent = imagecolorallocatealpha($thumbImage, 255, 255, 255, 127);
            imagefill($thumbImage, 0, 0, $transparent);
        }
        
        imagecopyresampled($thumbImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // 删除旧缩略图以防覆盖失败
        if (file_exists($target)) {
            @unlink($target);
        }
        
        if ($mime === 'image/png') {
            imagepng($thumbImage, $target, (int) round(9 * (100 - $quality) / 100));
        } elseif ($mime === 'image/webp') {
            imagewebp($thumbImage, $target, $quality);
        } elseif ($mime === 'image/gif') {
            imagegif($thumbImage, $target);
        } else {
            imagejpeg($thumbImage, $target, $quality);
        }
        
        imagedestroy($sourceImage);
        imagedestroy($thumbImage);
    }

    public function renameFile(int $userId, int $id, string $newName): void
    {
        $this->ensureTables();
        $newName = trim($newName);
        if ($newName === '') {
            throw new RuntimeException('文件名不能为空');
        }
        $sel = $this->pdo->prepare('SELECT media_type, folder_id FROM media_files WHERE id = ? AND user_id = ? LIMIT 1');
        $sel->execute([$id, $userId]);
        $row = $sel->fetch();
        if (!$row) {
            throw new RuntimeException('文件不存在');
        }
        $mediaType = (string) ($row['media_type'] ?? '');
        $folderId = $row['folder_id'] !== null ? (int) $row['folder_id'] : null;
        if ($this->existsFileNameAtLevel($userId, $mediaType, $folderId, $newName, $id)) {
            throw new RuntimeException('同一层级已存在同名文件');
        }
        $stmt = $this->pdo->prepare('UPDATE media_files SET file_name = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$newName, $id, $userId]);
    }

    public function replaceFile(int $userId, int $id, array $file, array $settings = []): void
    {
        $this->ensureTables();
        $stmt = $this->pdo->prepare('SELECT file_name, storage_path, thumb_path, mime_type, media_type FROM media_files WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('文件不存在');
        }
        if ((int) ($file['error'] ?? 1) !== 0) {
            throw new RuntimeException('上传失败');
        }
        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '') {
            throw new RuntimeException('上传失败');
        }
        $expectedExt = strtolower((string) pathinfo((string) ($row['file_name'] ?? ''), PATHINFO_EXTENSION));
        $uploadedExt = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($expectedExt === '') {
            throw new RuntimeException('原文件格式异常，不能执行替换');
        }
        if ($uploadedExt === '' || $expectedExt !== $uploadedExt) {
            throw new RuntimeException('只能替换为 .' . $expectedExt . ' 格式文件');
        }
        $path = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $row['storage_path']);
        
        $type = $row['media_type'];
        $imageForceCompress = ($settings['image_force_compress'] ?? '1') === '1';
        $imageMaxSizePixel = (int) ($settings['image_max_size_pixel'] ?? 1920);
        $imageThumbSize = (int) ($settings['image_thumb_size'] ?? 300);
        $imageQuality = (int) ($settings['image_quality'] ?? 85);
        
        $mime = (string) ($file['type'] ?? (string) $row['mime_type']);
        $size = (int) ($file['size'] ?? 0);
        $thumbRelative = (string) ($row['thumb_path'] ?? '');
        
        if ($type === 'image' && function_exists('getimagesize')) {
            $sizeInfo = @getimagesize($tmpName);
            if (!is_array($sizeInfo) || !isset($sizeInfo[0], $sizeInfo[1])) {
                throw new RuntimeException('无法读取图片信息');
            }
            [$width, $height] = $sizeInfo;
            $this->assertImageProcessable($width, $height);
            if ($imageForceCompress && ($width > $imageMaxSizePixel || $height > $imageMaxSizePixel)) {
                // Compress main image
                $this->compressImage($tmpName, $path, $imageMaxSizePixel, $imageQuality);
                // mime should remain the same if transparent
            } else {
                if (!@move_uploaded_file($tmpName, $path)) {
                    throw new RuntimeException('替换失败');
                }
            }
            
            // 确保我们在替换后重新计算了原图的MIME类型，因为上传的文件可能是不同格式
            $actualMime = @mime_content_type($path) ?: $mime;
            $mime = $actualMime;
            
            // Re-create thumbnail
            if ($thumbRelative !== '') {
                // Determine new thumb path based on new mime type
                $oldPathInfo = pathinfo($thumbRelative);
                $newExt = in_array($mime, ['image/png', 'image/webp', 'image/gif']) ? explode('/', $mime)[1] : 'jpg';
                
                // Ensure we don't duplicate '_thumb'
                $filename = $oldPathInfo['filename'];
                if (str_ends_with($filename, '_thumb')) {
                    $newThumbRelative = ($oldPathInfo['dirname'] === '.' ? '' : $oldPathInfo['dirname'] . '/') . $filename . '.' . $newExt;
                } else {
                    $newThumbRelative = ($oldPathInfo['dirname'] === '.' ? '' : $oldPathInfo['dirname'] . '/') . $filename . '_thumb.' . $newExt;
                }
                
                // Always delete the old one BEFORE replacing relative variable
                $oldThumbPathFull = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);
                if (is_file($oldThumbPathFull)) {
                    @unlink($oldThumbPathFull);
                }
                
                $thumbRelative = $newThumbRelative;
                $thumbPathFull = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);
                
                $this->createThumbnail($path, $thumbPathFull, $imageThumbSize, $imageQuality);
            } else {
                $pathInfo = pathinfo((string) $row['storage_path']);
                $newExt = in_array($mime, ['image/png', 'image/webp', 'image/gif']) ? explode('/', $mime)[1] : 'jpg';
                $thumbRelative = ($pathInfo['dirname'] === '.' ? '' : $pathInfo['dirname'] . '/') . $pathInfo['filename'] . '_thumb.' . $newExt;
                $thumbPathFull = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);
                
                // Ensure old thumb is deleted before generating new one
                if (is_file($thumbPathFull)) {
                    @unlink($thumbPathFull);
                }
                
                $this->createThumbnail($path, $thumbPathFull, $imageThumbSize, $imageQuality);
            }
            
        } else {
            if (!@move_uploaded_file($tmpName, $path)) {
                throw new RuntimeException('替换失败');
            }
        }
        
        $finalSize = is_file($path) ? (int) (@filesize($path) ?: 0) : 0;
        if ($finalSize <= 0) {
            $finalSize = max(0, $size);
        }
        $up = $this->pdo->prepare('UPDATE media_files SET mime_type = ?, file_size = ?, thumb_path = ?, updated_at = NOW() WHERE id = ? AND user_id = ?');
        $up->execute([$mime, $finalSize, $thumbRelative === '' ? null : $thumbRelative, $id, $userId]);
    }

    public function deleteFiles(int $userId, array $ids): void
    {
        $this->ensureTables();
        if (!$ids) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $params[] = $userId;
        $sel = $this->pdo->prepare('SELECT storage_path, thumb_path, media_type FROM media_files WHERE id IN (' . $placeholders . ') AND user_id = ?');
        $sel->execute($params);
        foreach (($sel->fetchAll() ?: []) as $row) {
            $this->deleteStoredMediaPaths((string) ($row['storage_path'] ?? ''), (string) ($row['thumb_path'] ?? ''), (string) ($row['media_type'] ?? ''));
        }
        $del = $this->pdo->prepare('DELETE FROM media_files WHERE id IN (' . $placeholders . ') AND user_id = ?');
        $del->execute($params);
    }

    public function getPanoramaAssetUsageInProjects(int $userId, array $fileIds): array
    {
        $this->ensureTables();
        $normalized = [];
        foreach ($fileIds as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $normalized[$v] = true;
            }
        }
        $targetIds = array_map('intval', array_keys($normalized));
        if (!$targetIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($targetIds), '?'));
        $fileParams = $targetIds;
        $fileParams[] = $userId;
        $fileParams[] = 'pano-image';
        $fileStmt = $this->pdo->prepare(
            'SELECT id, file_name
             FROM media_files
             WHERE id IN (' . $placeholders . ') AND user_id = ? AND media_type = ?'
        );
        $fileStmt->execute($fileParams);
        $targetFileMap = [];
        foreach (($fileStmt->fetchAll() ?: []) as $row) {
            $fid = (int) ($row['id'] ?? 0);
            if ($fid <= 0) {
                continue;
            }
            $targetFileMap[$fid] = (string) ($row['file_name'] ?? ('素材#' . $fid));
        }
        if (!$targetFileMap) {
            return [];
        }

        $projectStmt = $this->pdo->prepare(
            'SELECT pp.file_id AS project_id, pp.editor_state, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb
             FROM panorama_projects pp
             INNER JOIN media_files mf ON mf.id = pp.file_id AND mf.user_id = pp.user_id AND mf.media_type = ?
             WHERE pp.user_id = ?'
        );
        $projectStmt->execute(['panorama', $userId]);
        $projects = $projectStmt->fetchAll() ?: [];

        $usage = [];
        foreach ($projects as $project) {
            $projectId = (int) ($project['project_id'] ?? 0);
            if ($projectId <= 0) {
                continue;
            }
            $projectName = trim((string) ($project['project_name'] ?? ''));
            if ($projectName === '') {
                $projectName = '未命名项目#' . $projectId;
            }
            $stateRaw = (string) ($project['editor_state'] ?? '');
            if ($stateRaw === '') {
                continue;
            }
            $decoded = json_decode($stateRaw, true);
            if (!is_array($decoded) || !isset($decoded['scenes']) || !is_array($decoded['scenes'])) {
                continue;
            }
            foreach ($decoded['scenes'] as $scene) {
                if (!is_array($scene)) {
                    continue;
                }
                $sceneRawId = trim((string) ($scene['id'] ?? ''));
                if ($sceneRawId === '' || !preg_match('/^\d+$/', $sceneRawId)) {
                    continue;
                }
                $sceneId = (int) $sceneRawId;
                if (!isset($targetFileMap[$sceneId])) {
                    continue;
                }
                if (!isset($usage[$sceneId])) {
                    $usage[$sceneId] = [
                        'file_id' => $sceneId,
                        'file_name' => $targetFileMap[$sceneId],
                        'projects' => [],
                    ];
                }
                $usage[$sceneId]['projects'][$projectId] = [
                    'project_id' => $projectId,
                    'project_name' => $projectName,
                    'project_cover_thumb' => (string) ($project['project_cover_thumb'] ?? ''),
                ];
            }
        }

        if (!$usage) {
            return [];
        }

        $result = [];
        foreach ($usage as $item) {
            $item['projects'] = array_values($item['projects']);
            usort($item['projects'], static function (array $a, array $b): int {
                return strcmp((string) ($a['project_name'] ?? ''), (string) ($b['project_name'] ?? ''));
            });
            $result[] = $item;
        }
        usort($result, static function (array $a, array $b): int {
            return strcmp((string) ($a['file_name'] ?? ''), (string) ($b['file_name'] ?? ''));
        });
        return $result;
    }

    public function getMediaAssetUsageReferences(int $userId, string $mediaType, array $fileIds): array
    {
        $this->ensureTables();
        if (!in_array($mediaType, ['image', 'video', 'audio'], true)) {
            return [];
        }

        $normalized = [];
        foreach ($fileIds as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $normalized[$v] = true;
            }
        }
        $targetIds = array_map('intval', array_keys($normalized));
        if (!$targetIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($targetIds), '?'));
        $fileParams = $targetIds;
        $fileParams[] = $userId;
        $fileParams[] = $mediaType;
        $fileStmt = $this->pdo->prepare(
            'SELECT id, file_name, storage_path, thumb_path
             FROM media_files
             WHERE id IN (' . $placeholders . ') AND user_id = ? AND media_type = ?'
        );
        $fileStmt->execute($fileParams);
        $targetFileMap = [];
        foreach (($fileStmt->fetchAll() ?: []) as $row) {
            $fid = (int) ($row['id'] ?? 0);
            if ($fid <= 0) {
                continue;
            }
            $targetFileMap[$fid] = [
                'file_id' => $fid,
                'file_name' => (string) ($row['file_name'] ?? ('素材#' . $fid)),
                'storage_path' => trim((string) ($row['storage_path'] ?? '')),
                'thumb_path' => trim((string) ($row['thumb_path'] ?? '')),
                'projects' => [],
                'articles' => [],
            ];
        }
        if (!$targetFileMap) {
            return [];
        }

        $projectStmt = $this->pdo->prepare(
            'SELECT pp.file_id AS project_id, pp.editor_state, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb
             FROM panorama_projects pp
             INNER JOIN media_files mf ON mf.id = pp.file_id AND mf.user_id = pp.user_id AND mf.media_type = ?
             WHERE pp.user_id = ?'
        );
        $projectStmt->execute(['panorama', $userId]);
        $projects = $projectStmt->fetchAll() ?: [];
        foreach ($projects as $project) {
            $projectId = (int) ($project['project_id'] ?? 0);
            if ($projectId <= 0) {
                continue;
            }
            $projectName = trim((string) ($project['project_name'] ?? ''));
            if ($projectName === '') {
                $projectName = '未命名项目#' . $projectId;
            }
            $stateRaw = (string) ($project['editor_state'] ?? '');
            if ($stateRaw === '') {
                continue;
            }
            foreach ($targetFileMap as $fid => $target) {
                $storagePath = (string) ($target['storage_path'] ?? '');
                $thumbPath = (string) ($target['thumb_path'] ?? '');
                $matched = ($storagePath !== '' && strpos($stateRaw, $storagePath) !== false)
                    || ($thumbPath !== '' && strpos($stateRaw, $thumbPath) !== false);
                if (!$matched) {
                    continue;
                }
                $targetFileMap[$fid]['projects'][$projectId] = [
                    'project_id' => $projectId,
                    'project_name' => $projectName,
                    'project_cover_thumb' => (string) ($project['project_cover_thumb'] ?? ''),
                ];
            }
        }

        $articleStmt = $this->pdo->prepare(
            'SELECT id, article_title, article_content
             FROM articles
             WHERE user_id = ?'
        );
        $articleStmt->execute([$userId]);
        $articles = $articleStmt->fetchAll() ?: [];
        foreach ($articles as $article) {
            $articleId = (int) ($article['id'] ?? 0);
            if ($articleId <= 0) {
                continue;
            }
            $articleTitle = trim((string) ($article['article_title'] ?? ''));
            if ($articleTitle === '') {
                $articleTitle = '未命名文章#' . $articleId;
            }
            $content = (string) ($article['article_content'] ?? '');
            if ($content === '') {
                continue;
            }
            foreach ($targetFileMap as $fid => $target) {
                $storagePath = (string) ($target['storage_path'] ?? '');
                $thumbPath = (string) ($target['thumb_path'] ?? '');
                $matched = ($storagePath !== '' && strpos($content, $storagePath) !== false)
                    || ($thumbPath !== '' && strpos($content, $thumbPath) !== false);
                if (!$matched) {
                    continue;
                }
                $targetFileMap[$fid]['articles'][$articleId] = [
                    'article_id' => $articleId,
                    'article_title' => $articleTitle,
                ];
            }
        }

        $result = [];
        foreach ($targetFileMap as $item) {
            $item['projects'] = array_values($item['projects']);
            $item['articles'] = array_values($item['articles']);
            usort($item['projects'], static function (array $a, array $b): int {
                return strcmp((string) ($a['project_name'] ?? ''), (string) ($b['project_name'] ?? ''));
            });
            usort($item['articles'], static function (array $a, array $b): int {
                return strcmp((string) ($a['article_title'] ?? ''), (string) ($b['article_title'] ?? ''));
            });
            if (!$item['projects'] && !$item['articles']) {
                continue;
            }
            unset($item['storage_path'], $item['thumb_path']);
            $result[] = $item;
        }
        usort($result, static function (array $a, array $b): int {
            return strcmp((string) ($a['file_name'] ?? ''), (string) ($b['file_name'] ?? ''));
        });
        return $result;
    }

    public function getArticleUsageInProjects(int $userId, array $articleIds, array $folderIds = []): array
    {
        $this->ensureTables();

        $normalizedArticleIds = [];
        foreach ($articleIds as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $normalizedArticleIds[$v] = true;
            }
        }

        $normalizedFolderIds = [];
        foreach ($folderIds as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $normalizedFolderIds[$v] = true;
            }
        }

        $expandedFolderIds = [];
        if ($normalizedFolderIds) {
            $allFolders = $this->listFolders($userId, 'article');
            $childrenMap = [];
            foreach ($allFolders as $folder) {
                $pid = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (string) $folder['parent_id'] : 'root';
                $childrenMap[$pid][] = (int) ($folder['id'] ?? 0);
            }
            $expandedFolderIds = $this->expandFolderIds(array_map('intval', array_keys($normalizedFolderIds)), $childrenMap);
        }

        if (!$normalizedArticleIds && !$expandedFolderIds) {
            return [];
        }

        $conditions = [];
        $params = [$userId];
        if ($normalizedArticleIds) {
            $articlePlaceholders = implode(',', array_fill(0, count($normalizedArticleIds), '?'));
            $conditions[] = 'id IN (' . $articlePlaceholders . ')';
            $params = array_merge($params, array_map('intval', array_keys($normalizedArticleIds)));
        }
        if ($expandedFolderIds) {
            $folderPlaceholders = implode(',', array_fill(0, count($expandedFolderIds), '?'));
            $conditions[] = 'folder_id IN (' . $folderPlaceholders . ')';
            $params = array_merge($params, $expandedFolderIds);
        }

        $articleStmt = $this->pdo->prepare(
            'SELECT id, article_title
             FROM articles
             WHERE user_id = ? AND (' . implode(' OR ', $conditions) . ')'
        );
        $articleStmt->execute($params);

        $targetArticleMap = [];
        foreach (($articleStmt->fetchAll() ?: []) as $row) {
            $articleId = (int) ($row['id'] ?? 0);
            if ($articleId <= 0) {
                continue;
            }
            $title = trim((string) ($row['article_title'] ?? ''));
            $targetArticleMap[$articleId] = [
                'article_id' => $articleId,
                'article_title' => $title !== '' ? $title : ('未命名文章#' . $articleId),
                'projects' => [],
            ];
        }
        if (!$targetArticleMap) {
            return [];
        }

        $projectStmt = $this->pdo->prepare(
            'SELECT pp.file_id AS project_id, pp.editor_state, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb
             FROM panorama_projects pp
             INNER JOIN media_files mf ON mf.id = pp.file_id AND mf.user_id = pp.user_id AND mf.media_type = ?
             WHERE pp.user_id = ?'
        );
        $projectStmt->execute(['panorama', $userId]);
        $projects = $projectStmt->fetchAll() ?: [];

        foreach ($projects as $project) {
            $projectId = (int) ($project['project_id'] ?? 0);
            if ($projectId <= 0) {
                continue;
            }
            $stateRaw = (string) ($project['editor_state'] ?? '');
            if ($stateRaw === '') {
                continue;
            }
            $decoded = json_decode($stateRaw, true);
            if (!is_array($decoded) || !isset($decoded['scenes']) || !is_array($decoded['scenes'])) {
                continue;
            }

            $projectName = trim((string) ($project['project_name'] ?? ''));
            if ($projectName === '') {
                $projectName = '未命名项目#' . $projectId;
            }

            foreach ($decoded['scenes'] as $scene) {
                if (!is_array($scene) || !isset($scene['hotspots']) || !is_array($scene['hotspots'])) {
                    continue;
                }
                foreach ($scene['hotspots'] as $hotspot) {
                    if (!is_array($hotspot)) {
                        continue;
                    }
                    $articleRawId = trim((string) ($hotspot['articleId'] ?? ''));
                    if ($articleRawId === '' || !preg_match('/^\d+$/', $articleRawId)) {
                        continue;
                    }
                    $articleId = (int) $articleRawId;
                    if (!isset($targetArticleMap[$articleId])) {
                        continue;
                    }
                    $targetArticleMap[$articleId]['projects'][$projectId] = [
                        'project_id' => $projectId,
                        'project_name' => $projectName,
                        'project_cover_thumb' => (string) ($project['project_cover_thumb'] ?? ''),
                    ];
                }
            }
        }

        $result = [];
        foreach ($targetArticleMap as $item) {
            $item['projects'] = array_values($item['projects']);
            usort($item['projects'], static function (array $a, array $b): int {
                return strcmp((string) ($a['project_name'] ?? ''), (string) ($b['project_name'] ?? ''));
            });
            if (!$item['projects']) {
                continue;
            }
            $result[] = $item;
        }
        usort($result, static function (array $a, array $b): int {
            return strcmp((string) ($a['article_title'] ?? ''), (string) ($b['article_title'] ?? ''));
        });

        return $result;
    }

    public function listArticles(int $userId, ?int $folderId, string $search, string $sort): array
    {
        $this->ensureTables();
        $where = ' WHERE user_id = :uid ';
        $params = ['uid' => $userId];
        if ($search !== '') {
            $where .= ' AND article_title LIKE :search ';
            $params['search'] = '%' . $search . '%';
            if ($folderId) {
                $allFolders = $this->listFolders($userId, 'article');
                $childrenMap = [];
                foreach ($allFolders as $folder) {
                    $pid = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
                    $key = $pid === null ? 'root' : (string) $pid;
                    $childrenMap[$key][] = (int)$folder['id'];
                }
                $expandedIds = $this->expandFolderIds([$folderId], $childrenMap);
                $expandedIds[] = $folderId; // Include current folder
                
                $placeholders = implode(',', array_map(fn($i) => ':f' . $i, array_keys($expandedIds)));
                foreach ($expandedIds as $i => $id) {
                    $params['f' . $i] = $id;
                }
                $where .= ' AND folder_id IN (' . $placeholders . ') ';
            }
        } else {
            if ($folderId) {
                $where .= ' AND folder_id = :folder_id ';
                $params['folder_id'] = $folderId;
            } else {
                $where .= ' AND folder_id IS NULL ';
            }
        }
        $orderBy = match ($sort) {
            'updated_asc' => 'updated_at ASC',
            'created_desc' => 'created_at DESC',
            'created_asc' => 'created_at ASC',
            'name_asc' => 'article_title ASC',
            'name_desc' => 'article_title DESC',
            default => 'updated_at DESC',
        };
        $sql = 'SELECT id, folder_id, article_title, created_at, updated_at FROM articles ' . $where . ' ORDER BY ' . $orderBy;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function createArticle(int $userId, ?int $folderId, string $title, string $content): void
    {
        $this->ensureTables();
        if (trim($title) === '') {
            throw new RuntimeException('文章标题不能为空');
        }
        $stmt = $this->pdo->prepare('INSERT INTO articles (user_id, folder_id, article_title, article_content) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $folderId, trim($title), $content]);
    }

    public function updateArticle(int $userId, int $id, ?int $folderId, string $title, string $content): void
    {
        $this->ensureTables();
        if (trim($title) === '') {
            throw new RuntimeException('文章标题不能为空');
        }
        $stmt = $this->pdo->prepare('UPDATE articles SET folder_id = ?, article_title = ?, article_content = ?, updated_at = NOW() WHERE id = ? AND user_id = ?');
        $stmt->execute([$folderId, trim($title), $content, $id, $userId]);
    }

    public function getArticleById(int $userId, int $id): ?array
    {
        $this->ensureTables();
        $stmt = $this->pdo->prepare('SELECT * FROM articles WHERE user_id = ? AND id = ?');
        $stmt->execute([$userId, $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function getPublicArticleById(int $id): ?array
    {
        $this->ensureTables();
        $stmt = $this->pdo->prepare('SELECT * FROM articles WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function deleteArticles(int $userId, array $ids): void
    {
        $this->ensureTables();
        if (!$ids) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $params[] = $userId;
        $stmt = $this->pdo->prepare('DELETE FROM articles WHERE id IN (' . $placeholders . ') AND user_id = ?');
        $stmt->execute($params);
    }

    public function listAssetsForPicker(int $userId, string $type): array
    {
        $stmt = $this->pdo->prepare('SELECT id, file_name, storage_path, thumb_path FROM media_files WHERE user_id = ? AND media_type = ? ORDER BY updated_at DESC LIMIT 200');
        $stmt->execute([$userId, $type]);
        return $stmt->fetchAll() ?: [];
    }

    public function getUserStorageUsage(int $userId): array
    {
        $this->ensureTables();
        $mediaUsage = ['pano-image' => 0, 'image' => 0, 'video' => 0, 'audio' => 0];
        $stmtMedia = $this->pdo->prepare('SELECT media_type, COALESCE(SUM(file_size), 0) AS total_size FROM media_files WHERE user_id = ? AND media_type IN ("pano-image","image","video","audio") GROUP BY media_type');
        $stmtMedia->execute([$userId]);
        foreach (($stmtMedia->fetchAll() ?: []) as $row) {
            $type = (string) ($row['media_type'] ?? '');
            if (isset($mediaUsage[$type])) {
                $mediaUsage[$type] = (int) ($row['total_size'] ?? 0);
            }
        }
        $stmtArticle = $this->pdo->prepare('SELECT COALESCE(SUM(OCTET_LENGTH(article_title) + OCTET_LENGTH(article_content)), 0) AS total_size FROM articles WHERE user_id = ?');
        $stmtArticle->execute([$userId]);
        $articleUsage = (int) ($stmtArticle->fetchColumn() ?: 0);
        $total = $mediaUsage['pano-image'] + $mediaUsage['image'] + $mediaUsage['video'] + $mediaUsage['audio'] + $articleUsage;
        return [
            'total' => $total,
            'pano-image' => $mediaUsage['pano-image'],
            'image' => $mediaUsage['image'],
            'video' => $mediaUsage['video'],
            'audio' => $mediaUsage['audio'],
            'article' => $articleUsage,
        ];
    }

    private function deleteStoredMediaPaths(string $storagePath, string $thumbPath, string $mediaType): void
    {
        if ($mediaType === 'pano-image') {
            $absolute = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storagePath);
            $baseDir = is_file($absolute) ? dirname($absolute) : $absolute;
            if (is_dir($baseDir)) {
                $this->deletePathRecursive($baseDir);
                return;
            }
        }
        if ($storagePath !== '') {
            $path = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storagePath);
            if (is_file($path)) {
                @unlink($path);
            }
        }
        if ($thumbPath !== '') {
            $thumbAbsolute = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbPath);
            if (is_file($thumbAbsolute)) {
                @unlink($thumbAbsolute);
            }
        }
    }

    private function deletePathRecursive(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }
        if (is_file($path) || is_link($path)) {
            @unlink($path);
            return;
        }
        $items = scandir($path);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $this->deletePathRecursive($path . DIRECTORY_SEPARATOR . $item);
        }
        @rmdir($path);
    }

    private function normalizeFolderIds(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $v = (int) $id;
            if ($v > 0) {
                $out[$v] = true;
            }
        }
        return array_map('intval', array_keys($out));
    }

    private function expandFolderIds(array $rootIds, array $childrenMap): array
    {
        $seen = [];
        $stack = $rootIds;
        while ($stack) {
            $id = (int) array_pop($stack);
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $key = (string) $id;
            if (!isset($childrenMap[$key])) {
                continue;
            }
            foreach ($childrenMap[$key] as $childId) {
                if (!isset($seen[$childId])) {
                    $stack[] = (int) $childId;
                }
            }
        }
        return array_map('intval', array_keys($seen));
    }

    private function existsFolderNameAtLevel(int $userId, string $type, ?int $parentId, string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM media_folders WHERE user_id = ? AND media_type = ? AND (parent_id <=> ?) AND folder_name = ? AND deleted_at IS NULL';
        $params = [$userId, $type, $parentId, $name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    private function existsFileNameAtLevel(int $userId, string $type, ?int $folderId, string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM media_files WHERE user_id = ? AND media_type = ? AND (folder_id <=> ?) AND file_name = ?';
        $params = [$userId, $type, $folderId, $name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }


    private function safeFileName(string $name): string
    {
        $name = preg_replace('/[^\w\.\-\x{4e00}-\x{9fa5}]+/u', '_', $name) ?: 'file';
        return trim($name, '_');
    }

    private function copyPathRecursive(string $source, string $target): void
    {
        if (is_file($source)) {
            $dir = dirname($target);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('创建复制目录失败');
            }
            if (!@copy($source, $target)) {
                throw new RuntimeException('复制文件失败');
            }
            return;
        }

        if (!is_dir($source)) {
            throw new RuntimeException('复制源文件不存在');
        }

        if (!is_dir($target) && !@mkdir($target, 0755, true) && !is_dir($target)) {
            throw new RuntimeException('创建复制目录失败');
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $subPath = $iterator->getSubPathName();
            $targetPath = $target . DIRECTORY_SEPARATOR . $subPath;
            if ($item->isDir()) {
                if (!is_dir($targetPath) && !@mkdir($targetPath, 0755, true) && !is_dir($targetPath)) {
                    throw new RuntimeException('创建复制目录失败');
                }
            } else {
                $dir = dirname($targetPath);
                if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                    throw new RuntimeException('创建复制目录失败');
                }
                if (!@copy($item->getPathname(), $targetPath)) {
                    throw new RuntimeException('复制文件失败');
                }
            }
        }
    }

    public function pasteMedia(int $userId, string $mediaType, ?int $targetFolderId, string $action, array $fileIds, array $folderIds, string $resolution, string $newName = ''): array
    {
        $this->ensureTables();
        $fileIds = array_values(array_filter(array_map('intval', $fileIds)));
        $folderIds = array_values(array_filter(array_map('intval', $folderIds)));

        if (!$fileIds && !$folderIds) {
            return ['success' => true, 'message' => '没有要粘贴的项目'];
        }

        $qF = 'SELECT id, file_name FROM media_files WHERE user_id = ? AND media_type = ? AND (folder_id <=> ?) AND deleted_at IS NULL';
        $stF = $this->pdo->prepare($qF);
        $stF->execute([$userId, $mediaType, $targetFolderId]);
        $targetFiles = [];
        foreach ($stF->fetchAll() as $row) {
            $targetFiles[(string)$row['file_name']] = (int)$row['id'];
        }

        $qD = 'SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = ? AND (parent_id <=> ?) AND deleted_at IS NULL';
        $stD = $this->pdo->prepare($qD);
        $stD->execute([$userId, $mediaType, $targetFolderId]);
        $targetFolders = [];
        foreach ($stD->fetchAll() as $row) {
            $targetFolders[(string)$row['folder_name']] = (int)$row['id'];
        }

        $sourceFiles = [];
        if ($fileIds) {
            $pl = implode(',', array_fill(0, count($fileIds), '?'));
            $params = array_merge($fileIds, [$userId, $mediaType]);
            $st = $this->pdo->prepare("SELECT * FROM media_files WHERE id IN ($pl) AND user_id = ? AND media_type = ? AND deleted_at IS NULL");
            $st->execute($params);
            foreach ($st->fetchAll() as $row) {
                $sourceFiles[] = $row;
            }
        }

        $sourceFolders = [];
        if ($folderIds) {
            $pl = implode(',', array_fill(0, count($folderIds), '?'));
            $params = array_merge($folderIds, [$userId, $mediaType]);
            $st = $this->pdo->prepare("SELECT * FROM media_folders WHERE id IN ($pl) AND user_id = ? AND media_type = ? AND deleted_at IS NULL");
            $st->execute($params);
            foreach ($st->fetchAll() as $row) {
                $sourceFolders[] = $row;
            }
        }

        if ($action === 'cut' && $targetFolderId !== null) {
            $allFolders = $this->listFolders($userId, $mediaType);
            $childrenMap = [];
            foreach ($allFolders as $f) {
                $pid = isset($f['parent_id']) && $f['parent_id'] !== null ? (string)$f['parent_id'] : 'root';
                $childrenMap[$pid][] = (int)$f['id'];
            }
            foreach ($sourceFolders as $sf) {
                if ((int)$sf['id'] === $targetFolderId) {
                    throw new RuntimeException('不能将文件夹移动到自身');
                }
                $descendants = $this->expandFolderIds([(int)$sf['id']], $childrenMap);
                if (in_array($targetFolderId, $descendants, true)) {
                    throw new RuntimeException('不能将文件夹移动到其子目录中');
                }
            }
        }

        $isSingle = (count($sourceFiles) + count($sourceFolders)) === 1;
        $conflicts = [];
        
        if ($isSingle && $resolution === 'rename' && $newName !== '') {
            if ($sourceFiles) {
                if (isset($targetFiles[$newName])) {
                    return [
                        'success' => false,
                        'need_resolution' => true,
                        'is_single' => true,
                        'single_type' => 'file',
                        'single_name' => $newName,
                        'conflicts' => [[
                            'type' => 'file',
                            'name' => $newName,
                            'id' => (int) $sourceFiles[0]['id'],
                            'conflict_id' => (int) $targetFiles[$newName],
                        ]],
                    ];
                }
                $sourceFiles[0]['_rename_to'] = $newName;
            } else {
                if (isset($targetFolders[$newName])) {
                    return [
                        'success' => false,
                        'need_resolution' => true,
                        'is_single' => true,
                        'single_type' => 'folder',
                        'single_name' => $newName,
                        'conflicts' => [[
                            'type' => 'folder',
                            'name' => $newName,
                            'id' => (int) $sourceFolders[0]['id'],
                            'conflict_id' => (int) $targetFolders[$newName],
                        ]],
                    ];
                }
                $sourceFolders[0]['_rename_to'] = $newName;
            }
        } else {
            foreach ($sourceFiles as &$sf) {
                $name = $sf['file_name'];
                if (isset($targetFiles[$name])) {
                    if ($action === 'cut' && $targetFiles[$name] === (int)$sf['id']) {
                        $sf['_skip_no_op'] = true;
                    } else {
                        $conflicts[] = ['type' => 'file', 'name' => $name, 'id' => (int)$sf['id'], 'conflict_id' => $targetFiles[$name]];
                        $sf['_has_conflict'] = true;
                    }
                }
            }
            unset($sf);

            foreach ($sourceFolders as &$sf) {
                $name = $sf['folder_name'];
                if (isset($targetFolders[$name])) {
                    if ($action === 'cut' && $targetFolders[$name] === (int)$sf['id']) {
                        $sf['_skip_no_op'] = true;
                    } else {
                        $conflicts[] = ['type' => 'folder', 'name' => $name, 'id' => (int)$sf['id'], 'conflict_id' => $targetFolders[$name]];
                        $sf['_has_conflict'] = true;
                    }
                }
            }
            unset($sf);
        }

        if ($conflicts && $resolution === 'none') {
            return [
                'success' => false,
                'need_resolution' => true,
                'is_single' => $isSingle,
                'single_type' => count($sourceFiles) ? 'file' : 'folder',
                'single_name' => count($sourceFiles) ? $sourceFiles[0]['file_name'] : $sourceFolders[0]['folder_name'],
                'conflicts' => $conflicts
            ];
        }

        if ($action === 'copy' && in_array($mediaType, ['pano-image', 'image', 'video', 'audio'], true)) {
            $storageLimitBytes = $this->getUserStorageLimitBytes($userId);
            if ($storageLimitBytes > 0) {
                $usage = $this->getUserStorageUsage($userId);
                $usedBytes = (int) ($usage['total'] ?? 0);
                $availableBytes = max(0, $storageLimitBytes - $usedBytes);
                $additionalBytes = $this->calculatePasteCopyAdditionalBytes($userId, $mediaType, $sourceFiles, $sourceFolders, $targetFiles, $resolution);
                if ($usedBytes >= $storageLimitBytes) {
                    throw new RuntimeException('当前已用空间已达到用户组上限，无法继续粘贴复制内容');
                }
                if ($additionalBytes > $availableBytes) {
                    throw new RuntimeException('当前可用空间不足，本次复制粘贴将超出用户组空间上限');
                }
            }
        }

        $skipped = [];
        
        foreach ($sourceFolders as $sf) {
            if (!empty($sf['_skip_no_op'])) continue;
            
            $name = $sf['_rename_to'] ?? $sf['folder_name'];
            $actualTargetId = $targetFolderId;

            if (!empty($sf['_has_conflict'])) {
                if ($resolution === 'skip') {
                    $skipped[] = $sf['folder_name'] . ' (跳过)';
                    continue;
                }
                if ($resolution === 'overwrite') {
                    // 对于文件夹的“覆盖”实际上是“合并”
                    $actualTargetId = $targetFolders[$sf['folder_name']];
                    
                    if ($action === 'cut') {
                        // 剪切模式下的合并：把源文件夹里面的内容都移到目标文件夹里，然后删掉源文件夹
                        $this->mergeFolderContentsCut($userId, $mediaType, (int)$sf['id'], $actualTargetId);
                        $this->deleteFolders($userId, $mediaType, [(int)$sf['id']]);
                    } else {
                        // 复制模式下的合并：把源文件夹里面的内容都复制到目标文件夹里
                        $this->mergeFolderContentsCopy($userId, $mediaType, (int)$sf['id'], $actualTargetId);
                    }
                    continue; // 已经处理完合并，跳过后面的新建文件夹步骤
                }
            }
            
            if ($action === 'cut') {
                $up = $this->pdo->prepare('UPDATE media_folders SET parent_id = ?, folder_name = ? WHERE id = ?');
                $up->execute([$targetFolderId, $name, $sf['id']]);
            } else {
                $this->copyFolderRecursive($userId, $mediaType, (int)$sf['id'], $targetFolderId, $name);
            }
        }

        foreach ($sourceFiles as $sf) {
            if (!empty($sf['_skip_no_op'])) continue;
            if (!empty($sf['_has_conflict'])) {
                if ($resolution === 'skip') {
                    $skipped[] = $sf['file_name'] . ' (跳过)';
                    continue;
                }
                if ($resolution === 'overwrite') {
                    $this->deleteFiles($userId, [$targetFiles[$sf['file_name']]]);
                }
            }

            $name = $sf['_rename_to'] ?? $sf['file_name'];
            if ($action === 'cut') {
                $up = $this->pdo->prepare('UPDATE media_files SET folder_id = ?, file_name = ? WHERE id = ?');
                $up->execute([$targetFolderId, $name, $sf['id']]);
            } else {
                $this->copySingleFile($userId, $mediaType, $sf, $targetFolderId, $name);
            }
        }

        $msg = '操作成功';
        if ($skipped) {
            $msg .= "。以下项目已跳过：\n" . implode('、', $skipped);
        }
        return ['success' => true, 'message' => $msg];
    }

    private function calculatePasteCopyAdditionalBytes(int $userId, string $mediaType, array $sourceFiles, array $sourceFolders, array $targetFiles, string $resolution): int
    {
        $additionalBytes = 0;

        foreach ($sourceFolders as $sf) {
            if (!empty($sf['_skip_no_op'])) {
                continue;
            }
            if (!empty($sf['_has_conflict']) && $resolution === 'skip') {
                continue;
            }
            $additionalBytes += $this->calculateFolderTreeFileSize($userId, $mediaType, (int) ($sf['id'] ?? 0));
        }

        foreach ($sourceFiles as $sf) {
            if (!empty($sf['_skip_no_op'])) {
                continue;
            }
            if (!empty($sf['_has_conflict']) && $resolution === 'skip') {
                continue;
            }
            $fileSize = max(0, (int) ($sf['file_size'] ?? 0));
            if (!empty($sf['_has_conflict']) && $resolution === 'overwrite') {
                $targetId = $targetFiles[(string) ($sf['file_name'] ?? '')] ?? 0;
                if ($targetId) {
                    $fileSize -= $this->getMediaFileSizeById($userId, (int) $targetId, $mediaType);
                }
            }
            $additionalBytes += max(0, $fileSize);
        }

        return max(0, $additionalBytes);
    }

    private function calculateFolderTreeFileSize(int $userId, string $mediaType, int $folderId): int
    {
        if ($folderId <= 0) {
            return 0;
        }
        $folderIds = [$folderId];
        $allFolders = $this->listFolders($userId, $mediaType);
        $childrenMap = [];
        foreach ($allFolders as $folder) {
            $parentId = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (string) $folder['parent_id'] : 'root';
            $childrenMap[$parentId][] = (int) ($folder['id'] ?? 0);
        }
        $expandedFolderIds = $this->expandFolderIds($folderIds, $childrenMap);
        if (!$expandedFolderIds) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($expandedFolderIds), '?'));
        $params = array_merge([$userId, $mediaType], $expandedFolderIds);
        $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(file_size), 0) FROM media_files WHERE user_id = ? AND media_type = ? AND folder_id IN ($placeholders) AND deleted_at IS NULL");
        $stmt->execute($params);
        return max(0, (int) ($stmt->fetchColumn() ?: 0));
    }

    private function getMediaFileSizeById(int $userId, int $fileId, string $mediaType): int
    {
        if ($fileId <= 0) {
            return 0;
        }
        $stmt = $this->pdo->prepare('SELECT COALESCE(file_size, 0) FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
        $stmt->execute([$fileId, $userId, $mediaType]);
        return max(0, (int) ($stmt->fetchColumn() ?: 0));
    }

    private function getUserStorageLimitBytes(int $userId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COALESCE(g.storage_limit_gb, 0) AS storage_limit_gb
            FROM users u
            LEFT JOIN user_groups g ON g.id = u.group_id
            WHERE u.id = ?
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $limitGb = (float) ($stmt->fetchColumn() ?: 0);
        if ($limitGb <= 0) {
            return 0;
        }
        return (int) round($limitGb * 1024 * 1024 * 1024);
    }

    private function copySingleFile(int $userId, string $mediaType, array $sf, ?int $targetFolderId, string $newName): void
    {
        if ($mediaType === 'panorama') {
            $sourceProjectId = (int) ($sf['id'] ?? 0);
            if ($sourceProjectId <= 0) {
                throw new RuntimeException('项目ID无效');
            }
            $targetFolderId = $targetFolderId !== null ? (int) $targetFolderId : null;
            $sourceThumb = trim((string) ($sf['thumb_path'] ?? ''));
            $selProject = $this->pdo->prepare('SELECT * FROM panorama_projects WHERE user_id = ? AND file_id = ? LIMIT 1');
            $selProject->execute([$userId, $sourceProjectId]);
            $projectRow = $selProject->fetch();
            if (!$projectRow) {
                throw new RuntimeException('项目不存在或未初始化');
            }

            $newProjectId = 0;
            $targetCoverDirAbs = '';
            $this->pdo->beginTransaction();
            try {
                $ins = $this->pdo->prepare('INSERT INTO media_files (user_id, media_type, folder_id, file_name, storage_path, mime_type, file_size, thumb_path) VALUES (?, ?, ?, ?, ?, ?, 0, ?)');
                $ins->execute([$userId, 'panorama', $targetFolderId, $newName, '', 'application/json', $sourceThumb !== '' ? $sourceThumb : null]);
                $newProjectId = (int) $this->pdo->lastInsertId();
                if ($newProjectId <= 0) {
                    throw new RuntimeException('复制失败：未生成新项目ID');
                }

                $editorState = (string) ($projectRow['editor_state'] ?? '');
                $activeSceneId = (string) ($projectRow['active_scene_id'] ?? '');
                $projectDesc = (string) ($projectRow['project_desc'] ?? '');
                $categoryId = $projectRow['category_id'] !== null ? (int) $projectRow['category_id'] : null;
                $categoryName = (string) ($projectRow['category_name'] ?? '');
                $shareAccessMode = (string) ($projectRow['share_access_mode'] ?? 'allow');
                $sharePasswordHash = (string) ($projectRow['share_password_hash'] ?? '');
                $communityVisible = (int) ($projectRow['community_visible'] ?? 1);

                $oldPrefix = 'uploads/panorama-project-scene-covers/' . $userId . '/' . $sourceProjectId . '/';
                $newPrefix = 'uploads/panorama-project-scene-covers/' . $userId . '/' . $newProjectId . '/';
                $sourceCoverDir = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, rtrim($oldPrefix, '/'));
                $targetCoverDirAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, rtrim($newPrefix, '/'));
                if (is_dir($sourceCoverDir)) {
                    $this->copyPathRecursive($sourceCoverDir, $targetCoverDirAbs);
                    if ($editorState !== '') {
                        $editorState = str_replace('/' . $oldPrefix, '/' . $newPrefix, $editorState);
                        $editorState = str_replace($oldPrefix, $newPrefix, $editorState);
                    }
                    if ($sourceThumb !== '') {
                        $newThumb = str_replace('/' . $oldPrefix, '/' . $newPrefix, $sourceThumb);
                        $newThumb = str_replace($oldPrefix, $newPrefix, $newThumb);
                        if ($newThumb !== $sourceThumb) {
                            $upThumb = $this->pdo->prepare('UPDATE media_files SET thumb_path = ? WHERE id = ? AND user_id = ? AND media_type = ?');
                            $upThumb->execute([$newThumb, $newProjectId, $userId, 'panorama']);
                        }
                    }
                }

                $publicToken = $this->createUniquePanoramaPublicToken();
                $upsert = $this->pdo->prepare(
                    'INSERT INTO panorama_projects (user_id, file_id, category_id, category_name, project_desc, editor_state, active_scene_id, share_access_mode, share_password_hash, share_password_plain, community_visible, view_count, public_token)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, 0, ?)'
                );
                $upsert->execute([
                    $userId,
                    $newProjectId,
                    $categoryId,
                    $categoryName !== '' ? $categoryName : null,
                    $projectDesc !== '' ? $projectDesc : null,
                    $editorState,
                    $activeSceneId !== '' ? $activeSceneId : null,
                    $shareAccessMode !== '' ? $shareAccessMode : 'allow',
                    $sharePasswordHash !== '' ? $sharePasswordHash : null,
                    $communityVisible ? 1 : 0,
                    $publicToken,
                ]);
                $this->pdo->commit();
                return;
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                if ($newProjectId > 0) {
                    $this->pdo->prepare('DELETE FROM panorama_projects WHERE user_id = ? AND file_id = ?')->execute([$userId, $newProjectId]);
                    $this->pdo->prepare('DELETE FROM media_files WHERE user_id = ? AND id = ? AND media_type = ?')->execute([$userId, $newProjectId, 'panorama']);
                }
                if ($targetCoverDirAbs !== '' && is_dir($targetCoverDirAbs)) {
                    $this->deletePathRecursive($targetCoverDirAbs);
                }
                throw $e;
            }
        }

        $oldRel = $sf['storage_path'];
        $oldAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldRel);

        if ($mediaType === 'pano-image') {
            $taskId = bin2hex(random_bytes(12));
            $relativeDir = 'uploads/pano-image/u_' . $userId . '/' . $taskId;
            $targetDir = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
            $sourceDir = is_file($oldAbs) ? dirname($oldAbs) : $oldAbs;

            $this->copyPathRecursive($sourceDir, $targetDir);

            $relative = $relativeDir . '/meta.json';
            $thumbPath = $relativeDir . '/cube_f/0/0/0.jpg';
            $stmt = $this->pdo->prepare('INSERT INTO media_files (user_id, media_type, folder_id, file_name, storage_path, mime_type, file_size, thumb_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $mediaType, $targetFolderId, $newName, $relative, $sf['mime_type'], $sf['file_size'], $thumbPath]);
            return;
        }

        $userDir = 'u_' . $userId . DIRECTORY_SEPARATOR . date('Ym');
        $ext = pathinfo($newName, PATHINFO_EXTENSION);
        $base = pathinfo($newName, PATHINFO_FILENAME);
        $unique = $base . '_copy_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
        $finalName = $ext !== '' ? ($unique . '.' . $ext) : $unique;
        $relative = 'uploads/' . $mediaType . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $userDir) . '/' . $finalName;
        $targetPath = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        $dir = dirname($targetPath);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('创建复制目录失败');
        }

        if (is_file($oldAbs) && !@copy($oldAbs, $targetPath)) {
            throw new RuntimeException('复制文件失败');
        }

        $thumbRelative = null;
        if ($mediaType === 'image') {
            $sourceThumbRelative = trim((string) ($sf['thumb_path'] ?? ''));
            $relativeInfo = pathinfo($relative);
            $mainBaseName = (string) ($relativeInfo['filename'] ?? '');
            $targetDirRelative = (string) ($relativeInfo['dirname'] ?? '');

            if ($sourceThumbRelative !== '') {
                $sourceThumbAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sourceThumbRelative);
                $sourceThumbExt = strtolower((string) pathinfo($sourceThumbRelative, PATHINFO_EXTENSION));
                $thumbFileName = $mainBaseName . '_thumb' . ($sourceThumbExt !== '' ? '.' . $sourceThumbExt : '');
                $thumbRelative = ($targetDirRelative === '.' || $targetDirRelative === '')
                    ? $thumbFileName
                    : ($targetDirRelative . '/' . $thumbFileName);
                $thumbTargetAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);

                if (is_file($sourceThumbAbs)) {
                    if (!@copy($sourceThumbAbs, $thumbTargetAbs)) {
                        if (is_file($targetPath)) {
                            @unlink($targetPath);
                        }
                        throw new RuntimeException('复制缩略图失败');
                    }
                } else {
                    $thumbRelative = null;
                }
            }

            if ($thumbRelative === null && is_file($targetPath) && function_exists('getimagesize')) {
                $actualMime = @mime_content_type($targetPath) ?: (string) ($sf['mime_type'] ?? '');
                $thumbExt = in_array($actualMime, ['image/png', 'image/webp', 'image/gif'], true)
                    ? explode('/', $actualMime)[1]
                    : 'jpg';
                $thumbFileName = $mainBaseName . '_thumb.' . $thumbExt;
                $thumbRelative = ($targetDirRelative === '.' || $targetDirRelative === '')
                    ? $thumbFileName
                    : ($targetDirRelative . '/' . $thumbFileName);
                $thumbTargetAbs = $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelative);
                $this->createThumbnail($targetPath, $thumbTargetAbs, 300, 85);
                if (!is_file($thumbTargetAbs)) {
                    $thumbRelative = null;
                }
            }
        }

        $stmt = $this->pdo->prepare('INSERT INTO media_files (user_id, media_type, folder_id, file_name, storage_path, mime_type, file_size, thumb_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $mediaType, $targetFolderId, $newName, $relative, $sf['mime_type'], $sf['file_size'], $thumbRelative]);
    }

    private function copyFolderRecursive(int $userId, string $mediaType, int $sourceFolderId, ?int $targetParentId, string $newName): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_folders (user_id, media_type, parent_id, folder_name) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $mediaType, $targetParentId, $newName]);
        $newFolderId = (int)$this->pdo->lastInsertId();

        $this->mergeFolderContentsCopy($userId, $mediaType, $sourceFolderId, $newFolderId);
    }

    private function mergeFolderContentsCopy(int $userId, string $mediaType, int $sourceFolderId, int $targetFolderId): void
    {
        $st = $this->pdo->prepare('SELECT * FROM media_files WHERE user_id = ? AND media_type = ? AND folder_id = ? AND deleted_at IS NULL');
        $st->execute([$userId, $mediaType, $sourceFolderId]);
        foreach ($st->fetchAll() as $f) {
            $this->copySingleFile($userId, $mediaType, $f, $targetFolderId, $f['file_name']);
        }

        $st2 = $this->pdo->prepare('SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = ? AND parent_id = ? AND deleted_at IS NULL');
        $st2->execute([$userId, $mediaType, $sourceFolderId]);
        foreach ($st2->fetchAll() as $f) {
            $this->copyFolderRecursive($userId, $mediaType, (int)$f['id'], $targetFolderId, $f['folder_name']);
        }
    }

    private function mergeFolderContentsCut(int $userId, string $mediaType, int $sourceFolderId, int $targetFolderId): void
    {
        // Get files in target to avoid duplicates
        $stTf = $this->pdo->prepare('SELECT file_name FROM media_files WHERE user_id = ? AND media_type = ? AND folder_id = ? AND deleted_at IS NULL');
        $stTf->execute([$userId, $mediaType, $targetFolderId]);
        $targetFileNames = [];
        foreach ($stTf->fetchAll() as $r) $targetFileNames[] = $r['file_name'];

        // Move files
        $stSf = $this->pdo->prepare('SELECT id, file_name FROM media_files WHERE user_id = ? AND media_type = ? AND folder_id = ? AND deleted_at IS NULL');
        $stSf->execute([$userId, $mediaType, $sourceFolderId]);
        $upF = $this->pdo->prepare('UPDATE media_files SET folder_id = ? WHERE id = ?');
        foreach ($stSf->fetchAll() as $f) {
            if (!in_array($f['file_name'], $targetFileNames, true)) {
                $upF->execute([$targetFolderId, $f['id']]);
            }
        }

        // Get folders in target
        $stTd = $this->pdo->prepare('SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = ? AND parent_id = ? AND deleted_at IS NULL');
        $stTd->execute([$userId, $mediaType, $targetFolderId]);
        $targetFolderMap = [];
        foreach ($stTd->fetchAll() as $r) $targetFolderMap[$r['folder_name']] = (int)$r['id'];

        // Move folders
        $stSd = $this->pdo->prepare('SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = ? AND parent_id = ? AND deleted_at IS NULL');
        $stSd->execute([$userId, $mediaType, $sourceFolderId]);
        $upD = $this->pdo->prepare('UPDATE media_folders SET parent_id = ? WHERE id = ?');
        foreach ($stSd->fetchAll() as $d) {
            if (isset($targetFolderMap[$d['folder_name']])) {
                // If exists in target, merge recursively
                $this->mergeFolderContentsCut($userId, $mediaType, (int)$d['id'], $targetFolderMap[$d['folder_name']]);
            } else {
                $upD->execute([$targetFolderId, $d['id']]);
            }
        }
    }

    public function pasteArticles(int $userId, ?int $targetFolderId, string $action, array $fileIds, array $folderIds, string $resolution, string $newName = ''): array
    {
        $this->ensureTables();
        $fileIds = array_values(array_filter(array_map('intval', $fileIds)));
        $folderIds = array_values(array_filter(array_map('intval', $folderIds)));

        if (!$fileIds && !$folderIds) {
            return ['success' => true, 'message' => '没有要粘贴的项目'];
        }

        $qF = 'SELECT id, article_title FROM articles WHERE user_id = ? AND (folder_id <=> ?)';
        $stF = $this->pdo->prepare($qF);
        $stF->execute([$userId, $targetFolderId]);
        $targetFiles = [];
        foreach ($stF->fetchAll() as $row) {
            $targetFiles[(string)$row['article_title']] = (int)$row['id'];
        }

        $qD = 'SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = "article" AND (parent_id <=> ?)';
        $stD = $this->pdo->prepare($qD);
        $stD->execute([$userId, $targetFolderId]);
        $targetFolders = [];
        foreach ($stD->fetchAll() as $row) {
            $targetFolders[(string)$row['folder_name']] = (int)$row['id'];
        }

        $sourceFiles = [];
        if ($fileIds) {
            $pl = implode(',', array_fill(0, count($fileIds), '?'));
            $params = array_merge($fileIds, [$userId]);
            $st = $this->pdo->prepare("SELECT * FROM articles WHERE id IN ($pl) AND user_id = ?");
            $st->execute($params);
            foreach ($st->fetchAll() as $row) {
                $sourceFiles[] = $row;
            }
        }

        $sourceFolders = [];
        if ($folderIds) {
            $pl = implode(',', array_fill(0, count($folderIds), '?'));
            $params = array_merge($folderIds, [$userId]);
            $st = $this->pdo->prepare("SELECT * FROM media_folders WHERE id IN ($pl) AND user_id = ? AND media_type = 'article'");
            $st->execute($params);
            foreach ($st->fetchAll() as $row) {
                $sourceFolders[] = $row;
            }
        }

        if ($action === 'cut' && $targetFolderId !== null) {
            $allFolders = $this->listFolders($userId, 'article');
            $childrenMap = [];
            foreach ($allFolders as $f) {
                $pid = isset($f['parent_id']) && $f['parent_id'] !== null ? (string)$f['parent_id'] : 'root';
                $childrenMap[$pid][] = (int)$f['id'];
            }
            foreach ($sourceFolders as $sf) {
                if ((int)$sf['id'] === $targetFolderId) {
                    throw new RuntimeException('不能将文件夹移动到自身');
                }
                $descendants = $this->expandFolderIds([(int)$sf['id']], $childrenMap);
                if (in_array($targetFolderId, $descendants, true)) {
                    throw new RuntimeException('不能将文件夹移动到其子目录中');
                }
            }
        }

        $isSingle = (count($sourceFiles) + count($sourceFolders)) === 1;
        $conflicts = [];
        
        if ($isSingle && $resolution === 'rename' && $newName !== '') {
            if ($sourceFiles) {
                if (isset($targetFiles[$newName])) {
                    throw new RuntimeException('同名文章已存在，请换一个名称');
                }
                $sourceFiles[0]['_rename_to'] = $newName;
            } else {
                if (isset($targetFolders[$newName])) {
                    throw new RuntimeException('同名文件夹已存在，请换一个名称');
                }
                $sourceFolders[0]['_rename_to'] = $newName;
            }
        } else {
            foreach ($sourceFiles as &$sf) {
                $name = $sf['article_title'];
                if (isset($targetFiles[$name])) {
                    if ($action === 'cut' && $targetFiles[$name] === (int)$sf['id']) {
                        $sf['_skip_no_op'] = true;
                    } else {
                        $conflicts[] = ['type' => 'file', 'name' => $name, 'id' => (int)$sf['id'], 'conflict_id' => $targetFiles[$name]];
                        $sf['_has_conflict'] = true;
                    }
                }
            }
            unset($sf);

            foreach ($sourceFolders as &$sf) {
                $name = $sf['folder_name'];
                if (isset($targetFolders[$name])) {
                    if ($action === 'cut' && $targetFolders[$name] === (int)$sf['id']) {
                        $sf['_skip_no_op'] = true;
                    } else {
                        $conflicts[] = ['type' => 'folder', 'name' => $name, 'id' => (int)$sf['id'], 'conflict_id' => $targetFolders[$name]];
                        $sf['_has_conflict'] = true;
                    }
                }
            }
            unset($sf);
        }

        if ($conflicts && $resolution === 'none') {
            return [
                'success' => false,
                'need_resolution' => true,
                'is_single' => $isSingle,
                'single_type' => count($sourceFiles) ? 'file' : 'folder',
                'single_name' => count($sourceFiles) ? $sourceFiles[0]['article_title'] : $sourceFolders[0]['folder_name'],
                'conflicts' => $conflicts
            ];
        }

        if ($action === 'copy') {
            $storageLimitBytes = $this->getUserStorageLimitBytes($userId);
            if ($storageLimitBytes > 0) {
                $usage = $this->getUserStorageUsage($userId);
                $usedBytes = (int) ($usage['total'] ?? 0);
                $availableBytes = max(0, $storageLimitBytes - $usedBytes);
                $additionalBytes = $this->calculateArticlePasteCopyAdditionalBytes($userId, $sourceFiles, $sourceFolders, $targetFiles, $resolution);
                if ($usedBytes >= $storageLimitBytes) {
                    throw new RuntimeException('当前已用空间已达到用户组上限，无法继续粘贴复制内容');
                }
                if ($additionalBytes > $availableBytes) {
                    throw new RuntimeException('当前可用空间不足，本次复制粘贴将超出用户组空间上限');
                }
            }
        }

        $skipped = [];
        
        foreach ($sourceFolders as $sf) {
            if (!empty($sf['_skip_no_op'])) continue;
            
            $name = $sf['_rename_to'] ?? $sf['folder_name'];
            $actualTargetId = $targetFolderId;

            if (!empty($sf['_has_conflict'])) {
                if ($resolution === 'skip') {
                    $skipped[] = $sf['folder_name'] . ' (跳过)';
                    continue;
                }
                if ($resolution === 'overwrite') {
                    $actualTargetId = $targetFolders[$sf['folder_name']];
                    
                    if ($action === 'cut') {
                        $this->mergeArticleFolderContentsCut($userId, (int)$sf['id'], $actualTargetId);
                        $this->deleteFolders($userId, 'article', [(int)$sf['id']]);
                    } else {
                        $this->mergeArticleFolderContentsCopy($userId, (int)$sf['id'], $actualTargetId);
                    }
                    continue;
                }
            }
            
            if ($action === 'cut') {
                $up = $this->pdo->prepare('UPDATE media_folders SET parent_id = ?, folder_name = ? WHERE id = ?');
                $up->execute([$targetFolderId, $name, $sf['id']]);
            } else {
                $this->copyArticleFolderRecursive($userId, (int)$sf['id'], $targetFolderId, $name);
            }
        }

        foreach ($sourceFiles as $sf) {
            if (!empty($sf['_skip_no_op'])) continue;
            if (!empty($sf['_has_conflict'])) {
                if ($resolution === 'skip') {
                    $skipped[] = $sf['article_title'] . ' (跳过)';
                    continue;
                }
                if ($resolution === 'overwrite') {
                    $this->deleteArticles($userId, [$targetFiles[$sf['article_title']]]);
                }
            }

            $name = $sf['_rename_to'] ?? $sf['article_title'];
            if ($action === 'cut') {
                $up = $this->pdo->prepare('UPDATE articles SET folder_id = ?, article_title = ? WHERE id = ?');
                $up->execute([$targetFolderId, $name, $sf['id']]);
            } else {
                $stmt = $this->pdo->prepare('INSERT INTO articles (user_id, folder_id, article_title, article_content) VALUES (?, ?, ?, ?)');
                $stmt->execute([$userId, $targetFolderId, $name, $sf['article_content']]);
            }
        }

        $msg = '操作成功';
        if ($skipped) {
            $msg .= "。以下项目已跳过：\n" . implode('、', $skipped);
        }
        return ['success' => true, 'message' => $msg];
    }

    private function calculateArticlePasteCopyAdditionalBytes(int $userId, array $sourceFiles, array $sourceFolders, array $targetFiles, string $resolution): int
    {
        $additionalBytes = 0;

        foreach ($sourceFolders as $sf) {
            if (!empty($sf['_skip_no_op'])) {
                continue;
            }
            if (!empty($sf['_has_conflict']) && $resolution === 'skip') {
                continue;
            }
            $additionalBytes += $this->calculateArticleFolderTreeSize($userId, (int) ($sf['id'] ?? 0));
        }

        foreach ($sourceFiles as $sf) {
            if (!empty($sf['_skip_no_op'])) {
                continue;
            }
            if (!empty($sf['_has_conflict']) && $resolution === 'skip') {
                continue;
            }
            $articleSize = $this->calculateSingleArticleSize($sf);
            if (!empty($sf['_has_conflict']) && $resolution === 'overwrite') {
                $targetId = $targetFiles[(string) ($sf['article_title'] ?? '')] ?? 0;
                if ($targetId) {
                    $articleSize -= $this->getArticleSizeById($userId, (int) $targetId);
                }
            }
            $additionalBytes += max(0, $articleSize);
        }

        return max(0, $additionalBytes);
    }

    private function calculateArticleFolderTreeSize(int $userId, int $folderId): int
    {
        if ($folderId <= 0) {
            return 0;
        }
        $folderIds = [$folderId];
        $allFolders = $this->listFolders($userId, 'article');
        $childrenMap = [];
        foreach ($allFolders as $folder) {
            $parentId = isset($folder['parent_id']) && $folder['parent_id'] !== null ? (string) $folder['parent_id'] : 'root';
            $childrenMap[$parentId][] = (int) ($folder['id'] ?? 0);
        }
        $expandedFolderIds = $this->expandFolderIds($folderIds, $childrenMap);
        if (!$expandedFolderIds) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($expandedFolderIds), '?'));
        $params = array_merge([$userId], $expandedFolderIds);
        $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(OCTET_LENGTH(article_title) + OCTET_LENGTH(article_content)), 0) FROM articles WHERE user_id = ? AND folder_id IN ($placeholders)");
        $stmt->execute($params);
        return max(0, (int) ($stmt->fetchColumn() ?: 0));
    }

    private function getArticleSizeById(int $userId, int $articleId): int
    {
        if ($articleId <= 0) {
            return 0;
        }
        $stmt = $this->pdo->prepare('SELECT COALESCE(OCTET_LENGTH(article_title) + OCTET_LENGTH(article_content), 0) FROM articles WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$articleId, $userId]);
        return max(0, (int) ($stmt->fetchColumn() ?: 0));
    }

    private function calculateSingleArticleSize(array $article): int
    {
        return max(
            0,
            strlen((string) ($article['article_title'] ?? '')) + strlen((string) ($article['article_content'] ?? ''))
        );
    }

    private function copyArticleFolderRecursive(int $userId, int $sourceFolderId, ?int $targetParentId, string $newName): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO media_folders (user_id, media_type, parent_id, folder_name) VALUES (?, 'article', ?, ?)");
        $stmt->execute([$userId, $targetParentId, $newName]);
        $newFolderId = (int)$this->pdo->lastInsertId();

        $this->mergeArticleFolderContentsCopy($userId, $sourceFolderId, $newFolderId);
    }

    private function mergeArticleFolderContentsCopy(int $userId, int $sourceFolderId, int $targetFolderId): void
    {
        $st = $this->pdo->prepare('SELECT * FROM articles WHERE user_id = ? AND folder_id = ?');
        $st->execute([$userId, $sourceFolderId]);
        $artStmt = $this->pdo->prepare('INSERT INTO articles (user_id, folder_id, article_title, article_content) VALUES (?, ?, ?, ?)');
        foreach ($st->fetchAll() as $f) {
            $artStmt->execute([$userId, $targetFolderId, $f['article_title'], $f['article_content']]);
        }

        $st2 = $this->pdo->prepare("SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = 'article' AND parent_id = ?");
        $st2->execute([$userId, $sourceFolderId]);
        foreach ($st2->fetchAll() as $f) {
            $this->copyArticleFolderRecursive($userId, (int)$f['id'], $targetFolderId, $f['folder_name']);
        }
    }

    private function mergeArticleFolderContentsCut(int $userId, int $sourceFolderId, int $targetFolderId): void
    {
        // Get files in target to avoid duplicates
        $stTf = $this->pdo->prepare('SELECT article_title FROM articles WHERE user_id = ? AND folder_id = ?');
        $stTf->execute([$userId, $targetFolderId]);
        $targetFileNames = [];
        foreach ($stTf->fetchAll() as $r) $targetFileNames[] = $r['article_title'];

        // Move files
        $stSf = $this->pdo->prepare('SELECT id, article_title FROM articles WHERE user_id = ? AND folder_id = ?');
        $stSf->execute([$userId, $sourceFolderId]);
        $upF = $this->pdo->prepare('UPDATE articles SET folder_id = ? WHERE id = ?');
        foreach ($stSf->fetchAll() as $f) {
            if (!in_array($f['article_title'], $targetFileNames, true)) {
                $upF->execute([$targetFolderId, $f['id']]);
            }
        }

        // Get folders in target
        $stTd = $this->pdo->prepare("SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = 'article' AND parent_id = ?");
        $stTd->execute([$userId, $targetFolderId]);
        $targetFolderMap = [];
        foreach ($stTd->fetchAll() as $r) $targetFolderMap[$r['folder_name']] = (int)$r['id'];

        // Move folders
        $stSd = $this->pdo->prepare("SELECT id, folder_name FROM media_folders WHERE user_id = ? AND media_type = 'article' AND parent_id = ?");
        $stSd->execute([$userId, $sourceFolderId]);
        $upD = $this->pdo->prepare('UPDATE media_folders SET parent_id = ? WHERE id = ?');
        foreach ($stSd->fetchAll() as $d) {
            if (isset($targetFolderMap[$d['folder_name']])) {
                // If exists in target, merge recursively
                $this->mergeArticleFolderContentsCut($userId, (int)$d['id'], $targetFolderMap[$d['folder_name']]);
            } else {
                $upD->execute([$targetFolderId, $d['id']]);
            }
        }
    }
}
