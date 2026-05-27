<?php
declare(strict_types=1);
require_once __DIR__ . '/panorama_logo_shared.php';

$viewerProjectId = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
$viewerReturnUrl = $workbenchUrl('panorama');
$viewerProject = null;
$viewerProjectName = '未命名项目';
$viewerInitialState = null;
$viewerAccessState = 'missing';
$viewerPasswordError = '';
$viewerBypassShareAccess = isset($_GET['internal_preview']) && (string) ($_GET['internal_preview'] ?? '') === '1' && isset($currentUser['id']);
$viewerUserId = isset($currentUser['id']) ? (int) $currentUser['id'] : 0;

function panoramaProjectViewPickInitialSceneTarget($rawState): array
{
    if (!is_array($rawState) || empty($rawState['scenes']) || !is_array($rawState['scenes'])) {
        return [0, ''];
    }
    
    $folders = is_array($rawState['folders'] ?? null) ? $rawState['folders'] : [];
    $scenes = $rawState['scenes'];
    
    $folderHasScenes = [];
    foreach ($scenes as $scene) {
        if (is_array($scene) && !empty($scene['folderId'])) {
            $folderHasScenes[(string)$scene['folderId']] = true;
        }
    }

    $rootHasScenes = [];
    foreach ($folders as $folder) {
        if (!is_array($folder)) {
            continue;
        }
        $id = (string)($folder['id'] ?? '');
        $parentId = (string)($folder['parentId'] ?? '');
        if ($id === '') {
            continue;
        }
        
        if ($parentId !== '') {
            if (isset($folderHasScenes[$id])) {
                $rootHasScenes[$parentId] = true;
            }
        } else {
            if (isset($folderHasScenes[$id])) {
                $rootHasScenes[$id] = true;
            }
        }
    }

    $activeRootId = '';
    foreach ($folders as $folder) {
        if (!is_array($folder)) {
            continue;
        }
        $id = (string)($folder['id'] ?? '');
        $parentId = (string)($folder['parentId'] ?? '');
        if ($parentId === '' && isset($rootHasScenes[$id])) {
            $activeRootId = $id;
            break;
        }
    }

    if ($activeRootId !== '') {
        $activeFolderId = '';
        foreach ($folders as $folder) {
            if (!is_array($folder)) {
                continue;
            }
            $id = (string)($folder['id'] ?? '');
            $parentId = (string)($folder['parentId'] ?? '');
            if ($parentId === $activeRootId && isset($folderHasScenes[$id])) {
                $activeFolderId = $id;
                break;
            }
        }

        $targetFolderId = $activeFolderId !== '' ? $activeFolderId : $activeRootId;

        foreach ($scenes as $scene) {
            if (is_array($scene) && (string)($scene['folderId'] ?? '') === $targetFolderId && !empty($scene['id'])) {
                return [(int)$scene['id'], $targetFolderId];
            }
        }
    }

    foreach ($scenes as $scene) {
        if (is_array($scene) && !empty($scene['id'])) {
            return [(int)$scene['id'], (string)($scene['folderId'] ?? '')];
        }
    }
    return [0, ''];
}

if (
    $viewerProjectId > 0
    && isset($contentService)
    && $contentService instanceof \App\WorkbenchContentService
) {
    if ($viewerBypassShareAccess && $viewerUserId > 0) {
        $viewerProject = $contentService->getPanoramaProject($viewerUserId, $viewerProjectId);
    } else {
        $viewerProject = $contentService->getPanoramaProjectForView($viewerProjectId);
    }
    if ($viewerProject) {
        $loadedName = trim((string) ($viewerProject['file_name'] ?? ''));
        if ($loadedName !== '') {
            $viewerProjectName = $loadedName;
        }
        $stateRaw = (string) ($viewerProject['editor_state'] ?? '');
        if ($stateRaw !== '') {
            $decoded = json_decode($stateRaw, true);
            if (is_array($decoded)) {
                $viewerInitialState = $decoded;
            }
        }
        if ($viewerBypassShareAccess) {
            $viewerAccessState = 'ok';
        } else {
            $accessMode = strtolower(trim((string) ($viewerProject['share_access_mode'] ?? 'allow')));
            if (!in_array($accessMode, ['allow', 'deny', 'password'], true)) {
                $accessMode = 'allow';
            }
            if ($accessMode === 'deny') {
                $viewerAccessState = 'deny';
            } elseif ($accessMode === 'password') {
                $unlockMap = isset($_SESSION['panorama_share_unlock']) && is_array($_SESSION['panorama_share_unlock'])
                    ? $_SESSION['panorama_share_unlock']
                    : [];
                $unlockKey = 'p' . $viewerProjectId;
                $isUnlocked = !empty($unlockMap[$unlockKey]);
                $isSubmitUnlock = $_SERVER['REQUEST_METHOD'] === 'POST'
                    && (string) ($_POST['action'] ?? '') === 'unlock_panorama_project_share'
                    && (int) ($_POST['project_id'] ?? 0) === $viewerProjectId;
                if (!$isUnlocked && $isSubmitUnlock) {
                    $inputPassword = trim((string) ($_POST['share_password'] ?? ''));
                    $isPasswordOk = $contentService->verifyPanoramaProjectSharePassword($viewerProjectId, $inputPassword);
                    if ($isPasswordOk) {
                        $unlockMap[$unlockKey] = 1;
                        $_SESSION['panorama_share_unlock'] = $unlockMap;
                        $isUnlocked = true;
                    } else {
                        $viewerPasswordError = '密码错误，请重试';
                    }
                }
                $viewerAccessState = $isUnlocked ? 'ok' : 'password';
            } else {
                $viewerAccessState = 'ok';
            }
        }
        if ($viewerAccessState === 'ok' && !$viewerBypassShareAccess) {
            $contentService->incrementPanoramaProjectViewCount($viewerProjectId);
        }
    } else {
        $viewerAccessState = 'missing';
    }
}

