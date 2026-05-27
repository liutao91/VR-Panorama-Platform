<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class WorkbenchPanoramaService
{
    public function __construct(private PDO $pdo, private string $publicRoot)
    {
    }

    public function createUploadTask(int $userId, ?int $folderId, array $file, ?int $replaceFileId = null): array
    {
        if ((int) ($file['error'] ?? 1) !== 0) {
            throw new RuntimeException('上传失败');
        }
        $tmpName = (string) ($file['tmp_name'] ?? '');
        $uploadedName = trim((string) ($file['name'] ?? ''));
        if ($tmpName === '' || $uploadedName === '') {
            throw new RuntimeException('上传失败');
        }
        $originName = $uploadedName;
        if ($replaceFileId !== null) {
            $stmt = $this->pdo->prepare('SELECT file_name, folder_id FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
            $stmt->execute([$replaceFileId, $userId, 'pano-image']);
            $oldRecord = $stmt->fetch();
            if (!$oldRecord) {
                throw new RuntimeException('原文件不存在');
            }
            $expectedExt = strtolower((string) pathinfo((string) ($oldRecord['file_name'] ?? ''), PATHINFO_EXTENSION));
            $uploadedExt = strtolower((string) pathinfo($uploadedName, PATHINFO_EXTENSION));
            if ($expectedExt === '') {
                throw new RuntimeException('原文件格式异常，不能执行替换');
            }
            if ($uploadedExt === '' || $expectedExt !== $uploadedExt) {
                throw new RuntimeException('只能替换为 .' . $expectedExt . ' 格式文件');
            }
            // keep the same folder
            $folderId = $oldRecord['folder_id'] !== null ? (int) $oldRecord['folder_id'] : null;
            // replacement keeps the original record name; uploaded file name is ignored
            $originName = (string) ($oldRecord['file_name'] ?? '');
        }

        if ($originName === '') {
            throw new RuntimeException('原文件名称异常，不能执行替换');
        }

        if ($replaceFileId === null && $this->existsFileNameAtLevel($userId, $folderId, $originName, $replaceFileId)) {
            throw new RuntimeException('同一层级已存在同名全景图片');
        }

        $mime = (string) ($file['type'] ?? '');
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
        $extension = $this->detectExtension($uploadedName, $mime);
        $taskId = bin2hex(random_bytes(12));
        $relativeDir = 'uploads/pano-image/u_' . $userId . '/' . $taskId;
        $workDir = $this->absolutePath($relativeDir);
        if (!is_dir($workDir) && !@mkdir($workDir, 0755, true) && !is_dir($workDir)) {
            throw new RuntimeException('无法创建全景任务目录');
        }
        $sourcePath = $workDir . DIRECTORY_SEPARATOR . 'source.' . $extension;
        if (!@move_uploaded_file($tmpName, $sourcePath)) {
            throw new RuntimeException('保存上传文件失败');
        }
        $task = [
            'taskId' => $taskId,
            'userId' => $userId,
            'folderId' => $folderId,
            'fileName' => $originName,
            'mimeType' => $mime,
            'fileSize' => (int) ($file['size'] ?? 0),
            'relativeDir' => $relativeDir,
            'extension' => $extension,
            'replaceFileId' => $replaceFileId,
        ];
        $this->writeJson($workDir . DIRECTORY_SEPARATOR . 'task.json', $task);
        $this->updateProgress($workDir, 0, '准备开始处理...');
        return [
            'taskId' => $taskId,
            'fileName' => $originName,
        ];
    }

    public function processTask(int $userId, string $taskId): array
    {
        $task = $this->loadTask($userId, $taskId);
        $workDir = $this->getTaskDir($userId, $taskId);
        $metaPath = $workDir . DIRECTORY_SEPARATOR . 'meta.json';
        if (isset($task['recordId']) && (int) $task['recordId'] > 0) {
            $record = $this->getPanoramaById($userId, (int) $task['recordId']);
            if ($record) {
                $this->updateProgress($workDir, 100, '处理完成！');
                return [
                    'id' => (int) $record['id'],
                    'thumbPath' => (string) ($record['thumb_path'] ?? ''),
                    'message' => '处理完成',
                ];
            }
        }
        if (is_file($metaPath)) {
            $this->removeSourceIfExists($workDir);
            $recordId = $this->finalizeRecord($userId, $task, $workDir);
            $this->updateProgress($workDir, 100, '处理完成！');
            return [
                'id' => $recordId,
                'thumbPath' => $this->getThumbRelativePath($task),
                'message' => '处理完成',
            ];
        }
        $srcPath = $this->resolveSourcePath($workDir);
        if ($srcPath === '') {
            throw new RuntimeException('源文件丢失');
        }

        $this->updateProgress($workDir, 0, '正在读取源图信息...');
        $imgInfo = @getimagesize($srcPath);
        $sourceWidth = is_array($imgInfo) ? (int) ($imgInfo[0] ?? 0) : 0;
        $sourceHeight = is_array($imgInfo) ? (int) ($imgInfo[1] ?? 0) : 0;
        if ($sourceWidth <= 0 || $sourceHeight <= 0) {
            throw new RuntimeException('读取源图尺寸失败。');
        }
        if ($sourceWidth !== $sourceHeight * 2) {
            throw new RuntimeException('输入图片必须是标准 2:1 全景图');
        }

        $rawCubeSize = (int) floor($sourceWidth / 4);
        $cubeSize = $this->highestPowerOfTwo($rawCubeSize);
        $cubeSize = max(512, min(8192, $cubeSize));
        $tileSize = $rawCubeSize >= 4096 ? 1024 : 512;
        if ($cubeSize < $tileSize) {
            $tileSize = $cubeSize;
        }
        $quality = 95;
        $cpuCores = $this->detectCpuCores();
        $parallelWorkers = min(4, max(1, $cpuCores));
        $pipelineMode = $cpuCores >= 4 ? 'parallel' : 'direct';
        if ($pipelineMode === 'parallel' && $parallelWorkers < 2) {
            $pipelineMode = 'direct';
        }
        $expectedTotal = $this->calculateExpectedTileTotal($cubeSize, $tileSize);

        $this->cleanupGeneratedOutputs($workDir);

        if ($pipelineMode === 'parallel') {
            $this->updateProgress($workDir, 0, '正在准备并行切片...', ['expected_total' => $expectedTotal]);
            $this->generateCubeTilesParallel($srcPath, $workDir, $cubeSize, $tileSize, $quality, $parallelWorkers);
        } else {
            $this->updateProgress($workDir, 0, '正在使用 kubi 直接生成瓦片...', ['expected_total' => $expectedTotal]);
            $kubiOutput = $workDir . DIRECTORY_SEPARATOR . 'cube.dz';
            $cmd = "kubi -s {$cubeSize} "
                . "-co tile_size={$tileSize} -co depth=onetile -co overlap=0 -co layout=google -co suffix=.jpg[Q={$quality}] "
                . "-f r l u d f b "
                . escapeshellarg($srcPath) . ' '
                . escapeshellarg($kubiOutput);
            $this->runCommand($cmd, 'kubi 直出瓦片失败。请检查 kubi 是否正确安装并加入环境变量。');
        }

        $this->updateProgress($workDir, 100, '正在验证瓦片输出...');
        $this->ensureCubeTilesGenerated($workDir);
        $this->createPanoramaThumbnail($workDir);

        $this->updateProgress($workDir, 100, '正在生成元数据...');
        $meta = [
            'mode' => 'cube',
            'tileSize' => $tileSize,
            'faceSize' => $cubeSize,
            'cubeSize' => $cubeSize,
            'sourceWidth' => $sourceWidth,
            'sourceHeight' => $sourceHeight,
            'fullWidth' => $sourceWidth,
            'fullHeight' => $sourceHeight,
            'levels' => $this->buildCubeLevels($cubeSize, $tileSize),
            'tilesPattern' => $this->getRelativeDir($task) . '/cube_{f}/{z}/{y}/{x}.jpg',
            'thumb' => $this->getThumbRelativePath($task),
            'pipeline' => $pipelineMode,
            'parallelWorkers' => $pipelineMode === 'parallel' ? $parallelWorkers : 1,
            'createdAt' => time(),
        ];
        $this->writeJson($metaPath, $meta);

        $this->updateProgress($workDir, 100, '正在清理临时文件...');
        $this->removeSourceIfExists($workDir);

        $recordId = $this->finalizeRecord($userId, $task, $workDir);

        $this->updateProgress($workDir, 100, '处理完成！');
        return [
            'id' => $recordId,
            'thumbPath' => $this->getThumbRelativePath($task),
            'message' => '处理完成',
        ];
    }

    public function processTaskInGlobalQueue(int $userId, string $taskId, int $waitTimeoutSeconds = 1800): array
    {
        $this->loadTask($userId, $taskId);
        $workDir = $this->getTaskDir($userId, $taskId);
        $queueSettings = $this->getGlobalQueueSettings();
        if (!$queueSettings['enabled']) {
            return $this->processTask($userId, $taskId);
        }
        $slotCount = $queueSettings['concurrency'];
        $slotHandles = $this->openGlobalProcessSlotHandles($slotCount);
        $startedAt = time();
        $lastHeartbeatAt = 0;
        $this->updateProgress($workDir, 0, '任务已进入全站处理队列，等待可用处理槽...');
        $acquiredSlot = 0;
        $acquiredHandle = null;
        while ($acquiredHandle === null) {
            foreach ($slotHandles as $slot => $handle) {
                if (flock($handle, LOCK_EX | LOCK_NB)) {
                    $acquiredSlot = (int) $slot;
                    $acquiredHandle = $handle;
                    break;
                }
            }
            if ($acquiredHandle !== null) {
                break;
            }
            if (time() - $startedAt >= $waitTimeoutSeconds) {
                foreach ($slotHandles as $handle) {
                    fclose($handle);
                }
                throw new RuntimeException('队列等待超时，请稍后重试');
            }
            $now = time();
            if ($now - $lastHeartbeatAt >= 2) {
                $this->updateProgress($workDir, 0, '排队中，已等待 ' . ($now - $startedAt) . ' 秒...（全站并发 ' . $slotCount . '）');
                $lastHeartbeatAt = $now;
            }
            usleep(200000);
        }
        foreach ($slotHandles as $slot => $handle) {
            if ((int) $slot !== $acquiredSlot) {
                fclose($handle);
            }
        }
        try {
            $this->updateProgress($workDir, 0, '已进入处理队列（槽位 ' . $acquiredSlot . '/' . $slotCount . '），准备开始切片...');
            return $this->processTask($userId, $taskId);
        } finally {
            if (is_resource($acquiredHandle)) {
                flock($acquiredHandle, LOCK_UN);
                fclose($acquiredHandle);
            }
        }
    }

    public function getProgress(int $userId, string $taskId): array
    {
        $task = $this->loadTask($userId, $taskId);
        $workDir = $this->getTaskDir($userId, $taskId);
        $progressPath = $workDir . DIRECTORY_SEPARATOR . 'progress.json';
        $raw = is_file($progressPath) ? @file_get_contents($progressPath) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            return ['percent' => 0, 'message' => '准备开始处理...'];
        }
        $sliceProgress = $this->buildSliceProgressSnapshot($workDir);
        if ($sliceProgress !== null) {
            return $sliceProgress;
        }
        return [
            'percent' => max(0, min(100, (int) ($data['percent'] ?? 0))),
            'message' => (string) ($data['message'] ?? ''),
        ];
    }

    public function getPanoramaById(int $userId, int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, folder_id, file_name, storage_path, thumb_path, mime_type, file_size, created_at, updated_at FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
        $stmt->execute([$id, $userId, 'pano-image']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function finalizeRecord(int $userId, array $task, string $workDir): int
    {
        $thumbPath = $workDir . DIRECTORY_SEPARATOR . 'cube_f' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0.jpg';
        if (!is_file($thumbPath)) {
            throw new RuntimeException('切片缩略图生成失败');
        }
        $replaceId = isset($task['replaceFileId']) && (int) $task['replaceFileId'] > 0 ? (int) $task['replaceFileId'] : null;
        
        if ($this->existsFileNameAtLevel($userId, $task['folderId'] !== null ? (int) $task['folderId'] : null, (string) $task['fileName'], $replaceId)) {
            throw new RuntimeException('同一层级已存在同名全景图片');
        }

        if ($replaceId !== null) {
            $stmt = $this->pdo->prepare('SELECT id, storage_path FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
            $stmt->execute([$replaceId, $userId, 'pano-image']);
            $oldRecord = $stmt->fetch();
            if (!$oldRecord) {
                throw new RuntimeException('原文件不存在');
            }

            $oldStoragePath = (string) ($oldRecord['storage_path'] ?? '');
            if ($oldStoragePath === '') {
                throw new RuntimeException('原文件路径异常，不能执行替换');
            }
            $oldMetaPath = $this->absolutePath($oldStoragePath);
            $oldDir = dirname($oldMetaPath);
            $oldRelativeDir = trim(str_replace('\\', '/', dirname($oldStoragePath)), '/');
            if ($oldDir !== $workDir) {
                $this->replaceDirectoryKeepingPath($workDir, $oldDir);
                $workDir = $oldDir;
                $task['relativeDir'] = $oldRelativeDir;
            }

            $update = $this->pdo->prepare('UPDATE media_files SET file_name = ?, storage_path = ?, mime_type = ?, file_size = ?, thumb_path = ?, updated_at = NOW() WHERE id = ?');
            $update->execute([
                (string) $task['fileName'],
                $oldStoragePath,
                (string) ($task['mimeType'] ?? 'image/jpeg'),
                0,
                $this->getThumbRelativePath($task),
                $replaceId,
            ]);
            $recordId = $replaceId;
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO media_files (user_id, media_type, folder_id, file_name, storage_path, mime_type, file_size, thumb_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $userId,
                'pano-image',
                $task['folderId'] !== null ? (int) $task['folderId'] : null,
                (string) $task['fileName'],
                $this->getRelativeDir($task) . '/meta.json',
                (string) ($task['mimeType'] ?? 'image/jpeg'),
                0,
                $this->getThumbRelativePath($task),
            ]);
            $recordId = (int) $this->pdo->lastInsertId();
        }

        $task['recordId'] = $recordId;
        $this->writeJson($workDir . DIRECTORY_SEPARATOR . 'task.json', $task);
        $directorySize = $this->calculateDirectorySize($workDir);
        $updateSize = $this->pdo->prepare('UPDATE media_files SET file_size = ?, updated_at = NOW() WHERE id = ? AND user_id = ?');
        $updateSize->execute([$directorySize, $recordId, $userId]);
        return $recordId;
    }

    private function replaceDirectoryKeepingPath(string $newDir, string $targetDir): void
    {
        $parentDir = dirname($targetDir);
        if (!is_dir($parentDir) && !@mkdir($parentDir, 0755, true) && !is_dir($parentDir)) {
            throw new RuntimeException('无法创建原切片目录');
        }
        $backupDir = '';
        if (is_dir($targetDir)) {
            $backupDir = $targetDir . '._backup_' . bin2hex(random_bytes(4));
            if (!@rename($targetDir, $backupDir)) {
                throw new RuntimeException('无法备份原切片目录');
            }
        }
        if (!@rename($newDir, $targetDir)) {
            if ($backupDir !== '' && is_dir($backupDir) && !is_dir($targetDir)) {
                @rename($backupDir, $targetDir);
            }
            throw new RuntimeException('替换原切片目录失败');
        }
        if ($backupDir !== '' && is_dir($backupDir)) {
            $this->deletePathRecursive($backupDir);
        }
    }

    private function existsFileNameAtLevel(int $userId, ?int $folderId, string $name, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare('SELECT id FROM media_files WHERE user_id = ? AND media_type = ? AND (folder_id <=> ?) AND file_name = ? AND id != ? LIMIT 1');
            $stmt->execute([$userId, 'pano-image', $folderId, $name, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT id FROM media_files WHERE user_id = ? AND media_type = ? AND (folder_id <=> ?) AND file_name = ? LIMIT 1');
            $stmt->execute([$userId, 'pano-image', $folderId, $name]);
        }
        return (bool) $stmt->fetchColumn();
    }

    private function detectExtension(string $originName, string $mime): string
    {
        $extension = strtolower((string) pathinfo($originName, PATHINFO_EXTENSION));
        $allowedByExt = ['jpg', 'jpeg', 'png', 'webp', 'tif', 'tiff'];
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/tiff' => 'tif',
            'image/x-tiff' => 'tif',
        ];
        if (isset($map[$mime])) {
            return $map[$mime];
        }
        if (in_array($extension, $allowedByExt, true)) {
            return $extension === 'jpeg' ? 'jpg' : ($extension === 'tiff' ? 'tif' : $extension);
        }
        throw new RuntimeException('仅支持 JPG、PNG、WEBP、TIF 全景图');
    }

    private function getTaskDir(int $userId, string $taskId): string
    {
        if (!preg_match('/^[a-f0-9]{24}$/', $taskId)) {
            throw new RuntimeException('无效的任务 ID');
        }
        return $this->absolutePath('uploads/pano-image/u_' . $userId . '/' . $taskId);
    }

    private function loadTask(int $userId, string $taskId): array
    {
        $workDir = $this->getTaskDir($userId, $taskId);
        $taskPath = $workDir . DIRECTORY_SEPARATOR . 'task.json';
        $raw = is_file($taskPath) ? @file_get_contents($taskPath) : false;
        $task = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($task) || (int) ($task['userId'] ?? 0) !== $userId) {
            throw new RuntimeException('任务不存在');
        }
        return $task;
    }

    private function absolutePath(string $relativePath): string
    {
        return $this->publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    private function getRelativeDir(array $task): string
    {
        return trim((string) ($task['relativeDir'] ?? ''), '/');
    }

    private function getThumbRelativePath(array $task): string
    {
        return $this->getRelativeDir($task) . '/thumb.jpg';
    }

    private function resolveSourcePath(string $workDir): string
    {
        foreach (['jpg', 'png', 'webp', 'tif'] as $ext) {
            $path = $workDir . DIRECTORY_SEPARATOR . 'source.' . $ext;
            if (is_file($path)) {
                return $path;
            }
        }
        return '';
    }

    private function removeSourceIfExists(string $workDir): void
    {
        $srcPath = $this->resolveSourcePath($workDir);
        if ($srcPath !== '' && is_file($srcPath)) {
            @unlink($srcPath);
        }
    }

    private function calculateDirectorySize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $size += (int) $item->getSize();
            }
        }
        return max(0, $size);
    }

    private function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || @file_put_contents($path, $json) === false) {
            throw new RuntimeException('写入任务数据失败');
        }
    }

    private function openGlobalProcessSlotHandles(int $slotCount): array
    {
        $queueDir = $this->absolutePath('uploads/pano-image');
        if (!is_dir($queueDir) && !@mkdir($queueDir, 0755, true) && !is_dir($queueDir)) {
            throw new RuntimeException('无法创建全站处理队列目录');
        }
        $handles = [];
        for ($slot = 1; $slot <= $slotCount; $slot++) {
            $lockPath = $queueDir . DIRECTORY_SEPARATOR . '.global-process.slot.' . $slot . '.lock';
            $handle = @fopen($lockPath, 'c+');
            if ($handle === false) {
                foreach ($handles as $openedHandle) {
                    fclose($openedHandle);
                }
                throw new RuntimeException('无法创建全站处理队列锁');
            }
            $handles[$slot] = $handle;
        }
        return $handles;
    }

    private function getGlobalQueueSettings(): array
    {
        $enabled = true;
        $concurrency = 1;
        try {
            $stmt = $this->pdo->prepare('SELECT setting_key, setting_value FROM settings WHERE setting_key IN (?, ?)');
            $stmt->execute(['pano_global_queue_enabled', 'pano_global_queue_concurrency']);
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $enabled = ((string) ($rows['pano_global_queue_enabled'] ?? '1')) === '1';
            $concurrency = (int) ($rows['pano_global_queue_concurrency'] ?? 1);
        } catch (\Throwable $throwable) {
            $enabled = true;
            $concurrency = 1;
        }
        return [
            'enabled' => $enabled,
            'concurrency' => max(1, min(8, $concurrency)),
        ];
    }

    private function updateProgress(string $workDir, int $percent, string $message, array $extra = []): void
    {
        $payload = array_merge([
            'percent' => max(0, min(100, $percent)),
            'message' => $message,
        ], $extra);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @file_put_contents($workDir . DIRECTORY_SEPARATOR . 'progress.json', $json);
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

    private function runCommand(string $cmd, string $errorPrefix): array
    {
        $out = [];
        $code = 0;
        @exec($cmd . ' 2>&1', $out, $code);
        if ($code !== 0) {
            throw new RuntimeException($errorPrefix . "\n\n命令：\n{$cmd}\n\n输出：\n" . implode("\n", $out));
        }
        return $out;
    }

    private function detectCpuCores(): int
    {
        $cores = 1;
        $envCores = getenv('NUMBER_OF_PROCESSORS');
        if (is_string($envCores) && is_numeric(trim($envCores))) {
            $cores = (int) trim($envCores);
        }
        if ($cores < 1) {
            $out = [];
            $code = 0;
            @exec('getconf _NPROCESSORS_ONLN 2>&1', $out, $code);
            if ($code === 0 && isset($out[0]) && is_numeric(trim((string) $out[0]))) {
                $cores = (int) trim((string) $out[0]);
            }
        }
        return max(1, $cores);
    }

    private function runCommandsParallel(array $commands, string $errorPrefix, int $maxConcurrency, ?callable $onProgress = null): void
    {
        if (count($commands) === 0) {
            return;
        }
        $maxConcurrency = max(1, $maxConcurrency);
        $total = count($commands);
        $completed = 0;
        if (!function_exists('proc_open') || $maxConcurrency === 1) {
            foreach ($commands as $cmd) {
                $this->runCommand($cmd, $errorPrefix);
                $completed++;
                if ($onProgress) {
                    $onProgress($completed, $total);
                }
            }
            return;
        }
        $chunks = array_chunk($commands, $maxConcurrency);
        foreach ($chunks as $chunk) {
            $spec = [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $running = [];
            foreach ($chunk as $cmd) {
                $pipes = [];
                $proc = @proc_open($cmd, $spec, $pipes);
                if (!is_resource($proc)) {
                    foreach ($running as $item) {
                        @proc_terminate($item['proc']);
                    }
                    foreach ($chunk as $fallbackCmd) {
                        $this->runCommand($fallbackCmd, $errorPrefix);
                        $completed++;
                        if ($onProgress) {
                            $onProgress($completed, $total);
                        }
                    }
                    continue 2;
                }
                $running[] = ['proc' => $proc, 'pipes' => $pipes, 'cmd' => $cmd];
            }
            $errors = [];
            foreach ($running as $item) {
                $stdout = isset($item['pipes'][1]) ? (string) stream_get_contents($item['pipes'][1]) : '';
                $stderr = isset($item['pipes'][2]) ? (string) stream_get_contents($item['pipes'][2]) : '';
                if (isset($item['pipes'][1]) && is_resource($item['pipes'][1])) {
                    @fclose($item['pipes'][1]);
                }
                if (isset($item['pipes'][2]) && is_resource($item['pipes'][2])) {
                    @fclose($item['pipes'][2]);
                }
                $code = @proc_close($item['proc']);
                $completed++;
                if ($onProgress) {
                    $onProgress($completed, $total);
                }
                if ($code !== 0) {
                    $errors[] = "命令：\n" . $item['cmd'] . "\n\n输出：\n" . trim($stdout . "\n" . $stderr);
                }
            }
            if ($errors) {
                throw new RuntimeException($errorPrefix . "\n\n" . implode("\n\n----------------\n\n", $errors));
            }
        }
    }

    private function highestPowerOfTwo(int $n): int
    {
        if ($n < 1) {
            return 1;
        }
        $p = 1;
        while (($p << 1) <= $n) {
            $p <<= 1;
        }
        return $p;
    }

    private function buildCubeLevels(int $cubeSize, int $tileSize): array
    {
        $levels = [];
        for ($size = $tileSize; $size < $cubeSize; $size *= 2) {
            $levels[] = [
                'tileSize' => $tileSize,
                'size' => $size,
                'fallbackOnly' => $size === $tileSize && $size < $cubeSize,
            ];
        }
        $levels[] = [
            'tileSize' => $tileSize,
            'size' => $cubeSize,
            'fallbackOnly' => false,
        ];
        return $levels;
    }

    private function cleanupGeneratedOutputs(string $workDir): void
    {
        foreach (glob($workDir . DIRECTORY_SEPARATOR . 'cube_[fblrud]', GLOB_ONLYDIR) ?: [] as $dir) {
            $this->deletePathRecursive($dir);
        }
        $facesDir = $workDir . DIRECTORY_SEPARATOR . 'faces';
        if (is_dir($facesDir)) {
            $this->deletePathRecursive($facesDir);
        }
        $metaPath = $workDir . DIRECTORY_SEPARATOR . 'meta.json';
        if (is_file($metaPath)) {
            @unlink($metaPath);
        }
        $thumbPath = $workDir . DIRECTORY_SEPARATOR . 'thumb.jpg';
        if (is_file($thumbPath)) {
            @unlink($thumbPath);
        }
    }

    private function getThumbPixelSizeSetting(): int
    {
        $size = 300;
        try {
            $stmt = $this->pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute(['image_thumb_size']);
            $value = $stmt->fetchColumn();
            $size = (int) ($value !== false ? $value : 300);
        } catch (\Throwable $throwable) {
            $size = 300;
        }
        return max(64, min(2000, $size));
    }

    private function createPanoramaThumbnail(string $workDir): void
    {
        $source = $workDir . DIRECTORY_SEPARATOR . 'cube_f' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0.jpg';
        if (!is_file($source)) {
            throw new RuntimeException('切片缩略图生成失败');
        }
        $target = $workDir . DIRECTORY_SEPARATOR . 'thumb.jpg';
        $thumbSize = $this->getThumbPixelSizeSetting();
        if (!function_exists('imagecreatefromjpeg')) {
            if (!@copy($source, $target)) {
                throw new RuntimeException('缩略图生成失败');
            }
            return;
        }
        $imgInfo = @getimagesize($source);
        $width = is_array($imgInfo) ? (int) ($imgInfo[0] ?? 0) : 0;
        $height = is_array($imgInfo) ? (int) ($imgInfo[1] ?? 0) : 0;
        if ($width <= 0 || $height <= 0) {
            throw new RuntimeException('缩略图生成失败');
        }
        $ratio = min($thumbSize / $width, $thumbSize / $height, 1);
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));
        $sourceImage = @imagecreatefromjpeg($source);
        if (!$sourceImage) {
            if (!@copy($source, $target)) {
                throw new RuntimeException('缩略图生成失败');
            }
            return;
        }
        $thumbImage = @imagecreatetruecolor($newWidth, $newHeight);
        if (!$thumbImage) {
            imagedestroy($sourceImage);
            if (!@copy($source, $target)) {
                throw new RuntimeException('缩略图生成失败');
            }
            return;
        }
        imagecopyresampled($thumbImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        if (is_file($target)) {
            @unlink($target);
        }
        $saved = @imagejpeg($thumbImage, $target, 90);
        imagedestroy($sourceImage);
        imagedestroy($thumbImage);
        if (!$saved) {
            throw new RuntimeException('缩略图保存失败');
        }
    }

    private function buildSliceProgressSnapshot(string $workDir): ?array
    {
        $metaPath = $workDir . DIRECTORY_SEPARATOR . 'meta.json';
        if (is_file($metaPath)) {
            return null;
        }
        $progressPath = $workDir . DIRECTORY_SEPARATOR . 'progress.json';
        $progressRaw = is_file($progressPath) ? @file_get_contents($progressPath) : false;
        $progressData = is_string($progressRaw) ? json_decode($progressRaw, true) : null;
        $expectedTotal = is_array($progressData) ? (int) ($progressData['expected_total'] ?? 0) : 0;
        if ($expectedTotal > 0) {
            $generatedTotal = min($expectedTotal, $this->countGeneratedTileFiles($workDir));
            $percent = (int) floor(($generatedTotal / $expectedTotal) * 100);
            return [
                'percent' => max(0, min(100, $percent)),
                'message' => '正在切片... (' . $generatedTotal . '/' . $expectedTotal . ')',
            ];
        }

        $srcPath = $this->resolveSourcePath($workDir);
        if ($srcPath === '') {
            return null;
        }

        $imgInfo = @getimagesize($srcPath);
        $sourceWidth = is_array($imgInfo) ? (int) ($imgInfo[0] ?? 0) : 0;
        $sourceHeight = is_array($imgInfo) ? (int) ($imgInfo[1] ?? 0) : 0;
        if ($sourceWidth <= 0 || $sourceHeight <= 0 || $sourceWidth !== $sourceHeight * 2) {
            return null;
        }

        $rawCubeSize = (int) floor($sourceWidth / 4);
        $cubeSize = $this->highestPowerOfTwo($rawCubeSize);
        $cubeSize = max(512, min(8192, $cubeSize));
        $tileSize = $rawCubeSize >= 4096 ? 1024 : 512;
        if ($cubeSize < $tileSize) {
            $tileSize = $cubeSize;
        }

        $expectedTotal = $this->calculateExpectedTileTotal($cubeSize, $tileSize);
        $generatedTotal = min($expectedTotal, $this->countGeneratedTileFiles($workDir));
        $percent = (int) floor(($generatedTotal / $expectedTotal) * 100);

        return [
            'percent' => max(0, min(100, $percent)),
            'message' => '正在切片... (' . $generatedTotal . '/' . $expectedTotal . ')',
        ];
    }

    private function countGeneratedTileFiles(string $workDir): int
    {
        $count = 0;
        foreach (['f', 'r', 'b', 'l', 'u', 'd'] as $face) {
            $faceDir = $workDir . DIRECTORY_SEPARATOR . 'cube_' . $face;
            if (!is_dir($faceDir)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($faceDir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $item) {
                if ($item->isFile() && strtolower((string) $item->getExtension()) === 'jpg') {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function calculateExpectedTileTotal(int $cubeSize, int $tileSize): int
    {
        $levels = $this->buildCubeLevels($cubeSize, $tileSize);
        $expectedPerFace = 0;
        foreach ($levels as $level) {
            $levelSize = max($tileSize, (int) ($level['size'] ?? $tileSize));
            $tilesPerAxis = max(1, (int) ceil($levelSize / $tileSize));
            $expectedPerFace += $tilesPerAxis * $tilesPerAxis;
        }
        return max(1, $expectedPerFace * 6);
    }

    private function ensureCubeTilesGenerated(string $workDir): void
    {
        foreach (['f', 'r', 'b', 'l', 'u', 'd'] as $face) {
            $tilePath = $workDir . DIRECTORY_SEPARATOR . 'cube_' . $face . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0.jpg';
            if (!is_file($tilePath)) {
                throw new RuntimeException('输出不完整，缺少瓦片：' . $tilePath);
            }
        }
    }

    private function resolveKubiFaceFiles(string $facesDir): array
    {
        $result = [];
        foreach (['f', 'r', 'b', 'l', 'u', 'd'] as $face) {
            $candidates = [
                $facesDir . DIRECTORY_SEPARATOR . $face . '.jpg',
                $facesDir . DIRECTORY_SEPARATOR . 'cube_' . $face . '.jpg',
                $facesDir . DIRECTORY_SEPARATOR . 'cube' . DIRECTORY_SEPARATOR . $face . '.jpg',
                $facesDir . DIRECTORY_SEPARATOR . 'cube' . DIRECTORY_SEPARATOR . 'cube_' . $face . '.jpg',
            ];
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    $result[$face] = $candidate;
                    break;
                }
            }
            if (!isset($result[$face])) {
                $matches = glob($facesDir . DIRECTORY_SEPARATOR . '*_' . $face . '.jpg') ?: [];
                if (isset($matches[0]) && is_file($matches[0])) {
                    $result[$face] = $matches[0];
                }
            }
            if (!isset($result[$face])) {
                throw new RuntimeException('输出不完整，缺少面文件：' . $face);
            }
        }
        return $result;
    }

    private function generateCubeTilesParallel(string $srcPath, string $workDir, int $cubeSize, int $tileSize, int $quality, int $parallelWorkers): void
    {
        $facesDir = $workDir . DIRECTORY_SEPARATOR . 'faces';
        if (is_dir($facesDir)) {
            $this->deletePathRecursive($facesDir);
        }
        if (!mkdir($facesDir, 0755, true) && !is_dir($facesDir)) {
            throw new RuntimeException('无法创建中间目录：' . $facesDir);
        }
        $kubiOutput = $facesDir . DIRECTORY_SEPARATOR . 'cube';
        $cmdKubi = "kubi -s {$cubeSize} -f r l u d f b "
            . escapeshellarg($srcPath) . ' '
            . escapeshellarg($kubiOutput);
        $this->runCommand($cmdKubi, 'kubi 生成六面图失败。');
        $faceFiles = $this->resolveKubiFaceFiles($facesDir);
        $jobs = [];
        foreach (['f', 'r', 'b', 'l', 'u', 'd'] as $face) {
            $outputPrefix = $workDir . DIRECTORY_SEPARATOR . 'cube_' . $face;
            $jobs[] = 'vips dzsave '
                . escapeshellarg($faceFiles[$face]) . ' '
                . escapeshellarg($outputPrefix)
                . ' --layout google --tile-size ' . (string) $tileSize
                . ' --overlap 0 --suffix ' . escapeshellarg('.jpg[Q=' . $quality . ']');
        }
        $this->runCommandsParallel($jobs, 'vips 并行切片失败。', $parallelWorkers, function (int $done, int $total) use ($workDir): void {
            $this->updateProgress($workDir, 0, "正在并行切片 ({$done}/{$total})...");
        });
        $this->deletePathRecursive($facesDir);
    }
}