$viewerInitialTarget = panoramaProjectViewPickInitialSceneTarget($viewerInitialState);
$viewerInitialSceneId = $viewerInitialTarget[0];
$viewerInitialFolderId = $viewerInitialTarget[1];
$viewerInitialFrameSrc = 'about:blank';
if ($viewerProjectId > 0 && $viewerProject && $viewerAccessState === 'ok' && $viewerInitialSceneId > 0) {
    $viewerInitialFrameParams = [
        'wb' => 'pano-image',
        'action' => 'viewer',
        'id' => (string) $viewerInitialSceneId,
        'project_id' => (string) $viewerProjectId,
        'scene_selector' => 'interactive',
    ];
    if ($viewerInitialFolderId !== '') {
        $viewerInitialFrameParams['scene_folder_id'] = $viewerInitialFolderId;
    }
    $viewerInitialFrameSrc = $routeUrl('/workbench', $viewerInitialFrameParams);
}
?>
<style>
html, body {
    height: 100%;
    margin: 0;
    overflow: hidden;
    overscroll-behavior: none;
    touch-action: none;
}
#panorama-project-view-root .viewer-grid-bg {
    background: #111;
}
#panorama-project-view-root {
    background: #111;
    color: #fff;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    user-select: none;
    -webkit-touch-callout: none;
    overscroll-behavior: none;
    touch-action: none;
}
#panorama-project-view-root img {
    -webkit-user-drag: none;
    user-drag: none;
    pointer-events: none;
}
</style>
<div id="panorama-project-view-root" class="h-full min-h-0 relative bg-white overflow-hidden">
    <?php if ($viewerProjectId <= 0 || !$viewerProject || $viewerAccessState === 'missing'): ?>
    <div class="absolute inset-0 flex items-center justify-center bg-[#111]">
        <div class="px-4 py-3 rounded-lg border border-white/20 bg-black/45 text-sm text-white/90">项目不存在或无权查看</div>
    </div>
    <?php elseif ($viewerAccessState === 'deny'): ?>
    <div class="absolute inset-0 flex items-center justify-center bg-[#111]">
        <div class="px-4 py-3 rounded-lg border border-white/20 bg-black/45 text-sm text-white/90">该项目不允许访问</div>
    </div>
    <?php elseif ($viewerAccessState === 'password'): ?>
    <div class="absolute inset-0 flex items-center justify-center bg-[#111]">
        <form method="post" class="w-full max-w-sm mx-4 rounded-xl border border-white/20 bg-black/50 p-5 space-y-4">
            <div class="text-white text-base font-medium">请输入访问密码</div>
            <input type="hidden" name="action" value="unlock_panorama_project_share">
            <input type="hidden" name="project_id" value="<?php echo (int) $viewerProjectId; ?>">
            <input type="password" name="share_password" class="w-full h-10 px-3 rounded border border-white/25 bg-black/35 text-white placeholder-white/45 focus:outline-none focus:ring-2 focus:ring-white/35" placeholder="输入密码后访问">
            <?php if ($viewerPasswordError !== ''): ?>
            <div class="text-xs text-red-300"><?php echo htmlspecialchars($viewerPasswordError, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <button type="submit" class="w-full h-10 rounded bg-primary text-white hover:bg-primary/90 transition-colors">确认访问</button>
        </form>
    </div>
    <?php else: ?>
    <div class="absolute inset-0 viewer-grid-bg">
        <iframe id="panorama-project-view-frame" src="<?php echo htmlspecialchars($viewerInitialFrameSrc, ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full border-0 bg-black<?php echo $viewerInitialSceneId > 0 ? '' : ' hidden'; ?>" referrerpolicy="same-origin" scrolling="no"></iframe>
        <div id="panorama-project-view-empty" class="absolute inset-0<?php echo $viewerInitialSceneId > 0 ? ' hidden' : ' flex'; ?> items-center justify-center text-white/80 text-sm">
            <div class="px-3 py-2 rounded-lg bg-black/50 border border-white/20">请选择一个场景</div>
        </div>
    </div>
    <?php endif; ?>
</div>
<script>
(function() {
    var viewportMeta = document.querySelector('meta[name="viewport"]');
    if (viewportMeta) {
        var content = String(viewportMeta.getAttribute('content') || '');
        if (!/user-scalable\s*=\s*no/i.test(content)) {
            content = (content ? content + ', ' : '') + 'maximum-scale=1, user-scalable=no';
        }
        viewportMeta.setAttribute('content', content);
    }

    var projectTitle = <?php echo json_encode((string) $viewerProjectName, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    if (projectTitle) {
        document.title = projectTitle;
    }

    var rootEl = document.getElementById('panorama-project-view-root');
    if (rootEl) {
        var blockPageScroll = function(e) {
            if (e.cancelable) {
                e.preventDefault();
            }
        };
        rootEl.addEventListener('touchmove', blockPageScroll, { passive: false });
        rootEl.addEventListener('wheel', blockPageScroll, { passive: false });
    }
})();
</script>
