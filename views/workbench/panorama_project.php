<?php
require_once __DIR__ . '/panorama_project_share_panel.php';
$projectType = 'panorama';
$folderId = isset($_GET['folder']) && $_GET['folder'] !== '' ? (int) $_GET['folder'] : null;
$search = trim((string) ($_GET['search'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'updated_desc'));
$viewMode = trim((string) ($_GET['view'] ?? 'list'));
if (!in_array($viewMode, ['list', 'thumb'], true)) {
    $viewMode = 'list';
}
$folders = [];
$projects = [];
if (isset($contentService) && $contentService instanceof \App\WorkbenchContentService && isset($currentUser['id'])) {
    $folders = $workbenchTab === 'recycle'
        ? $contentService->listFolders((int) $currentUser['id'], $projectType, 'deleted')
        : $contentService->listFolders((int) $currentUser['id'], $projectType);
    $projects = $workbenchTab === 'recycle'
        ? $contentService->listFiles((int) $currentUser['id'], $projectType, null, $search, $sort, 'deleted')
        : $contentService->listFiles((int) $currentUser['id'], $projectType, $folderId, $search, $sort);
}
foreach ($projects as &$projectItem) {
    $accessMode = strtolower(trim((string) ($projectItem['share_access_mode'] ?? 'allow')));
    if (!in_array($accessMode, ['allow', 'deny', 'password'], true)) {
        $accessMode = 'allow';
    }
    $projectItem['_share_access_label'] = match ($accessMode) {
        'deny' => '禁止访问',
        'password' => '密码访问',
        default => '允许访问',
    };
    $sceneCount = 0;
    $editorStateRaw = (string) ($projectItem['editor_state'] ?? '');
    if ($editorStateRaw !== '') {
        $decodedState = json_decode($editorStateRaw, true);
        if (is_array($decodedState) && isset($decodedState['scenes']) && is_array($decodedState['scenes'])) {
            $sceneCount = count($decodedState['scenes']);
        }
    }
    $projectItem['_scene_count'] = $sceneCount;
}
unset($projectItem);
$folderMap = [];
foreach ($folders as $f) {
    $folderMap[(int) $f['id']] = $f;
}
$folderId = $folderId !== null && $workbenchTab === 'recycle' && !isset($folderMap[(int) $folderId]) ? null : $folderId;
$currentFolder = $folderId && isset($folderMap[$folderId]) ? $folderMap[$folderId] : null;
$parentFolderId = null;
if ($currentFolder && isset($currentFolder['parent_id']) && $currentFolder['parent_id'] !== null) {
    $parentFolderId = (int) $currentFolder['parent_id'];
}
$folderBreadcrumbs = [];
if ($currentFolder) {
    $cursor = $currentFolder;
    $guard = 0;
    while ($cursor && $guard < 50) {
        $folderBreadcrumbs[] = $cursor;
        $parentId = isset($cursor['parent_id']) && $cursor['parent_id'] !== null ? (int) $cursor['parent_id'] : null;
        if ($parentId === null || !isset($folderMap[$parentId])) {
            break;
        }
        $cursor = $folderMap[$parentId];
        $guard++;
    }
    $folderBreadcrumbs = array_reverse($folderBreadcrumbs);
}

$getFolderPathString = function($fId) use ($folderMap) {
    if ($fId === null || $fId === '') return '根目录';
    $path = [];
    $curr = $folderMap[(int)$fId] ?? null;
    while ($curr) {
        $path[] = $curr['folder_name'];
        $parentId = isset($curr['parent_id']) && $curr['parent_id'] !== null ? (int)$curr['parent_id'] : null;
        $curr = $parentId !== null && isset($folderMap[$parentId]) ? $folderMap[$parentId] : null;
    }
    $path[] = '根目录';
    return implode(' / ', array_reverse($path));
};

$children = [];
if ($workbenchTab === 'recycle') {
    $childrenMap = [];
    foreach ($folders as $f) {
        $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
        $key = $pid === null ? 'root' : (string) $pid;
        $childrenMap[$key][] = $f;
    }
    $targetKey = $folderId === null ? 'root' : (string) $folderId;
    $children = $childrenMap[$targetKey] ?? [];

    if ($folderId === null) {
        $orphans = [];
        foreach ($folders as $f) {
            $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
            if ($pid !== null && !isset($folderMap[$pid])) {
                $orphans[] = $f;
            }
        }
        if ($orphans) {
            $children = array_merge($children, $orphans);
        }
    }

    if ($search !== '') {
        $searchLower = mb_strtolower($search);
        $children = array_values(array_filter($children, static function($f) use ($searchLower) {
            return mb_strpos(mb_strtolower((string) ($f['folder_name'] ?? '')), $searchLower) !== false;
        }));
    }
} elseif ($search !== '') {
    $searchLower = mb_strtolower($search);
    $subtreeIds = [];
    if ($folderId === null) {
        foreach ($folders as $f) {
            $subtreeIds[(int)$f['id']] = true;
        }
    } else {
        $childrenMap = [];
        foreach ($folders as $f) {
            $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
            $key = $pid === null ? 'root' : (string) $pid;
            $childrenMap[$key][] = (int)$f['id'];
        }
        $stack = [$folderId];
        $seen = [];
        while ($stack) {
            $id = array_pop($stack);
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $subtreeIds[$id] = true;
            $key = (string)$id;
            if (isset($childrenMap[$key])) {
                foreach ($childrenMap[$key] as $cid) {
                    $stack[] = $cid;
                }
            }
        }
    }
    foreach ($folders as $f) {
        if ((int)$f['id'] === $folderId) continue;
        if (isset($subtreeIds[(int)$f['id']])) {
            if (mb_strpos(mb_strtolower($f['folder_name']), $searchLower) !== false) {
                $children[] = $f;
            }
        }
    }
} else {
    foreach ($folders as $f) {
        $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
        if ($pid === $folderId) {
            $children[] = $f;
        }
    }
}

usort($children, function($a, $b) use ($sort) {
    switch ($sort) {
        case 'name_asc':
            return strcasecmp($a['folder_name'] ?? '', $b['folder_name'] ?? '');
        case 'name_desc':
            return strcasecmp($b['folder_name'] ?? '', $a['folder_name'] ?? '');
        case 'updated_asc':
            return strcmp($a['updated_at'] ?? '', $b['updated_at'] ?? '');
        case 'created_desc':
            return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
        case 'created_asc':
            return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
        case 'updated_desc':
        default:
            return strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? '');
    }
});

if ($workbenchTab === 'recycle') {
    $projects = array_values(array_filter($projects, function($p) use ($folderId, $folderMap) {
        $pid = $p['folder_id'] !== null ? (int) $p['folder_id'] : null;
        if ($folderId !== null) {
            return $pid === (int) $folderId;
        }
        return $pid === null || !isset($folderMap[$pid]);
    }));
}

$wbBase = $workbenchUrl($projectType);
if ($workbenchTab === 'recycle') {
    $wbBaseRoute = $routeUrl('/workbench');
    $wbBase = $wbBaseRoute . (strpos($wbBaseRoute, '?') === false ? '?' : '&') . 'wb=recycle';
}
$directChildrenFolderNames = [];
foreach ($folders as $f) {
    $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
    if ($pid === $folderId) {
        $directChildrenFolderNames[] = trim((string) ($f['folder_name'] ?? ''));
    }
}
$directChildrenProjectNames = [];
foreach ($projects as $p) {
    $pid = isset($p['folder_id']) && $p['folder_id'] !== null ? (int) $p['folder_id'] : null;
    if ($pid === $folderId) {
        $directChildrenProjectNames[] = trim((string) ($p['file_name'] ?? ''));
    }
}
$panoramaShareTemplateHtml = renderPanoramaProjectSharePanel('__PROJECT_NAME__', '__SHARE_LINK__');
?>
<style>
#panorama-project-root button,
#panorama-project-root a,
#panorama-project-root select,
#panorama-project-root input[type="checkbox"] {
    cursor: pointer;
}
#tw-media-overlay-panorama-project button,
#tw-media-overlay-panorama-project a,
#tw-media-overlay-panorama-project [onclick],
#tw-media-overlay-panorama-project [role="button"],
#media-context-menu-panorama-project button,
#media-context-menu-panorama-project a,
#media-context-menu-panorama-project [onclick],
#media-context-menu-panorama-project [role="button"] {
    cursor: pointer;
}
#tw-media-body-panorama-project .tw-conflict-dialog button,
#tw-media-body-panorama-project .tw-conflict-dialog [onclick] {
    cursor: pointer;
}
#panorama-project-root table tbody tr .action-buttons {
    opacity: 0;
    transition: opacity 0.2s ease;
}
#panorama-project-root table tbody tr:hover .action-buttons {
    opacity: 1;
}
#panorama-project-root .panorama-thumb-meta {
    font-size: clamp(9px, 0.75vw, 10px);
    line-height: 1.2;
}
@media (hover: none) {
    #panorama-project-root table tbody tr .action-buttons {
        opacity: 0;
    }
    #panorama-project-root table tbody tr:active .action-buttons {
        opacity: 1;
    }
}
@media (min-width: 1455px) {
    #panorama-project-root .tw-wide-inline-flex {
        display: inline-flex !important;
    }
    #panorama-project-root .tw-wide-hidden {
        display: none !important;
    }
    #panorama-project-root .tw-wide-mobile-only {
        display: none !important;
    }
    #panorama-project-root .tw-wide-dropdown {
        position: static !important;
        top: auto !important;
        right: auto !important;
        margin-top: 0 !important;
        width: auto !important;
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
        flex-direction: row !important;
    }
}
</style>
<div id="panorama-project-root" data-folder-tree="<?php echo htmlspecialchars((string) json_encode(array_map(static function ($f) {
    return [
        'id' => (int) ($f['id'] ?? 0),
        'parent_id' => isset($f['parent_id']) && $f['parent_id'] !== null ? (int) $f['parent_id'] : null,
        'folder_name' => (string) ($f['folder_name'] ?? ''),
    ];
}, $folders), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>" data-level-name="<?php echo htmlspecialchars((string) json_encode([
    'folders' => $directChildrenFolderNames ?? [],
    'files' => $directChildrenProjectNames ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>" class="h-full flex flex-col min-h-0 select-none">
    <div class="flex items-center gap-1 sm:gap-2 justify-between mb-5 flex-shrink-0">
        <form id="panorama-project-search-form" class="flex items-center gap-1 sm:gap-2 flex-1 min-w-0">
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                </div>
                <input type="text" id="panorama-project-search-input" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" class="pl-8 sm:pl-9 pr-2 sm:pr-4 h-9 sm:h-10 border border-gray-300 rounded-lg text-base sm:text-sm w-full focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="搜索项目">
            </div>
            <button type="submit" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap">搜索</button>
        </form>
        <div class="flex items-center gap-1 sm:gap-2 flex-shrink-0 min-w-fit">
            <div class="hidden tw-wide-inline-flex items-center rounded-lg border border-gray-300 overflow-hidden shadow-sm bg-white">
                <button type="button" class="w-10 h-9 inline-flex items-center justify-center cursor-pointer transition-colors <?php echo $viewMode === 'list' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" title="列表模式" onclick="switchPanoramaProjectView('list')">
                    <i class="fa-solid fa-list"></i>
                </button>
                <button type="button" class="w-10 h-9 inline-flex items-center justify-center cursor-pointer border-l border-gray-300 transition-colors <?php echo $viewMode === 'thumb' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" title="缩略图模式" onclick="switchPanoramaProjectView('thumb')">
                    <i class="fa-solid fa-th-large"></i>
                </button>
            </div>
            <?php if ($workbenchTab !== 'recycle'): ?>
            <div class="hidden tw-wide-inline-flex items-center gap-2">
                <label for="panorama-project-sort" class="text-sm text-gray-600 hidden sm:inline-block">排序:</label>
                <select id="panorama-project-sort" class="px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm cursor-pointer focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyPanoramaProjectSort(this.value)">
                    <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                    <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                    <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                    <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                </select>
            </div>
            <?php endif; ?>
            <div class="relative">
                <button type="button" class="tw-wide-hidden tw-media-dropdown-trigger px-2.5 sm:px-3.5 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap" onclick="togglePanoramaProjectDropdown(this, event)">
                    <i class="fa-solid fa-ellipsis-vertical mr-0.5 sm:mr-1"></i>更多操作
                </button>
                <div class="tw-media-dropdown tw-wide-dropdown hidden absolute right-0 top-full mt-1 w-fit bg-white rounded-lg shadow-xl border border-gray-100 py-1 z-50 flex flex-col" onclick="if(window.innerWidth < 1455){var t=event&&event.target;if(t&&t.closest&&t.closest('.tw-dropdown-keep-open')){return;}var menu=this;setTimeout(function(){menu.classList.add('hidden');},0)}">
                    <div class="tw-wide-mobile-only px-3 py-2 border-b border-gray-100 space-y-2">
                        <div class="text-xs text-gray-500">视图</div>
                        <div class="inline-flex items-center rounded-lg border border-gray-300 overflow-hidden shadow-sm bg-white">
                            <button type="button" class="w-16 h-8 inline-flex items-center justify-center text-xs cursor-pointer transition-colors <?php echo $viewMode === 'list' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" onclick="switchPanoramaProjectView('list')">列表</button>
                            <button type="button" class="w-16 h-8 inline-flex items-center justify-center text-xs cursor-pointer border-l border-gray-300 transition-colors <?php echo $viewMode === 'thumb' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" onclick="switchPanoramaProjectView('thumb')">缩略图</button>
                        </div>
                        <?php if ($workbenchTab !== 'recycle'): ?>
                        <div class="text-xs text-gray-500">排序</div>
                        <select class="tw-dropdown-keep-open w-full px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm cursor-pointer focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyPanoramaProjectSort(this.value)">
                            <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                            <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                            <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                            <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                            <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                            <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                        </select>
                        <?php endif; ?>
                    </div>
                    <button id="panorama-project-select-all-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="selectAllPanoramaProjectList()"><i id="panorama-project-select-all-icon" class="fa-regular fa-square-check mr-1 text-gray-400"></i><span id="panorama-project-select-all-text">全选</span></button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="invertPanoramaProjectList()"><i class="fa-solid fa-arrow-right-arrow-left mr-1 text-gray-400"></i>反选</button>
                    <?php if ($workbenchTab !== 'recycle'): ?>
                    <button id="panorama-project-copy-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="copyPanoramaProjectItems()" disabled><i class="fa-solid fa-copy mr-1 text-gray-400"></i>复制</button>
                    <button id="panorama-project-cut-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="cutPanoramaProjectItems()" disabled><i class="fa-solid fa-scissors mr-1 text-gray-400"></i>剪切</button>
                    <button id="panorama-project-paste-btn" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="pastePanoramaProjectItems()" disabled><i class="fa-solid fa-paste mr-1 text-gray-400"></i><span class="relative inline-block pr-2">粘贴<span id="panorama-project-paste-dot" class="absolute -top-1 right-0 w-2.5 h-2.5 bg-red-500 rounded-full hidden"></span></span></button>
                    <button id="panorama-project-clear-clipboard-btn" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="clearPanoramaProjectClipboard()"><i class="fa-solid fa-eraser mr-1 text-gray-400"></i>清空剪贴板</button>
                    <?php endif; ?>
                    <button id="panorama-project-batch-delete-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:border-red-200 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed min-[1455px]:disabled:hover:bg-white min-[1455px]:disabled:active:scale-100" onclick="runPanoramaProjectBatchDelete()" disabled><i class="fa-solid fa-trash mr-1"></i><?php echo $workbenchTab === 'recycle' ? '批量彻底删除' : '批量删除'; ?></button>
                    <?php if ($workbenchTab === 'recycle'): ?>
                    <button id="panorama-project-empty-recycle-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:border-red-200 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed min-[1455px]:disabled:hover:bg-white min-[1455px]:disabled:active:scale-100" onclick="emptyPanoramaProjectRecycleBin()" <?php echo (empty($folders) && empty($projects)) ? 'disabled' : ''; ?>><i class="fa-solid fa-dumpster mr-1"></i>清空回收站</button>
                    <?php else: ?>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="openPanoramaProjectFolderModal()"><i class="fa-solid fa-folder-plus mr-1 text-gray-400"></i>新建文件夹</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($workbenchTab !== 'recycle'): ?>
            <button type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-primary text-white rounded-lg text-sm hover:bg-primary/90 hover:shadow-md active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap" onclick="createPanoramaProject()"><i class="fa-solid fa-plus mr-0.5 sm:mr-1"></i>创建全景项目</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="mb-4 text-sm text-gray-600 flex items-center gap-2 bg-gray-50/50 px-4 py-2.5 rounded-lg border border-gray-100 flex-shrink-0 <?php echo $workbenchTab === 'recycle' ? 'hidden' : ''; ?>">
        <i class="fa-solid fa-home text-gray-400"></i>
        <a href="<?php echo htmlspecialchars($wbBase . '&view=' . rawurlencode($viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $folderId === null ? 'text-primary font-medium' : 'text-gray-500 hover:text-primary transition-colors'; ?>">根目录</a>
        <?php if ($folderBreadcrumbs): ?>
            <?php foreach ($folderBreadcrumbs as $index => $crumb): ?>
                <span class="text-gray-400">/</span>
                <?php if ($index === count($folderBreadcrumbs) - 1): ?>
                    <span class="text-primary font-medium"><?php echo htmlspecialchars((string) $crumb['folder_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($wbBase . '&folder=' . rawurlencode((string) $crumb['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="text-gray-500 hover:text-primary transition-colors"><?php echo htmlspecialchars((string) $crumb['folder_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form id="panorama-project-batch-form" class="flex-1 min-h-0 flex flex-col overflow-visible">
        <?php if ($viewMode === 'thumb'): ?>
            <div class="grid gap-3 overflow-y-auto p-1 pb-4 content-start flex-1 min-h-0" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">
                <?php if ($search !== ''): ?>
                    <a href="<?php echo htmlspecialchars($wbBase . ($folderId !== null ? '&folder=' . rawurlencode((string)$folderId) : '') . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="group bg-white border border-dashed border-gray-300 rounded-xl p-2 hover:border-primary hover:shadow-md transition-all cursor-pointer relative flex flex-col">
                        <!-- 占位撑开高度，与其它卡片保持一致 -->
                        <div class="relative mb-2 invisible pointer-events-none">
                            <div class="aspect-square"></div>
                        </div>
                        <div class="min-h-[2rem] px-1 invisible pointer-events-none"></div>
                        <!-- 绝对居中的实际内容 -->
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-transparent border border-gray-200 flex items-center justify-center mb-2 group-hover:border-primary/50 group-hover:bg-primary/5 transition-all">
                                <i class="fa-solid fa-reply text-gray-400 text-xl group-hover:text-primary transition-colors"></i>
                            </div>
                            <div class="text-sm font-medium text-gray-600 group-hover:text-primary transition-colors">退出搜索</div>
                        </div>
                    </a>
                <?php elseif ($folderId !== null): ?>
                    <?php
                        $upUrl = $wbBase . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode);
                        if ($parentFolderId !== null) {
                            $upUrl .= '&folder=' . rawurlencode((string) $parentFolderId);
                        }
                    ?>
                    <a href="<?php echo htmlspecialchars($upUrl, ENT_QUOTES, 'UTF-8'); ?>" class="group bg-white border border-dashed border-gray-300 rounded-xl p-2 hover:border-primary hover:shadow-md transition-all cursor-pointer relative flex flex-col">
                        <!-- 占位撑开高度，与其它卡片保持一致 -->
                        <div class="relative mb-2 invisible pointer-events-none">
                            <div class="aspect-square"></div>
                        </div>
                        <div class="min-h-[2rem] px-1 invisible pointer-events-none"></div>
                        <!-- 绝对居中的实际内容 -->
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-transparent border border-gray-200 flex items-center justify-center mb-2 group-hover:border-primary/50 group-hover:bg-primary/5 transition-all">
                                <i class="fa-solid fa-arrow-up text-gray-400 text-xl group-hover:text-primary transition-colors"></i>
                            </div>
                            <div class="text-sm font-medium text-gray-600 group-hover:text-primary transition-colors">返回上一层</div>
                        </div>
                    </a>
                <?php endif; ?>
                <?php foreach ($children as $folder): ?>
                    <?php $folderUrl = $wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode); ?>
                    <div class="group bg-white border border-gray-200 rounded-xl p-2 relative hover:border-amber-300 hover:shadow-md transition-all flex flex-col">
                        <label class="absolute top-3 left-3 z-20 bg-white/90 backdrop-blur rounded p-0.5 shadow-sm opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity cursor-pointer">
                            <input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folder['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($folder['parent_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 w-4 h-4 block cursor-pointer" onclick="event.stopPropagation()">
                        </label>
                        <a href="<?php echo htmlspecialchars($folderUrl, ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="flex-1 min-h-0 flex flex-col p-0">
                            <div class="relative mb-2">
                                <div class="aspect-square bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">
                                    <i class="fa-solid fa-folder text-6xl text-amber-400 group-hover:scale-110 transition-transform duration-300"></i>
                                </div>
                            </div>
                            <div class="min-h-[2rem] px-1">
                                <div class="text-xs font-medium text-gray-700 truncate w-full text-center" title="<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if ($search !== ''): ?>
                                <div class="panorama-thumb-meta text-gray-400 truncate w-full text-center mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                            </div>
                        </a>
                        <div class="absolute right-2 bottom-2 z-20 inline-flex items-center gap-1.5 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity">
                            <?php if ($workbenchTab === 'recycle'): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="还原" onclick='restorePanoramaProjectFolder(<?php echo (int) $folder["id"]; ?>, <?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-rotate-left"></i></button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-red-500 border border-red-100 hover:bg-red-50 transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="彻底删除" onclick='deletePanoramaProjectFolder(<?php echo (int) $folder["id"]; ?>, <?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash"></i></button>
                            <?php else: ?>
                            <div class="hidden min-[1100px]:inline-flex items-center gap-1.5">
                                <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="重命名" onclick="renamePanoramaProjectFolder(<?php echo (int) $folder['id']; ?>, '<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil"></i></button>
                                <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-red-500 border border-red-100 hover:bg-red-50 transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="删除" onclick='deletePanoramaProjectFolder(<?php echo (int) $folder["id"]; ?>, <?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash"></i></button>
                            </div>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" onclick="openPanoramaProjectItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($projects as $project): ?>
                    <div class="group bg-white border border-gray-200 rounded-xl p-2 relative hover:border-primary/50 hover:shadow-md transition-all flex flex-col" data-project-id="<?php echo (int) $project['id']; ?>" data-project-name="<?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?>" data-community-visible="<?php echo (int) ($project['community_visible'] ?? 1); ?>">
                        <label class="absolute top-3 left-3 z-20 bg-white/90 backdrop-blur rounded p-0.5 shadow-sm opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity cursor-pointer">
                            <input type="checkbox" name="selected_ids[]" value="<?php echo (int) $project['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($project['folder_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 w-4 h-4 block cursor-pointer" onclick="event.stopPropagation()">
                        </label>
                        <div class="relative mb-2 cursor-pointer" onclick="viewPanoramaProject(<?php echo (int) $project['id']; ?>)">
                            <div class="aspect-square bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">
                            <?php if (!empty($project['thumb_path'])): ?>
                                <img src="<?php echo htmlspecialchars((string) $project['thumb_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $project['updated_at']); ?>" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-500" alt="" draggable="false">
                            <?php else: ?>
                                <div class="text-center p-2 w-full flex flex-col items-center justify-center h-full">
                                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mb-2"><i class="fa-solid fa-globe text-2xl text-blue-500"></i></div>
                                </div>
                            <?php endif; ?>
                            </div>
                        </div>
                        <div class="min-h-[2rem] px-1">
                            <div class="text-xs font-medium text-gray-700 truncate" title="<?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="panorama-thumb-meta text-gray-500 flex items-center justify-between gap-2 mt-0.5" title="<?php echo htmlspecialchars('访客: ' . (string) ($project['_share_access_label'] ?? '允许访问') . ' 场景: ' . (string) ((int) ($project['_scene_count'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="text-left whitespace-nowrap">访客: <?php echo htmlspecialchars((string) ($project['_share_access_label'] ?? '允许访问'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="shrink-0 text-right">场景: <?php echo (int) ($project['_scene_count'] ?? 0); ?></span>
                            </div>
                        </div>
                        <div class="absolute right-2 bottom-2 z-20 inline-flex items-center gap-1.5 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity">
                            <?php if ($workbenchTab === 'recycle'): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="查看" onclick="viewPanoramaProject(<?php echo (int) $project['id']; ?>)"><i class="fa-solid fa-eye"></i></button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="还原" onclick='restorePanoramaProjectFile(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-rotate-left"></i></button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-red-500 border border-red-100 hover:bg-red-50 transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="彻底删除" onclick='deletePanoramaProjectFile(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash"></i></button>
                            <?php else: ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="查看" onclick="viewPanoramaProject(<?php echo (int) $project['id']; ?>)"><i class="fa-solid fa-eye"></i></button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="编辑" onclick="editPanoramaProject(<?php echo (int) $project['id']; ?>)"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="分享" onclick='openPanoramaProjectShareModal(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-share-nodes"></i></button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" onclick="openPanoramaProjectItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                            <?php endif; ?>
                        </div>
                        <?php if ($search !== ''): ?>
                        <div class="panorama-thumb-meta text-gray-400 truncate px-1 mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($project['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($getFolderPathString($project['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($children) && empty($projects) && $search !== ''): ?>
                    <div class="col-span-full flex flex-col items-center justify-center py-20 text-gray-400" style="grid-column: 1 / -1;">
                        <i class="fa-solid fa-magnifying-glass text-4xl mb-4 opacity-50"></i>
                        <p class="text-sm">无搜索结果</p>
                    </div>
                <?php elseif (empty($children) && empty($projects)): ?>
                    <div class="col-span-full flex flex-col items-center justify-center py-20 text-gray-400" style="grid-column: 1 / -1;">
                        <?php if ($workbenchTab === 'recycle'): ?>
                        <i class="fa-solid fa-dumpster text-4xl mb-4 opacity-50"></i>
                        <p class="text-sm">回收站为空</p>
                        <?php else: ?>
                        <i class="fa-solid fa-folder-open text-4xl mb-4 opacity-50"></i>
                        <p class="text-sm">此文件夹为空</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm bg-white flex-1 flex flex-col min-h-0">
                <div class="overflow-x-auto overflow-y-auto flex-1 bg-white">
                    <table class="w-full text-sm text-left table-fixed">
                        <thead class="bg-gray-50 text-gray-500 font-medium border-b border-gray-200 sticky top-0 z-10" onclick="window.clearPanoramaProjectSelection();">
                        <tr>
                            <th class="px-4 py-2.5 w-12 text-center" onclick="event.stopPropagation();"><input type="checkbox" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer" onclick="togglePanoramaProjectAll(this,'panorama-project-batch-form')"></th>
                            <th class="px-4 py-2.5 w-full">名称</th>
                            <th class="px-4 py-2.5 w-24 whitespace-nowrap hidden min-[1100px]:table-cell">类型</th>
                            <th class="px-4 py-2.5 w-44 whitespace-nowrap hidden min-[1100px]:table-cell">更新时间</th>
                            <th class="px-4 py-2.5 w-20 min-[1100px]:w-[340px] text-right whitespace-nowrap">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php if ($search !== ''): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-4 py-2.5 w-12 text-center"></td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-3 w-full">
                                    <div class="w-10 h-10 rounded-md bg-gray-50 border border-gray-200 flex items-center justify-center flex-shrink-0">
                                        <i class="fa-solid fa-reply text-gray-400 text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <a href="<?php echo htmlspecialchars($wbBase . ($folderId !== null ? '&folder=' . rawurlencode((string)$folderId) : '') . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="truncate font-medium text-gray-700 hover:text-primary transition-colors cursor-pointer whitespace-nowrap" title="退出搜索">退出搜索</a>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-gray-400 whitespace-nowrap hidden min-[1100px]:table-cell">-</td>
                            <td class="px-4 py-2.5 text-gray-400 whitespace-nowrap hidden min-[1100px]:table-cell">-</td>
                            <td class="px-4 py-2.5 w-20 text-gray-400 text-right whitespace-nowrap">-</td>
                        </tr>
                    <?php elseif ($folderId !== null): ?>
                            <?php
                                $upUrl = $wbBase . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode);
                                if ($parentFolderId !== null) {
                                    $upUrl .= '&folder=' . rawurlencode((string) $parentFolderId);
                                }
                            ?>
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="px-4 py-2.5 text-center"></td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-3 w-full">
                                        <div class="w-10 h-10 rounded-md bg-gray-50 border border-gray-200 flex items-center justify-center flex-shrink-0">
                                            <i class="fa-solid fa-arrow-up text-gray-400 text-xl"></i>
                                        </div>
                                        <a href="<?php echo htmlspecialchars($upUrl, ENT_QUOTES, 'UTF-8'); ?>" class="truncate font-medium text-gray-700 hover:text-primary transition-colors cursor-pointer" title="返回上一层">返回上一层</a>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-gray-400 whitespace-nowrap hidden min-[1100px]:table-cell">-</td>
                                <td class="px-4 py-2.5 text-gray-400 whitespace-nowrap hidden min-[1100px]:table-cell">-</td>
                                <td class="px-4 py-2.5 w-20 text-gray-400 text-right whitespace-nowrap">-</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($children as $folder): ?>
                            <?php $folderUrl = $wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode); ?>
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="px-4 py-2.5 text-center"><input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folder['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($folder['parent_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer"></td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-3 w-full">
                                        <a href="<?php echo htmlspecialchars($folderUrl, ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="w-10 h-10 rounded-md bg-amber-50 border border-amber-100 flex items-center justify-center flex-shrink-0">
                                            <i class="fa-solid fa-folder text-amber-400 text-xl"></i>
                                        </a>
                                        <div class="flex flex-col min-w-0 flex-1">
                                            <a href="<?php echo htmlspecialchars($folderUrl, ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="truncate font-medium text-gray-800 hover:text-primary transition-colors cursor-pointer" title="<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                            <?php if ($search !== ''): ?>
                                            <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endif; ?>
                                            <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5 text-left">
                                                <div>类型: 文件夹</div>
                                                <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $folder['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell">文件夹</td>
                                <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $folder['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="action-buttons hidden min-[1100px]:flex items-center gap-1.5 flex-nowrap whitespace-nowrap justify-end">
                                        <?php if ($workbenchTab === 'recycle'): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='restorePanoramaProjectFolder(<?php echo (int) $folder["id"]; ?>, <?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-rotate-left mr-1"></i>还原</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deletePanoramaProjectFolder(<?php echo (int) $folder["id"]; ?>, <?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>彻底删除</button>
                                        <?php else: ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="renamePanoramaProjectFolder(<?php echo (int) $folder['id']; ?>, '<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deletePanoramaProjectFolder(<?php echo (int) $folder["id"]; ?>, <?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-[1100px]:hidden relative inline-block text-left">
                                        <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openPanoramaProjectItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($projects as $project): ?>
                            <tr class="hover:bg-blue-50/30 transition-colors" data-project-id="<?php echo (int) $project['id']; ?>" data-project-name="<?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?>" data-community-visible="<?php echo (int) ($project['community_visible'] ?? 1); ?>">
                                <td class="px-4 py-2.5 text-center"><input type="checkbox" name="selected_ids[]" value="<?php echo (int) $project['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($project['folder_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer"></td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-3 w-full">
                                        <?php if (!empty($project['thumb_path'])): ?>
                                            <div class="w-10 h-10 rounded-md overflow-hidden bg-gray-100 border border-gray-200 flex-shrink-0 cursor-pointer" onclick="viewPanoramaProject(<?php echo (int) $project['id']; ?>)"><img src="<?php echo htmlspecialchars((string) $project['thumb_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $project['updated_at']); ?>" class="w-full h-full object-contain" alt="" draggable="false"></div>
                                        <?php else: ?>
                                            <div class="w-10 h-10 rounded-md bg-gray-50 border border-gray-200 flex items-center justify-center flex-shrink-0"><i class="fa-solid fa-globe text-gray-400 text-xl"></i></div>
                                        <?php endif; ?>
                                        <div class="flex flex-col min-w-0 flex-1">
                                            <span class="truncate font-medium text-gray-800" title="<?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <div class="text-[11px] text-gray-500 truncate mt-0.5" title="<?php echo htmlspecialchars('访客: ' . (string) ($project['_share_access_label'] ?? '允许访问') . '  场景: ' . (string) ((int) ($project['_scene_count'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?>">访客: <?php echo htmlspecialchars((string) ($project['_share_access_label'] ?? '允许访问'), ENT_QUOTES, 'UTF-8'); ?>&nbsp; 场景: <?php echo (int) ($project['_scene_count'] ?? 0); ?></div>
                                            <?php if ($search !== ''): ?>
                                            <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($project['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($project['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endif; ?>
                                            <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5 text-left">
                                                <div>类型: 全景项目</div>
                                                <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $project['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell">全景项目</td>
                                <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $project['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="action-buttons hidden min-[1100px]:flex items-center gap-1.5 flex-nowrap whitespace-nowrap justify-end">
                                        <?php if ($workbenchTab === 'recycle'): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="viewPanoramaProject(<?php echo (int) $project['id']; ?>)"><i class="fa-solid fa-eye mr-1"></i>查看</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='restorePanoramaProjectFile(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-rotate-left mr-1"></i>还原</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deletePanoramaProjectFile(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>彻底删除</button>
                                        <?php else: ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="viewPanoramaProject(<?php echo (int) $project['id']; ?>)"><i class="fa-solid fa-eye mr-1"></i>查看</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="editPanoramaProject(<?php echo (int) $project['id']; ?>)"><i class="fa-solid fa-pen-to-square mr-1"></i>编辑</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='openPanoramaProjectShareModal(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-share-nodes mr-1"></i>分享</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="renamePanoramaProjectFile(<?php echo (int) $project['id']; ?>, '<?php echo htmlspecialchars((string) $project['file_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deletePanoramaProjectFile(<?php echo (int) $project["id"]; ?>, <?php echo json_encode((string) ($project["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-[1100px]:hidden relative inline-block text-left">
                                        <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openPanoramaProjectItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php if (empty($children) && empty($projects) && $search !== ''): ?>
                        <tr>
                            <td colspan="5">
                                <div class="flex flex-col items-center justify-center py-20 text-gray-400">
                                    <i class="fa-solid fa-magnifying-glass text-4xl mb-4 opacity-50"></i>
                                    <p class="text-sm">无搜索结果</p>
                                </div>
                            </td>
                        </tr>
                    <?php elseif (empty($children) && empty($projects)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="flex flex-col items-center justify-center py-20 text-gray-400">
                                    <?php if ($workbenchTab === 'recycle'): ?>
                                    <i class="fa-solid fa-dumpster text-4xl mb-4 opacity-50"></i>
                                    <p class="text-sm">回收站为空</p>
                                    <?php else: ?>
                                    <i class="fa-solid fa-folder-open text-4xl mb-4 opacity-50"></i>
                                    <p class="text-sm">此文件夹为空</p>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        <?php endif; ?>
    </form>
</div>

<div id="tw-media-overlay-panorama-project" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 200;">
    <div id="tw-media-panel-panorama-project" class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-semibold text-gray-800" id="tw-media-title-panorama-project">操作</h3>
            <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition-colors" onclick="closePanoramaProjectModal()"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="px-6 py-5 text-sm text-gray-700" id="tw-media-body-panorama-project"></div>
    </div>
</div>

<div id="media-context-menu-panorama-project" class="hidden fixed bg-white rounded-lg shadow-xl border border-gray-100 py-1 w-fit" style="z-index: 150;">
    <div id="media-context-menu-folder-panorama-project" class="hidden flex flex-col">
        <?php if ($workbenchTab !== 'recycle'): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-folder-open fa-fw mr-2 text-gray-400"></i>打开</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
        <?php else: ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="restore"><i class="fa-solid fa-rotate-left fa-fw mr-2 text-gray-400"></i>还原</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>彻底删除</button>
        <?php endif; ?>
    </div>
    <div id="media-context-menu-file-panorama-project" class="hidden flex flex-col">
        <?php if ($workbenchTab !== 'recycle'): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="toggle-community"><i class="fa-solid fa-eye-slash fa-fw mr-2 text-gray-400" data-community-icon></i><span data-community-text>关闭社区展示</span></button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-eye fa-fw mr-2 text-gray-400"></i>查看</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="edit"><i class="fa-solid fa-pen-to-square fa-fw mr-2 text-gray-400"></i>编辑</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="share"><i class="fa-solid fa-share-nodes fa-fw mr-2 text-gray-400"></i>分享</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
        <?php else: ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-eye fa-fw mr-2 text-gray-400"></i>查看</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="restore"><i class="fa-solid fa-rotate-left fa-fw mr-2 text-gray-400"></i>还原</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>彻底删除</button>
        <?php endif; ?>
    </div>
    <div id="media-context-menu-multiple-panorama-project" class="hidden flex flex-col">
        <?php if ($workbenchTab !== 'recycle'): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
        <?php else: ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="restore"><i class="fa-solid fa-rotate-left fa-fw mr-2 text-gray-400"></i>还原</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>彻底删除</button>
        <?php endif; ?>
    </div>
    <div id="media-context-menu-empty-panorama-project" class="hidden flex flex-col">
        <?php if ($workbenchTab !== 'recycle'): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="new-folder"><i class="fa-solid fa-folder-plus fa-fw mr-2 text-gray-400"></i>新建文件夹</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-primary font-medium text-sm cursor-pointer whitespace-nowrap" data-action="create-project"><i class="fa-solid fa-plus fa-fw mr-2"></i>创建全景项目</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="paste"><i class="fa-solid fa-paste fa-fw mr-2 text-gray-400"></i>粘贴</button>
        <?php endif; ?>
    </div>
</div>

<script>
window.togglePanoramaProjectDropdown = function(btn, evt) {
    var e = evt || window.event;
    if (e && typeof e.stopPropagation === 'function') {
        e.stopPropagation();
    }
    var menu = btn.nextElementSibling;
    var isHidden = menu.classList.contains('hidden');
    if (typeof hidePanoramaProjectContextMenu === 'function') {
        hidePanoramaProjectContextMenu();
    }
    document.querySelectorAll('[data-dropdown-root]').forEach(function(root) {
        var trigger = root.querySelector('[data-dropdown-trigger]');
        var panel = root.querySelector('[data-dropdown-panel]');
        if (trigger && panel) {
            trigger.setAttribute('aria-expanded', 'false');
            if (panel.getAttribute('data-mobile-inline') === '1') {
                panel.classList.add('hidden');
            } else {
                panel.classList.add('opacity-0', 'invisible', 'pointer-events-none');
                panel.classList.remove('opacity-100', 'visible', 'pointer-events-auto');
            }
        }
    });
    document.querySelectorAll('.tw-media-dropdown').forEach(function(el) {
        if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
            el.classList.add('hidden');
        }
    });
    if (isHidden) {
        menu.classList.remove('top-full', 'bottom-full', 'mt-1', 'mb-1');
        var rect = btn.getBoundingClientRect();
        var spaceBelow = window.innerHeight - rect.bottom;
        if (spaceBelow < 300) {
            menu.classList.add('bottom-full', 'mb-1');
        } else {
            menu.classList.add('top-full', 'mt-1');
        }
        menu.classList.remove('hidden');
    }
};
document.addEventListener('click', function(e) {
    if (e.target.closest('.tw-media-dropdown') || e.target.closest('.tw-media-dropdown-trigger')) return;
    document.querySelectorAll('.tw-media-dropdown').forEach(function(el) {
        if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
            el.classList.add('hidden');
        }
    });
});

if (!window.panoramaProjectPageState) window.panoramaProjectPageState = {
    folder: <?php echo $folderId === null ? 'null' : (int) $folderId; ?>,
    search: <?php echo json_encode($search, JSON_UNESCAPED_UNICODE); ?>,
    sort: <?php echo json_encode($sort, JSON_UNESCAPED_UNICODE); ?>,
    view: <?php echo json_encode($viewMode, JSON_UNESCAPED_UNICODE); ?>
};
window.panoramaProjectIsRecycleTab = <?php echo $workbenchTab === 'recycle' ? 'true' : 'false'; ?>;
if (!window.panoramaProjectFolderTreeData) window.panoramaProjectFolderTreeData = {};
var panoramaProjectRootEl = document.getElementById('panorama-project-root');
var panoramaProjectFolderTreeJson = panoramaProjectRootEl ? panoramaProjectRootEl.getAttribute('data-folder-tree') : '[]';
try {
    window.panoramaProjectFolderTreeData = JSON.parse(panoramaProjectFolderTreeJson || '[]');
} catch (e) {
    window.panoramaProjectFolderTreeData = [];
}
if (!window.panoramaProjectLevelNameData) window.panoramaProjectLevelNameData = {};
var panoramaProjectLevelNameJson = panoramaProjectRootEl ? panoramaProjectRootEl.getAttribute('data-level-name') : '{"folders":[],"files":[]}';
try {
    window.panoramaProjectLevelNameData = JSON.parse(panoramaProjectLevelNameJson || '{"folders":[],"files":[]}');
} catch (e) {
    window.panoramaProjectLevelNameData = { folders: [], files: [] };
}

window.panoramaProjectShowHint = function(message) {
    if (window.showTwModal) window.showTwModal({ type: 'error', title: '提示', message: message || '操作失败' });
};
window.panoramaProjectNormalizeName = function(name) {
    return String(name || '').trim();
};
window.panoramaProjectHasFolderName = function(name, excludeName) {
    var n = window.panoramaProjectNormalizeName(name);
    if (!n) return false;
    var ex = window.panoramaProjectNormalizeName(excludeName);
    var level = window.panoramaProjectLevelNameData || { folders: [] };
    var list = Array.isArray(level.folders) ? level.folders : [];
    for (var i = 0; i < list.length; i++) {
        var cur = window.panoramaProjectNormalizeName(list[i]);
        if (!cur) continue;
        if (cur === n && (ex === '' || cur !== ex)) return true;
    }
    return false;
};
window.panoramaProjectHasFileName = function(name, excludeName) {
    var n = window.panoramaProjectNormalizeName(name);
    if (!n) return false;
    var ex = window.panoramaProjectNormalizeName(excludeName);
    var level = window.panoramaProjectLevelNameData || { files: [] };
    var list = Array.isArray(level.files) ? level.files : [];
    for (var i = 0; i < list.length; i++) {
        var cur = window.panoramaProjectNormalizeName(list[i]);
        if (!cur) continue;
        if (cur === n && (ex === '' || cur !== ex)) return true;
    }
    return false;
};
window.panoramaProjectIsFolderDescendant = function(childFolderId, parentFolderId) {
    if (!childFolderId || !parentFolderId) return false;
    var folderTree = window.panoramaProjectFolderTreeData || [];
    var folderMap = {};
    folderTree.forEach(function(folder) {
        folderMap[folder.id] = folder;
    });
    var currentId = childFolderId;
    while (currentId) {
        var folder = folderMap[currentId];
        if (!folder) break;
        if (folder.parent_id === parentFolderId) {
            return true;
        }
        currentId = folder.parent_id;
    }
    return false;
};

window.panoramaProjectBuildUrl = function() {
    var state = window.panoramaProjectPageState;
    var url = new URL(window.location.href);
    url.searchParams.set('route', 'workbench');
    url.searchParams.set('wb', '<?php echo $workbenchTab; ?>');
    if (state.folder === null || state.folder === '' || typeof state.folder === 'undefined') url.searchParams.delete('folder'); else url.searchParams.set('folder', String(state.folder));
    if (state.search) url.searchParams.set('search', state.search); else url.searchParams.delete('search');
    if (state.sort) url.searchParams.set('sort', state.sort); else url.searchParams.delete('sort');
    if (state.view) url.searchParams.set('view', state.view); else url.searchParams.delete('view');
    return url;
};
window.refreshPanoramaProjectRoot = function(pushState) {
    var url = window.panoramaProjectBuildUrl();
    fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function(r){ return r.text(); }).then(function(html){
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var next = doc.getElementById('panorama-project-root');
        var cur = document.getElementById('panorama-project-root');
        if (next && cur) {
            cur.outerHTML = next.outerHTML;
        }
        if (typeof window.syncWorkbenchStorageUsageFromDoc === 'function') {
            window.syncWorkbenchStorageUsageFromDoc(doc);
        }
        if (pushState) window.history.replaceState({}, '', url.toString());
        window.initPanoramaProjectPage();
    });
};
window.panoramaProjectAjaxAction = function(formData) {
    var url = new URL(window.location.href);
    url.searchParams.set('route', 'workbench');
    url.searchParams.set('wb', '<?php echo $workbenchTab; ?>');
    if (!formData.has('is_ajax')) {
        formData.append('is_ajax', '1');
    }
    if (window.__csrfToken && !formData.has('csrf_token')) {
        formData.append('csrf_token', window.__csrfToken);
    }
    return fetch(url.toString(), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': window.__csrfToken || ''
        },
        body: formData
    }).then(function(r){
        return r.text().then(function(text) {
            var data = null;
            try {
                data = text ? JSON.parse(text) : {};
            } catch (e) {
                var snippet = String(text || '').replace(/\s+/g, ' ').trim();
                var detail = 'HTTP ' + r.status + (r.redirected ? '，发生了跳转' : '');
                throw new Error(snippet ? ('服务器返回异常（' + detail + '）：' + snippet.slice(0, 120)) : ('服务器返回了非 JSON 响应（' + detail + '）'));
            }
            if (!r.ok) {
                throw new Error((data && data.message) || '操作失败');
            }
            return data;
        });
    });
};
window.openPanoramaProjectModal = function(title, html, options) {
    var overlay = document.getElementById('tw-media-overlay-panorama-project');
    var panel = document.getElementById('tw-media-panel-panorama-project');
    var titleEl = document.getElementById('tw-media-title-panorama-project');
    var body = document.getElementById('tw-media-body-panorama-project');
    if (!overlay || !panel || !titleEl || !body) return;
    var closeOnBackdrop = !!(options && options.closeOnBackdrop);
    var maxWidth = options && options.maxWidth ? String(options.maxWidth) : '';
    overlay.setAttribute('data-close-on-backdrop', closeOnBackdrop ? '1' : '0');
    if (!overlay.hasAttribute('data-backdrop-bound')) {
        overlay.setAttribute('data-backdrop-bound', '1');
        overlay.addEventListener('click', function(e) {
            if (e.target !== overlay) return;
            if ((overlay.getAttribute('data-close-on-backdrop') || '0') !== '1') return;
            window.closePanoramaProjectModal();
        });
    }
    titleEl.textContent = title;
    body.innerHTML = html;
    panel.style.maxWidth = maxWidth || '';
    overlay.classList.remove('hidden');
    void overlay.offsetWidth;
    overlay.classList.remove('opacity-0');
    panel.classList.remove('scale-95', 'opacity-0');
    panel.classList.add('scale-100', 'opacity-100');
};
window.closePanoramaProjectModal = function() {
    var overlay = document.getElementById('tw-media-overlay-panorama-project');
    var panel = document.getElementById('tw-media-panel-panorama-project');
    if (!overlay || !panel) return;
    overlay.classList.add('opacity-0');
    panel.style.maxWidth = '';
    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');
    setTimeout(function(){ overlay.classList.add('hidden'); }, 200);
};
window.openPanoramaProjectFolderModal = function() {
    var html = `
        <div class="space-y-5">
            <input id="tw-folder-name-panorama-project" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="请输入文件夹名称">
            <div class="flex justify-end gap-3">
                <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium" onclick="closePanoramaProjectModal()">取消</button>
                <button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium" onclick="submitPanoramaProjectCreateFolder()">确认</button>
            </div>
        </div>
    `;
    openPanoramaProjectModal('新建文件夹', html);
    setTimeout(function() {
        var input = document.getElementById('tw-folder-name-panorama-project');
        if (input) input.focus();
    }, 50);
};
window.submitPanoramaProjectCreateFolder = function() {
    var state = window.panoramaProjectPageState;
    var input = document.getElementById('tw-folder-name-panorama-project');
    if (!input || !input.value.trim()) return;
    var folderName = input.value.trim();
    if (window.panoramaProjectHasFolderName(folderName, '')) {
        window.panoramaProjectShowHint('同一层级下文件夹名称不可重复');
        return;
    }
    var fd = new FormData();
    fd.append('action', 'create_folder');
    fd.append('folder_name', folderName);
    fd.append('type', 'panorama');
    if (state.folder !== null) fd.append('folder_id', String(state.folder));
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            closePanoramaProjectModal();
            refreshPanoramaProjectRoot(false);
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    }).catch(function(err) {
        window.panoramaProjectShowHint((err && err.message) || '操作失败');
    });
};
window.panoramaProjectEscapeHtml = function(value) {
    return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
};
window.loadPanoramaProjectCategories = function() {
    var state = window.panoramaProjectPageState || {};
    var url = new URL(state.base || '<?php echo htmlspecialchars($workbenchUrl('panorama'), ENT_QUOTES, 'UTF-8'); ?>', window.location.origin);
    url.searchParams.set('action', 'list_categories');
    return fetch(url.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    }).then(function(resp) {
        return resp.text().then(function(text) {
            var data = {};
            try {
                data = text ? JSON.parse(text) : {};
            } catch (e) {
                throw new Error('分类数据解析失败');
            }
            if (!resp.ok || !data.success) {
                throw new Error((data && data.message) || '分类数据获取失败');
            }
            return Array.isArray(data.data) ? data.data : [];
        });
    });
};
window.flattenPanoramaProjectCategories = function(categories, parentId, level) {
    var result = [];
    categories.forEach(function(item) {
        var pid = item.parent_id == null ? null : parseInt(item.parent_id, 10);
        if (pid === parentId) {
            item.__level = level;
            result.push(item);
            result = result.concat(window.flattenPanoramaProjectCategories(categories, parseInt(item.id, 10), level + 1));
        }
    });
    return result;
};
window.openCreatePanoramaProjectModal = function(categories) {
    var flat = window.flattenPanoramaProjectCategories(categories || [], null, 0);
    var options = '<option value="">请选择所属分类</option>';
    flat.forEach(function(item) {
        var safeName = window.panoramaProjectEscapeHtml(item.name || '');
        var prefix = item.__level > 0 ? ('&nbsp;&nbsp;&nbsp;&nbsp;'.repeat(item.__level) + '├─ ') : '';
        options += '<option value="' + parseInt(item.id, 10) + '">' + prefix + safeName + '</option>';
    });
    if (!flat.length) {
        options = '<option value="">暂无分类，请先在分类管理中添加</option>';
    }
    var html = ''
        + '<div class="space-y-4">'
        + '  <div><label class="block text-sm font-medium text-gray-700 mb-1">项目名称</label><input id="tw-panorama-project-name" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="请输入项目名称"></div>'
        + '  <div><label class="block text-sm font-medium text-gray-700 mb-1">项目描述</label><textarea id="tw-panorama-project-desc" rows="3" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="请输入项目描述"></textarea></div>'
        + '  <div><label class="block text-sm font-medium text-gray-700 mb-1">所属分类</label><select id="tw-panorama-project-category" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm">' + options + '</select></div>'
        + '  <label class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50/70 px-4 py-3 cursor-pointer hover:bg-gray-100 transition-colors">'
        + '    <input id="tw-panorama-project-community-visible" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary/30" checked>'
        + '    <span class="text-sm text-gray-700 font-medium">开启社区展示</span>'
        + '  </label>'
        + '  <div class="flex justify-end gap-3 pt-2">'
        + '    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closePanoramaProjectModal()">取消</button>'
        + '    <button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitCreatePanoramaProjectPlaceholder()">创建</button>'
        + '  </div>'
        + '</div>';
    openPanoramaProjectModal('创建全景项目', html);
};
window.submitCreatePanoramaProjectPlaceholder = function() {
    var nameInput = document.getElementById('tw-panorama-project-name');
    var descInput = document.getElementById('tw-panorama-project-desc');
    var categorySelect = document.getElementById('tw-panorama-project-category');
    var communityVisibleInput = document.getElementById('tw-panorama-project-community-visible');
    var projectName = nameInput ? String(nameInput.value || '').trim() : '';
    var projectDesc = descInput ? String(descInput.value || '').trim() : '';
    var categoryId = categorySelect ? String(categorySelect.value || '').trim() : '';
    var communityVisible = communityVisibleInput ? communityVisibleInput.checked : true;
    var categoryName = '';
    if (categorySelect && categorySelect.selectedIndex >= 0) {
        var opt = categorySelect.options[categorySelect.selectedIndex];
        categoryName = opt ? String(opt.text || '').replace(/\u00a0/g, ' ').replace(/\s*├─\s*/g, '').trim() : '';
    }

    if (!projectName) {
        window.panoramaProjectShowHint('请输入项目名称');
        return;
    }
    if (!categoryId) {
        window.panoramaProjectShowHint('请选择所属分类');
        return;
    }

    closePanoramaProjectModal();
    var editorUrl = new URL(<?php echo json_encode($workbenchUrl('panorama-editor'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>, window.location.origin);
    editorUrl.searchParams.set('project_name', projectName);
    editorUrl.searchParams.set('project_desc', projectDesc);
    editorUrl.searchParams.set('category_id', categoryId);
    editorUrl.searchParams.set('category_name', categoryName);
    editorUrl.searchParams.set('community_visible', communityVisible ? '1' : '0');
    window.location.href = editorUrl.toString();
};
<?php echo renderPanoramaProjectShareScriptJs(
    $panoramaShareTemplateHtml,
    $workbenchUrl('panorama-view'),
    $panoramaPermalinkMode ?? 'query',
    $baseScript ?? '/index.php',
    $panoramaBaseDir ?? '',
    '/vr',
    $shareQrProviderConfigs ?? []
); ?>
window.viewPanoramaProject = function(projectId) {
    var id = parseInt(projectId, 10) || 0;
    if (!id) return;
    var openedWindow = null;
    try {
        openedWindow = window.open('', '_blank');
        if (openedWindow) {
            try { openedWindow.opener = null; } catch (e) {}
            try { openedWindow.document.title = '加载中...'; } catch (e) {}
        }
    } catch (e) {}
    var permalinkMode = <?php echo json_encode($panoramaPermalinkMode ?? 'query', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var permalinkBaseScript = <?php echo json_encode($baseScript ?? '/index.php', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var permalinkBaseDir = <?php echo json_encode($panoramaBaseDir ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var rewritePrefix = '/vr';
    var openResolvedUrl = function(url) {
        var targetUrl = String(url || '').trim();
        if (!targetUrl) return;
        if (openedWindow && !openedWindow.closed) {
            try {
                openedWindow.location.replace(targetUrl);
                return;
            } catch (e) {}
        }
        var w = window.open(targetUrl, '_blank');
        if (w && !w.closed) {
            try { w.opener = null; } catch (e) {}
        } else {
            window.location.href = targetUrl;
        }
    };
    var buildRewriteBasePath = function() {
        var baseDir = permalinkBaseDir ? String(permalinkBaseDir).replace(/\/$/, '') : '';
        var prefix = String(rewritePrefix).replace(/\/$/, '');
        if (baseDir && baseDir === prefix) {
            return baseDir || prefix;
        }
        return (baseDir || '') + prefix;
    };
    var fallbackUrl = new URL(<?php echo json_encode($workbenchUrl('panorama-view'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>, window.location.origin);
    fallbackUrl.searchParams.set('project_id', String(id));
    var buildPublicUrl = function(token) {
        var publicToken = String(token || '').trim();
        if (!publicToken) {
            return fallbackUrl.toString();
        }
        if (permalinkMode === 'rewrite') {
            var prefix = buildRewriteBasePath();
            return new URL(prefix + '/' + encodeURIComponent(publicToken), window.location.origin).toString();
        }
        return new URL(permalinkBaseScript + '?id=' + encodeURIComponent(publicToken), window.location.origin).toString();
    };
    var fd = new FormData();
    fd.append('action', 'get_project_share');
    fd.append('project_id', String(id));
    panoramaProjectAjaxAction(fd).then(function(resp) {
        var data = (resp && resp.data) || {};
        openResolvedUrl(buildPublicUrl(data.public_token || ''));
    }).catch(function() {
        openResolvedUrl(fallbackUrl.toString());
    });
};
window.editPanoramaProject = function(projectId) {
    var id = parseInt(projectId, 10) || 0;
    if (!id) return;
    var editUrl = new URL(<?php echo json_encode($workbenchUrl('panorama-editor'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>, window.location.origin);
    editUrl.searchParams.set('project_id', String(id));
    window.location.href = editUrl.toString();
};
window.createPanoramaProject = function() {
    window.loadPanoramaProjectCategories().then(function(categories) {
        window.openCreatePanoramaProjectModal(categories);
    }).catch(function(err) {
        window.panoramaProjectShowHint((err && err.message) || '分类数据获取失败');
    });
};
window.copyPanoramaProjectItems = function() {
    var form = document.getElementById('panorama-project-batch-form');
    if (!form) return;
    var ids = [];
    var folderIds = [];
    form.querySelectorAll('input[type="checkbox"][name^="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
    form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
    if (!ids.length && !folderIds.length) return;
    var state = window.panoramaProjectPageState;
    sessionStorage.setItem('tw_clipboard', JSON.stringify({
        action: 'copy',
        module: 'panorama_project',
        sourceFolderId: state.folder,
        fileIds: ids,
        folderIds: folderIds
    }));
    window.syncPanoramaProjectClipboardUI();
};
window.cutPanoramaProjectItems = function() {
    var form = document.getElementById('panorama-project-batch-form');
    if (!form) return;
    var ids = [];
    var folderIds = [];
    form.querySelectorAll('input[type="checkbox"][name^="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
    form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
    if (!ids.length && !folderIds.length) return;
    var state = window.panoramaProjectPageState;
    sessionStorage.setItem('tw_clipboard', JSON.stringify({
        action: 'cut',
        module: 'panorama_project',
        sourceFolderId: state.folder,
        fileIds: ids,
        folderIds: folderIds
    }));
    window.syncPanoramaProjectClipboardUI();
};
window.clearPanoramaProjectClipboard = function() {
    sessionStorage.removeItem('tw_clipboard');
    window.syncPanoramaProjectClipboardUI();
};
window.syncPanoramaProjectClipboardUI = function() {
    var clipStr = sessionStorage.getItem('tw_clipboard');
    var clip = clipStr ? JSON.parse(clipStr) : null;
    var pasteBtn = document.getElementById('panorama-project-paste-btn');
    var dot = document.getElementById('panorama-project-paste-dot');
    var clearBtn = document.getElementById('panorama-project-clear-clipboard-btn');
    if (!pasteBtn) return;
    if (clip && clip.module === 'panorama_project') {
        var state = window.panoramaProjectPageState;
        var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(state.folder));
        var isSelfOrDescendant = false;
        if (clip.folderIds && clip.folderIds.length > 0 && state.folder !== null) {
            for (var i = 0; i < clip.folderIds.length; i++) {
                var folderId = parseInt(clip.folderIds[i]);
                if (folderId === state.folder) {
                    isSelfOrDescendant = true;
                    break;
                }
                if (window.panoramaProjectIsFolderDescendant(state.folder, folderId)) {
                    isSelfOrDescendant = true;
                    break;
                }
            }
        }
        if (isCutSameDir || isSelfOrDescendant) {
            pasteBtn.disabled = true;
        } else {
            pasteBtn.disabled = false;
        }
        pasteBtn.classList.remove('hidden');
        if (dot) dot.classList.remove('hidden');
        if (clearBtn) clearBtn.classList.remove('hidden');
    } else {
        pasteBtn.disabled = true;
        pasteBtn.classList.add('hidden');
        if (dot) dot.classList.add('hidden');
        if (clearBtn) clearBtn.classList.add('hidden');
    }
};
window.pastePanoramaProjectItems = function(resolution, newName) {
    var escapeHtml = function(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };
    var clipStr = sessionStorage.getItem('tw_clipboard');
    if (!clipStr) return;
    var clip = JSON.parse(clipStr);
    if (clip.module !== 'panorama_project') return;
    var state = window.panoramaProjectPageState;
    var fd = new FormData();
    fd.append('action', 'paste_items');
    fd.append('clipboard_action', clip.action);
    fd.append('type', 'panorama');
    if (state.folder !== null) fd.append('target_folder_id', state.folder);
    clip.fileIds.forEach(function(id){ fd.append('selected_ids[]', id); });
    clip.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
    fd.append('resolution', resolution || 'none');
    if (newName) fd.append('rename_to', newName);
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.need_resolution) {
            window.panoramaProjectPendingAction = { kind: 'paste_resolution', clip: clip };
            var html = '<div class="tw-conflict-dialog space-y-4 text-gray-700">';
            if (data.is_single) {
                html += '<div class="text-base font-medium">目标目录存在同名对象：<span class="text-red-500">' + escapeHtml(data.single_name) + '</span></div>';
                html += '<div class="text-sm">请选择处理方式：</div>';
                html += '<input id="tw-paste-rename-panorama-project" type="text" class="w-full px-4 py-2 border border-gray-300 rounded focus:border-primary outline-none" value="' + escapeHtml(data.single_name) + '" placeholder="输入新名称">';
                html += '<div class="flex justify-end gap-3 mt-4">';
                html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearPanoramaProjectClipboard(); closePanoramaProjectModal()">取消操作</button>';
                html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pastePanoramaProjectItems(\'skip\'); closePanoramaProjectModal()">跳过</button>';
                html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pastePanoramaProjectItems(\'overwrite\'); closePanoramaProjectModal()">合并/覆盖</button>';
                html += '<button class="px-4 py-2 bg-primary text-white rounded hover:bg-primary/90" onclick="var n=document.getElementById(\'tw-paste-rename-panorama-project\').value; window.pastePanoramaProjectItems(\'rename\', n); closePanoramaProjectModal()">更改名称</button>';
                html += '</div>';
            } else {
                html += '<div class="text-base font-medium">目标目录存在同名文件夹或项目</div>';
                html += '<div class="text-sm">冲突列表：</div>';
                html += '<div class="max-h-32 overflow-y-auto text-sm text-gray-600 space-y-1 bg-gray-50 p-2 rounded">';
                data.conflicts.forEach(function(c){
                    html += '<div>' + escapeHtml(c.name) + ' (' + (c.type==='file' ? '项目' : '文件夹') + ')</div>';
                });
                html += '</div>';
                html += '<div class="flex justify-end gap-3 mt-4">';
                html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearPanoramaProjectClipboard(); closePanoramaProjectModal()">取消操作</button>';
                html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pastePanoramaProjectItems(\'skip\'); closePanoramaProjectModal()">跳过同名</button>';
                html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pastePanoramaProjectItems(\'overwrite\'); closePanoramaProjectModal()">合并/全部覆盖</button>';
                html += '</div>';
            }
            html += '</div>';
            openPanoramaProjectModal('冲突处理', html);
        } else if (data.success) {
            window.clearPanoramaProjectClipboard();
            refreshPanoramaProjectRoot(false);
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    }).catch(function(err) {
        window.panoramaProjectShowHint(err.message || '操作失败');
    });
};
window.runPanoramaProjectBatchDelete = function() {
    window.deletePanoramaProjectItems(true);
};
window.deletePanoramaProjectFolder = function(id, folderName) {
    window.deletePanoramaProjectItems(false, id, 'folder', folderName);
};
window.deletePanoramaProjectFile = function(id, fileName) {
    window.deletePanoramaProjectItems(false, id, 'file', fileName);
};
window.deletePanoramaProjectItems = function(isBatch, singleId, singleType, singleName) {
    var ids = [];
    var folderIds = [];
    var summaryHtml = '';
    var escapeHtml = function(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };
    if (!isBatch) {
        if (singleType === 'file') ids.push(singleId);
        else folderIds.push(singleId);
        var name = escapeHtml(singleName || '');
        var desc = singleType === 'file'
            ? (window.panoramaProjectIsRecycleTab ? '确定彻底删除该项目吗？此操作不可恢复。' : '确定删除该项目吗？可选择移至回收站，或彻底删除（不可恢复）。')
            : (window.panoramaProjectIsRecycleTab ? '确定彻底删除该文件夹吗？将同时删除其子目录及内部项目。' : '确定删除该文件夹吗？可选择移至回收站，或彻底删除（不可恢复）。');
        var label = singleType === 'file' ? '项目名' : '文件夹名';
        summaryHtml = '<div class="text-base">' + desc + '</div><div class="text-sm text-gray-600">' + label + '<span class="font-semibold text-gray-900 break-all">' + name + '</span></div>';
    } else {
        var form = document.getElementById('panorama-project-batch-form');
        if (!form) return;
        form.querySelectorAll('input[name="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
        form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
        if (!ids.length && !folderIds.length) return;
        var a = [];
        if (ids.length) a.push(ids.length + ' 个项目');
        if (folderIds.length) a.push(folderIds.length + ' 个文件夹及其子目录和内部项目');
        var summary = escapeHtml(a.join('，'));
        var tip = window.panoramaProjectIsRecycleTab ? '此操作不可恢复。' : (ids.length
            ? (folderIds.length ? '项目与文件夹均可移至回收站；也可以选择彻底删除（不可恢复）。' : '项目可移至回收站；也可以选择彻底删除（不可恢复）。')
            : '此操作不可恢复。');
        summaryHtml = '<div class="text-base">确定删除选中项吗？' + escapeHtml(tip) + '</div><div class="text-sm text-gray-600">将删除 <span class="font-semibold text-gray-900">' + summary + '</span></div>';
    }
    window.panoramaProjectPendingAction = { kind: 'batch_delete', ids: ids, folderIds: folderIds };
    var actionsHtml = '<div class="flex justify-end gap-3 flex-wrap">';
    actionsHtml += '<button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closePanoramaProjectModal()">取消</button>';
    if (!window.panoramaProjectIsRecycleTab && (ids.length || folderIds.length)) {
        actionsHtml += '<button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-800 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitPanoramaProjectMoveToRecycleItems()">移至回收站</button>';
    }
    actionsHtml += window.panoramaProjectIsRecycleTab
        ? '<button type="button" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitPanoramaProjectDeleteItems()">确认彻底删除</button>'
        : '<button type="button" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitPanoramaProjectDeleteItems()">彻底删除</button>';
    actionsHtml += '</div>';
    var html = '<div class="space-y-5"><div class="text-gray-700 flex items-start gap-3"><i class="fa-solid fa-exclamation-triangle text-amber-500 text-xl mt-0.5"></i><div class="space-y-1">' + summaryHtml + '</div></div>' + actionsHtml + '</div>';
    openPanoramaProjectModal(isBatch ? '批量删除确认' : '删除确认', html, { closeOnBackdrop: true });
};
window.submitPanoramaProjectMoveToRecycleItems = function() {
    var pending = window.panoramaProjectPendingAction || {};
    if ((!pending.ids || !pending.ids.length) && (!pending.folderIds || !pending.folderIds.length)) return;
    var fd = new FormData();
    fd.append('action', 'move_to_recycle_bin');
    fd.append('type', 'panorama');
    if (pending.ids) pending.ids.forEach(function(id){ fd.append('selected_ids[]', id); });
    if (pending.folderIds) pending.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            closePanoramaProjectModal();
            refreshPanoramaProjectRoot(false);
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '已移至回收站' });
            }
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    }).catch(function(err) {
        window.panoramaProjectShowHint(err.message || '操作失败');
    });
};
window.restorePanoramaProjectItems = function(fileIds, folderIds) {
    if (!window.panoramaProjectIsRecycleTab) return;
    var fileList = Array.isArray(fileIds) ? fileIds : [];
    var folderList = Array.isArray(folderIds) ? folderIds : [];
    if (!fileList.length && !folderList.length) return;
    var fd = new FormData();
    fd.append('action', 'restore_items');
    fd.append('type', 'panorama');
    folderList.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
    fileList.forEach(function(id){ fd.append('selected_ids[]', id); });
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            refreshPanoramaProjectRoot(false);
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '已还原' });
            }
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    }).catch(function(err) {
        window.panoramaProjectShowHint(err.message || '操作失败');
    });
};
window.restorePanoramaProjectFile = function(id, fileName) {
    window.restorePanoramaProjectItems([String(id)], []);
};
window.restorePanoramaProjectFolder = function(id, folderName) {
    window.restorePanoramaProjectItems([], [String(id)]);
};
window.submitPanoramaProjectDeleteItems = function() {
    var pending = window.panoramaProjectPendingAction || {};
    if ((!pending.ids || !pending.ids.length) && (!pending.folderIds || !pending.folderIds.length)) return;
    var fd = new FormData();
    fd.append('action', 'batch_delete');
    fd.append('type', 'panorama');
    if (pending.ids) pending.ids.forEach(function(id){ fd.append('selected_ids[]', id); });
    if (pending.folderIds) pending.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            closePanoramaProjectModal();
            refreshPanoramaProjectRoot(false);
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    }).catch(function(err) {
        window.panoramaProjectShowHint(err.message || '操作失败');
    });
};

window.emptyPanoramaProjectRecycleBin = function() {
    var html = '<div class="space-y-5"><div class="text-gray-700 flex items-start gap-3"><i class="fa-solid fa-exclamation-triangle text-amber-500 text-xl mt-0.5"></i><div class="space-y-1"><div class="text-base">确定清空回收站吗？</div><div class="text-sm text-gray-600">此操作不可恢复，所有内容将被永久删除。</div></div></div><div class="flex justify-end gap-3"><button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closePanoramaProjectModal()">取消</button><button type="button" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitEmptyPanoramaProjectRecycleBin()">确认清空</button></div></div>';
    openPanoramaProjectModal('清空回收站确认', html, { closeOnBackdrop: true });
};

window.submitEmptyPanoramaProjectRecycleBin = function() {
    var fd = new FormData();
    fd.append('action', 'empty_recycle_bin');
    fd.append('type', 'panorama');
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            closePanoramaProjectModal();
            refreshPanoramaProjectRoot(false);
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '已清空回收站' });
            }
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    }).catch(function(err) {
        window.panoramaProjectShowHint(err.message || '操作失败');
    });
};
window.renamePanoramaProjectFolder = function(id, oldName) {
    window.panoramaProjectPendingAction = { kind: 'rename_folder', id: id, oldName: oldName || '' };
    var html = '<div class="space-y-5"><input id="tw-rename-folder-name-panorama-project" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" value="' + (oldName || '').replace(/"/g, '&quot;') + '" placeholder="请输入新文件夹名称"><div class="flex justify-end gap-3"><button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closePanoramaProjectModal()">取消</button><button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitPanoramaProjectFolderRename()">确认重命名</button></div></div>';
    openPanoramaProjectModal('重命名文件夹', html);
    setTimeout(function() {
        var input = document.getElementById('tw-rename-folder-name-panorama-project');
        if (input) { input.focus(); input.select(); }
    }, 30);
};
window.submitPanoramaProjectFolderRename = function() {
    var pending = window.panoramaProjectPendingAction || {};
    if (!pending.id) return;
    var input = document.getElementById('tw-rename-folder-name-panorama-project');
    if (!input || !input.value.trim()) return;
    var newName = input.value.trim();
    var oldName = window.panoramaProjectNormalizeName(pending.oldName || '');
    if (window.panoramaProjectNormalizeName(newName) === oldName) {
        closePanoramaProjectModal();
        return;
    }
    if (window.panoramaProjectHasFolderName(newName, oldName)) {
        window.panoramaProjectShowHint('同一层级下文件夹名称不可重复');
        return;
    }
    var fd = new FormData();
    fd.append('action', 'rename_folder');
    fd.append('type', 'panorama');
    fd.append('folder_id', String(pending.id));
    fd.append('new_name', newName);
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            closePanoramaProjectModal();
            refreshPanoramaProjectRoot(false);
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    });
};
window.renamePanoramaProjectFile = function(id, oldName) {
    window.panoramaProjectPendingAction = { kind: 'rename_file', id: id, oldName: oldName || '' };
    var html = '<div class="space-y-5"><input id="tw-rename-name-panorama-project" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" value="' + (oldName || '').replace(/"/g, '&quot;') + '" placeholder="请输入新项目名称"><div class="flex justify-end gap-3"><button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closePanoramaProjectModal()">取消</button><button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitPanoramaProjectFileRename()">确认重命名</button></div></div>';
    openPanoramaProjectModal('重命名项目', html);
    setTimeout(function() {
        var input = document.getElementById('tw-rename-name-panorama-project');
        if (input) { input.focus(); input.select(); }
    }, 30);
};
window.submitPanoramaProjectFileRename = function() {
    var pending = window.panoramaProjectPendingAction || {};
    if (!pending.id) return;
    var input = document.getElementById('tw-rename-name-panorama-project');
    if (!input || !input.value.trim()) return;
    var newName = input.value.trim();
    var oldName = window.panoramaProjectNormalizeName(pending.oldName || '');
    if (window.panoramaProjectNormalizeName(newName) === oldName) {
        closePanoramaProjectModal();
        return;
    }
    if (window.panoramaProjectHasFileName(newName, oldName)) {
        window.panoramaProjectShowHint('同一层级下项目名称不可重复');
        return;
    }
    var fd = new FormData();
    fd.append('action', 'rename_file');
    fd.append('type', 'panorama');
    fd.append('file_id', String(pending.id));
    fd.append('new_name', newName);
    panoramaProjectAjaxAction(fd).then(function(data){
        if (data.success) {
            closePanoramaProjectModal();
            refreshPanoramaProjectRoot(false);
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
        } else {
            window.panoramaProjectShowHint(data.message || '操作失败');
        }
    });
};
window.syncPanoramaProjectAllChecker = function(form) {
    if (!form) return;
    var items = form.querySelectorAll('input[type="checkbox"][name^="selected_"]');
    var checked = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
    var total = items.length;
    var checkedCount = checked.length;
    var allSelected = total > 0 && checkedCount === total;
    var checker = form.querySelector('thead input[type="checkbox"]');
    if (checker) {
        checker.indeterminate = checkedCount > 0 && checkedCount < total;
        checker.checked = allSelected;
    }
    window.updatePanoramaProjectSelectAllButton(allSelected);
};
window.updatePanoramaProjectSelectAllButton = function(allSelected) {
    var text = document.getElementById('panorama-project-select-all-text');
    var icon = document.getElementById('panorama-project-select-all-icon');
    if (text) text.textContent = allSelected ? '取消全选' : '全选';
    if (icon) {
        icon.classList.remove('fa-square-check', 'fa-square-minus');
        icon.classList.add(allSelected ? 'fa-square-minus' : 'fa-square-check');
    }
};
window.togglePanoramaProjectAll = function(checker, formId) {
    var form = document.getElementById(formId);
    if (!form) return;
    var targetChecked = !!checker.checked;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(el){
        if (el.checked !== targetChecked) {
            el.checked = targetChecked;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    checker.indeterminate = false;
    window.syncPanoramaProjectAllChecker(form);
    window.syncPanoramaProjectBatchButtons();
};
window.selectAllPanoramaProjectList = function() {
    var form = document.getElementById('panorama-project-batch-form');
    if (!form) return;
    var items = form.querySelectorAll('input[type="checkbox"][name^="selected_"]');
    var allSelected = items.length > 0 && form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').length === items.length;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(el){
        var nextChecked = !allSelected;
        if (el.checked !== nextChecked) {
            el.checked = nextChecked;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    window.syncPanoramaProjectAllChecker(form);
    window.syncPanoramaProjectBatchButtons();
};
window.clearPanoramaProjectSelection = function() {
    var form = document.getElementById('panorama-project-batch-form');
    if (!form) return;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(el){
        el.checked = false;
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
    window.syncPanoramaProjectAllChecker(form);
    window.syncPanoramaProjectBatchButtons();
};
window.invertPanoramaProjectList = function() {
    var form = document.getElementById('panorama-project-batch-form');
    if (!form) return;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(el){
        el.checked = !el.checked;
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
    window.syncPanoramaProjectAllChecker(form);
    window.syncPanoramaProjectBatchButtons();
};
window.applyPanoramaProjectSort = function(value) {
    window.panoramaProjectPageState.sort = value || 'updated_desc';
    refreshPanoramaProjectRoot(true);
};
window.switchPanoramaProjectView = function(view) {
    var v = view === 'thumb' ? 'thumb' : 'list';
    window.panoramaProjectPageState.view = v;
    document.cookie = 'wb_view_panorama=' + encodeURIComponent(v) + '; path=/; max-age=31536000; SameSite=Lax';
    refreshPanoramaProjectRoot(true);
};
window.syncPanoramaProjectBatchButtons = function() {
    var form = document.getElementById('panorama-project-batch-form');
    var delBtn = document.getElementById('panorama-project-batch-delete-btn');
    var copyBtn = document.getElementById('panorama-project-copy-btn');
    var cutBtn = document.getElementById('panorama-project-cut-btn');
    if (!form) return;
    var checkedCount = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').length;
    var disabled = checkedCount < 1;
    if (delBtn) delBtn.disabled = disabled;
    if (copyBtn) copyBtn.disabled = disabled;
    if (cutBtn) cutBtn.disabled = disabled;
};
window.initPanoramaProjectPage = function() {
    var root = document.getElementById('panorama-project-root');
    var folderTreeRaw = root ? root.getAttribute('data-folder-tree') : '';
    if (folderTreeRaw) {
        try {
            window.panoramaProjectFolderTreeData = JSON.parse(folderTreeRaw);
        } catch (e) {}
    }
    var levelNameDataRaw = root ? root.getAttribute('data-level-name') : '';
    if (levelNameDataRaw) {
        try {
            window.panoramaProjectLevelNameData = JSON.parse(levelNameDataRaw);
        } catch (e) {}
    }
    var form = document.getElementById('panorama-project-search-form');
    if (form && !form.dataset.bound) {
        form.dataset.bound = '1';
        form.addEventListener('submit', function(e){
            e.preventDefault();
            var input = document.getElementById('panorama-project-search-input');
            window.panoramaProjectPageState.search = input ? input.value.trim() : '';
            refreshPanoramaProjectRoot(true);
        });
    }
    var batchForm = document.getElementById('panorama-project-batch-form');
    if (batchForm && window.syncPanoramaProjectAllChecker) window.syncPanoramaProjectAllChecker(batchForm);
    if (window.syncPanoramaProjectBatchButtons) window.syncPanoramaProjectBatchButtons();
    if (window.syncPanoramaProjectClipboardUI) window.syncPanoramaProjectClipboardUI();
};
window.initPanoramaProjectPage();

if (!window.panoramaProjectContextMenuInitialized) {
    window.panoramaProjectContextMenuInitialized = true;
    (function() {
        var type = 'panorama-project';
        var mediaContextMenu = document.getElementById('media-context-menu-' + type);
        var mediaContextMenuFolder = document.getElementById('media-context-menu-folder-' + type);
        var mediaContextMenuFile = document.getElementById('media-context-menu-file-' + type);
        var mediaContextMenuMultiple = document.getElementById('media-context-menu-multiple-' + type);
        var mediaContextMenuEmpty = document.getElementById('media-context-menu-empty-' + type);
        if (!mediaContextMenu || !mediaContextMenuFolder || !mediaContextMenuFile || !mediaContextMenuMultiple || !mediaContextMenuEmpty) return;
        var mediaCurrentItem = null;
        var mediaCurrentTriggerBtn = null;
        function showMediaContextMenu(e, menuType, item) {
            e.preventDefault();
            e.stopPropagation();
            document.querySelectorAll('.tw-media-dropdown').forEach(function(el) {
                if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
                    el.classList.add('hidden');
                }
            });
            mediaContextMenuFolder.classList.add('hidden');
            mediaContextMenuFile.classList.add('hidden');
            mediaContextMenuMultiple.classList.add('hidden');
            mediaContextMenuEmpty.classList.add('hidden');
            if (menuType === 'single') {
                var folderCheckbox = item.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                if (folderCheckbox) {
                    mediaContextMenuFolder.classList.remove('hidden');
                } else {
                    mediaContextMenuFile.classList.remove('hidden');
                }
                mediaCurrentItem = item;
                if (!folderCheckbox) {
                    var toggleBtn = mediaContextMenuFile.querySelector('button[data-action="toggle-community"]');
                    if (toggleBtn) {
                        var isCommunityVisible = String(item.getAttribute('data-community-visible') || '1') !== '0';
                        var textEl = toggleBtn.querySelector('[data-community-text]');
                        var iconEl = toggleBtn.querySelector('[data-community-icon]');
                        if (textEl) {
                            textEl.textContent = isCommunityVisible ? '关闭社区展示' : '开启社区展示';
                        }
                        if (iconEl) {
                            iconEl.classList.remove('fa-eye', 'fa-eye-slash');
                            iconEl.classList.add(isCommunityVisible ? 'fa-eye-slash' : 'fa-eye');
                        }
                    }
                }
            } else if (menuType === 'multiple') {
                mediaContextMenuMultiple.classList.remove('hidden');
                mediaCurrentItem = null;
            } else if (menuType === 'empty') {
                <?php if ($workbenchTab === 'recycle'): ?>
                return; // 回收站空白区域禁用右键菜单
                <?php else: ?>
                mediaContextMenuEmpty.classList.remove('hidden');
                mediaCurrentItem = null;
                <?php endif; ?>
            }
            var pasteButton = mediaContextMenuEmpty.querySelector('button[data-action="paste"]');
            var pasteDivider = pasteButton ? pasteButton.previousElementSibling : null;
            if (pasteButton && pasteDivider) {
                if (canPanoramaProjectPaste()) {
                    pasteButton.classList.remove('hidden');
                    pasteDivider.classList.remove('hidden');
                } else {
                    pasteButton.classList.add('hidden');
                    pasteDivider.classList.add('hidden');
                }
            }
            var x = e.clientX;
            var y = e.clientY;
            var triggerRect = e.triggerRect || null;
            mediaContextMenu.classList.remove('hidden');
            mediaContextMenu.style.visibility = 'hidden';
            mediaContextMenu.style.left = '0px';
            mediaContextMenu.style.top = '0px';
            var menuRect = mediaContextMenu.getBoundingClientRect();
            var menuWidth = Math.ceil(menuRect.width) || 180;
            var menuHeight = Math.ceil(menuRect.height) || 240;
            var margin = 10;
            if (triggerRect) {
                x = triggerRect.right - menuWidth;
                y = triggerRect.bottom + 2;
                if (y + menuHeight > window.innerHeight - margin) {
                    y = triggerRect.top - menuHeight - 2;
                }
            } else {
                if (x + menuWidth > window.innerWidth - margin) {
                    x = window.innerWidth - menuWidth - margin;
                }
                if (y + menuHeight > window.innerHeight - margin) {
                    y = window.innerHeight - menuHeight - margin;
                }
            }
            if (x + menuWidth > window.innerWidth - margin) x = window.innerWidth - menuWidth - margin;
            if (x < margin) x = margin;
            if (y < margin) y = margin;
            mediaContextMenu.style.left = x + 'px';
            mediaContextMenu.style.top = y + 'px';
            mediaContextMenu.style.visibility = '';
        }
        function hideMediaContextMenu() {
            mediaContextMenu.classList.add('hidden');
            mediaCurrentItem = null;
            mediaCurrentTriggerBtn = null;
        }
        window.openPanoramaProjectItemContextMenu = function(btn) {
            if (!btn) return;
            if (!mediaContextMenu.classList.contains('hidden') && mediaCurrentTriggerBtn === btn) {
                hideMediaContextMenu();
                return;
            }
            var item = btn.closest('.group, tr');
            if (!item) return;
            var form = document.getElementById('panorama-project-batch-form');
            if (!form) return;
            var checkbox = item.querySelector('input[type="checkbox"][name^="selected_"]');
            if (!checkbox) return;
            var checkedItems = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
            var menuType = 'single';
            if (!checkbox.checked) {
                form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change', { bubbles: true }));
                });
                checkbox.checked = true;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            } else if (checkedItems.length > 1) {
                menuType = 'multiple';
            }
            var rect = btn.getBoundingClientRect();
            var fakeEvent = {
                preventDefault: function(){},
                stopPropagation: function(){},
                clientX: rect.right,
                clientY: rect.bottom,
                triggerRect: rect,
                target: btn
            };
            showMediaContextMenu(fakeEvent, menuType, menuType === 'single' ? item : null);
            mediaCurrentTriggerBtn = btn;
        };
        window.hidePanoramaProjectContextMenu = hideMediaContextMenu;
        document.addEventListener('mousedown', function(e) {
            if (e.target.closest('#media-context-menu-' + type)) return;
            if (e.target.closest('button[onclick*="openPanoramaProjectItemContextMenu"]')) return;
            hideMediaContextMenu();
        }, true);
        (function() {
            var hideAll = function() {
                hideMediaContextMenu();
                document.querySelectorAll('.tw-media-dropdown').forEach(function(el) {
                    if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
                        el.classList.add('hidden');
                    }
                });
                document.querySelectorAll('[data-dropdown-root]').forEach(function(root) {
                    var trigger = root.querySelector('[data-dropdown-trigger]');
                    var panel = root.querySelector('[data-dropdown-panel]');
                    if (trigger && panel) {
                        trigger.setAttribute('aria-expanded', 'false');
                        if (panel.getAttribute('data-mobile-inline') === '1') {
                            panel.classList.add('hidden');
                        } else {
                            panel.classList.add('opacity-0', 'invisible', 'pointer-events-none');
                            panel.classList.remove('opacity-100', 'visible', 'pointer-events-auto');
                        }
                    }
                });
            };
            var shouldIgnoreEvent = function(e) {
                var t = e && e.target;
                if (!(t && t.closest)) return false;
                if (t.closest('[data-dropdown-trigger]')) return true;
                return !!t.closest('[data-dropdown-panel][data-mobile-inline="1"]');
            };
            window.addEventListener('scroll', function(e) {
                if (shouldIgnoreEvent(e)) return;
                hideAll();
            }, true);
            window.addEventListener('touchmove', function(e) {
                if (shouldIgnoreEvent(e)) return;
                hideAll();
            }, true);
        })();
        document.addEventListener('mousedown', function(e) {
            if (e.target.closest('button[onclick*="openPanoramaProjectItemContextMenu"]')) return;
            if (e.target.closest('tr') || e.target.closest('.group')) {
                hideMediaContextMenu();
            }
        }, true);
        document.addEventListener('contextmenu', function(e) {
            if (e.target.closest('#panorama-project-root')) {
                e.preventDefault();
            }
        });
        document.addEventListener('contextmenu', function(e) {
            var mediaRoot = e.target.closest('#panorama-project-root');
            if (!mediaRoot) return;
            var interactiveSelectors = ['input', 'select', 'textarea', 'label'];
            for (var i = 0; i < interactiveSelectors.length; i++) {
                if (e.target.closest(interactiveSelectors[i])) return;
            }
            var form = document.getElementById('panorama-project-batch-form');
            if (!form) return;
            var checkedItems = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
            var item = e.target.closest('.group, tr');
            if (item) {
                var checkbox = item.querySelector('input[type="checkbox"][name^="selected_"]');
                if (checkbox) {
                    if (!checkbox.checked) {
                        form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                            cb.checked = false;
                            cb.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        checkbox.checked = true;
                        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                        showMediaContextMenu(e, 'single', item);
                    } else {
                        if (checkedItems.length === 1) {
                            showMediaContextMenu(e, 'single', item);
                        } else {
                            showMediaContextMenu(e, 'multiple');
                        }
                    }
                } else {
                    hideMediaContextMenu();
                    showMediaContextMenu(e, 'empty');
                }
            } else {
                form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change', { bubbles: true }));
                });
                hideMediaContextMenu();
                showMediaContextMenu(e, 'empty');
            }
        });
        function canPanoramaProjectPaste() {
            var clipStr = sessionStorage.getItem('tw_clipboard');
            var clip = clipStr ? JSON.parse(clipStr) : null;
            if (!clip || clip.module !== 'panorama_project') return false;
            var state = window.panoramaProjectPageState;
            var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(state.folder));
            var isSelfOrDescendant = false;
            if (clip.folderIds && clip.folderIds.length > 0 && state.folder !== null) {
                for (var i = 0; i < clip.folderIds.length; i++) {
                    var folderId = parseInt(clip.folderIds[i]);
                    if (folderId === state.folder) {
                        isSelfOrDescendant = true;
                        break;
                    }
                    if (window.panoramaProjectIsFolderDescendant(state.folder, folderId)) {
                        isSelfOrDescendant = true;
                        break;
                    }
                }
            }
            return !isCutSameDir && !isSelfOrDescendant;
        }
        mediaContextMenu.addEventListener('click', function(e) {
            var actionBtn = e.target.closest('button');
            if (!actionBtn) return;
            var action = actionBtn.dataset.action;
            if (action === 'open') {
                var link = mediaCurrentItem.querySelector('a');
                if (link) { link.click(); }
                else {
                    var fileCheckboxOpen = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                    if (fileCheckboxOpen) {
                        viewPanoramaProject(parseInt(fileCheckboxOpen.value, 10));
                    }
                }
            } else if (action === 'edit') {
                var fileCheckboxEdit = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                if (fileCheckboxEdit) {
                    editPanoramaProject(parseInt(fileCheckboxEdit.value, 10));
                }
            } else if (action === 'share') {
                var fileCheckboxShare = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                if (fileCheckboxShare) {
                    var rowName = mediaCurrentItem.getAttribute('data-project-name') || '';
                    if (!rowName) {
                        var nameNode = mediaCurrentItem.querySelector('.truncate');
                        rowName = nameNode ? String(nameNode.textContent || '').trim() : '';
                    }
                    openPanoramaProjectShareModal(parseInt(fileCheckboxShare.value, 10), rowName);
                }
            } else if (action === 'toggle-community') {
                var targetItem = mediaCurrentItem;
                var fileCheckboxCommunity = targetItem ? targetItem.querySelector('input[type="checkbox"][name="selected_ids[]"]') : null;
                if (fileCheckboxCommunity) {
                    var projectId = parseInt(fileCheckboxCommunity.value, 10);
                    var currentVisible = String(targetItem.getAttribute('data-community-visible') || '1') !== '0';
                    var nextVisible = currentVisible ? 0 : 1;
                    var fdCommunity = new FormData();
                    fdCommunity.append('action', 'set_project_community_visibility');
                    fdCommunity.append('project_id', String(projectId));
                    fdCommunity.append('community_visible', String(nextVisible));
                    panoramaProjectAjaxAction(fdCommunity).then(function(data) {
                        if (data && data.success) {
                            if (targetItem) {
                                targetItem.setAttribute('data-community-visible', String(nextVisible));
                            }
                            if (window.showTwToast) {
                                window.showTwToast({ type: 'success', title: '成功', message: (data && data.message) || (nextVisible ? '已开启社区展示' : '已关闭社区展示') });
                            }
                        } else {
                            window.panoramaProjectShowHint((data && data.message) || '操作失败');
                        }
                    }).catch(function(err) {
                        window.panoramaProjectShowHint((err && err.message) || '操作失败');
                    });
                }
            } else if (action === 'rename') {
                var folderCheckbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                if (folderCheckbox) {
                    var folderName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                    renamePanoramaProjectFolder(parseInt(checkbox.value), folderName);
                } else {
                    var fileCheckbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                    if (fileCheckbox) {
                        var fileName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                        renamePanoramaProjectFile(parseInt(fileCheckbox.value), fileName);
                    }
                }
            } else if (action === 'copy') {
                copyPanoramaProjectItems();
            } else if (action === 'cut') {
                cutPanoramaProjectItems();
            } else if (action === 'delete') {
                if (mediaCurrentItem) {
                    var checkbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                    if (checkbox) {
                        var folderName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                        deletePanoramaProjectFolder(parseInt(checkbox.value), folderName);
                    } else {
                        var fileCheckbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                        if (fileCheckbox) {
                            var fileName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                            deletePanoramaProjectFile(parseInt(fileCheckbox.value), fileName);
                        }
                    }
                } else {
                    runPanoramaProjectBatchDelete();
                }
            } else if (action === 'restore') {
                if (!window.panoramaProjectIsRecycleTab) return;
                if (mediaCurrentItem) {
                    var folderCheckboxRestore = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                    if (folderCheckboxRestore) {
                        restorePanoramaProjectItems([], [String(folderCheckboxRestore.value)]);
                    } else {
                        var fileCheckboxRestore = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                        if (fileCheckboxRestore) {
                            restorePanoramaProjectItems([String(fileCheckboxRestore.value)], []);
                        }
                    }
                } else {
                    var formRestore = document.getElementById('panorama-project-batch-form');
                    if (!formRestore) return;
                    var idsRestore = [];
                    var folderIdsRestore = [];
                    formRestore.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIdsRestore.push(String(el.value)); });
                    formRestore.querySelectorAll('input[name="selected_ids[]"]:checked').forEach(function(el){ idsRestore.push(String(el.value)); });
                    restorePanoramaProjectItems(idsRestore, folderIdsRestore);
                }
            } else if (action === 'new-folder') {
                openPanoramaProjectFolderModal();
            } else if (action === 'create-project') {
                createPanoramaProject();
            } else if (action === 'paste') {
                pastePanoramaProjectItems();
            }
            hideMediaContextMenu();
        });
        function updatePanoramaProjectPasteButton() {
            var pasteButton = mediaContextMenuEmpty.querySelector('button[data-action="paste"]');
            var divider = mediaContextMenuEmpty.querySelector('.h-px');
            if (pasteButton && divider) {
                if (canPanoramaProjectPaste()) {
                    pasteButton.classList.remove('hidden');
                    divider.classList.remove('hidden');
                } else {
                    pasteButton.classList.add('hidden');
                    divider.classList.add('hidden');
                }
            }
        }
        updatePanoramaProjectPasteButton();
        window.addEventListener('storage', updatePanoramaProjectPasteButton);
    })();
}

if (!window.twMarqueeBound) {
    window.twMarqueeBound = true;
    var twMarqueeIsSelecting = false;
    var twMarqueeStartX = 0, twMarqueeStartY = 0;
    var twMarqueeScrollContainer = null;
    var twMarqueeDiv = null;
    var twMarqueeSelectableItems = [];
    var twMarqueeHasMoved = false;
    var twMarqueePending = null;
    var twMarqueeMoveThreshold = 4;
    var twSuppressNextClick = false;
    var twIsInteractiveTarget = function(target) {
        var interactiveSelectors = ['button', 'input', 'select', 'textarea', '.fa-ellipsis-vertical', 'label', '[data-no-marquee]'];
        for (var i = 0; i < interactiveSelectors.length; i++) {
            if (target.closest(interactiveSelectors[i])) return true;
        }
        return false;
    };
    var twGetStartContext = function(target) {
        var startForm = target.closest('form[id^="panorama-project-batch-form"]');
        if (!startForm) return null;
        var container = startForm.closest('#panorama-project-root');
        if (!container) return null;
        var scrollContainer = target.closest('.overflow-y-auto, .overflow-x-auto');
        if (!scrollContainer) scrollContainer = container.querySelector('.overflow-y-auto, .overflow-x-auto') || container;
        return { form: startForm, container: container, scrollContainer: scrollContainer };
    };
    var twCollectSelectableItems = function(form) {
        var items = [];
        if (!form) return items;
        form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(cb){
            var item = cb.closest('.group') || cb.closest('tr');
            if (item) items.push({ element: item, checkbox: cb, initChecked: cb.checked });
        });
        return items;
    };
    var twBeginMarquee = function(ctx, startEvent) {
        twMarqueeScrollContainer = ctx.scrollContainer;
        twMarqueeIsSelecting = true;
        twMarqueeHasMoved = false;
        var containerRect = twMarqueeScrollContainer.getBoundingClientRect();
        twMarqueeStartX = startEvent.clientX - containerRect.left + (twMarqueeScrollContainer.scrollLeft || 0);
        twMarqueeStartY = startEvent.clientY - containerRect.top + (twMarqueeScrollContainer.scrollTop || 0);
        twMarqueeSelectableItems = twCollectSelectableItems(ctx.form);
        if (!twMarqueeDiv) {
            twMarqueeDiv = document.createElement('div');
            twMarqueeDiv.style.position = 'absolute';
            twMarqueeDiv.style.border = '1px solid rgba(59, 130, 246, 0.8)';
            twMarqueeDiv.style.backgroundColor = 'rgba(59, 130, 246, 0.2)';
            twMarqueeDiv.style.zIndex = '20';
            twMarqueeDiv.style.pointerEvents = 'none';
        }
        if (twMarqueeDiv.parentNode !== twMarqueeScrollContainer) {
            twMarqueeDiv.remove();
            twMarqueeScrollContainer.appendChild(twMarqueeDiv);
        }
        if (window.getComputedStyle(twMarqueeScrollContainer).position === 'static') {
            twMarqueeScrollContainer.style.position = 'relative';
        }
        twMarqueeDiv.style.left = twMarqueeStartX + 'px';
        twMarqueeDiv.style.top = twMarqueeStartY + 'px';
        twMarqueeDiv.style.width = '0px';
        twMarqueeDiv.style.height = '0px';
        twMarqueeDiv.style.display = 'block';
        if (!startEvent.ctrlKey && !startEvent.metaKey && !startEvent.shiftKey) {
            twMarqueeSelectableItems.forEach(function(item) {
                if (item.checkbox.checked) {
                    item.checkbox.checked = false;
                    item.checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                }
                item.initChecked = false;
            });
        }
    };
    document.addEventListener('mousedown', function(e) {
        if (e.button !== 0) return;
        var ctx = twGetStartContext(e.target);
        if (!ctx) return;
        if (twIsInteractiveTarget(e.target)) return;
        var rect = ctx.container.getBoundingClientRect();
        if (e.clientX > rect.right - 20) return;
        twMarqueePending = { ctx: ctx, startEvent: e, startClientX: e.clientX, startClientY: e.clientY };
        e.preventDefault();
    });
    var updateMarquee = function(e) {
        if (!twMarqueeIsSelecting) return;
        twMarqueeHasMoved = true;
        if (!twMarqueeScrollContainer) return;
        var currentScrollTop = twMarqueeScrollContainer.scrollTop || 0;
        var currentScrollLeft = twMarqueeScrollContainer.scrollLeft || 0;
        var containerRect = twMarqueeScrollContainer.getBoundingClientRect();
        var currentX = e.clientX - containerRect.left + currentScrollLeft;
        var currentY = e.clientY - containerRect.top + currentScrollTop;
        var left = Math.min(twMarqueeStartX, currentX);
        var top = Math.min(twMarqueeStartY, currentY);
        var width = Math.abs(currentX - twMarqueeStartX);
        var height = Math.abs(currentY - twMarqueeStartY);
        if (twMarqueeDiv) {
            twMarqueeDiv.style.left = left + 'px';
            twMarqueeDiv.style.top = top + 'px';
            twMarqueeDiv.style.width = width + 'px';
            twMarqueeDiv.style.height = height + 'px';
        }
        var marqueeRect = {
            left: containerRect.left + left - currentScrollLeft,
            top: containerRect.top + top - currentScrollTop,
            right: containerRect.left + left - currentScrollLeft + width,
            bottom: containerRect.top + top - currentScrollTop + height
        };
        twMarqueeSelectableItems.forEach(function(item) {
            var r = item.element.getBoundingClientRect();
            var intersect = !(r.right < marqueeRect.left || r.left > marqueeRect.right || r.bottom < marqueeRect.top || r.top > marqueeRect.bottom);
            var isChecked = false;
            if (e.ctrlKey || e.metaKey || e.shiftKey) {
                isChecked = item.initChecked || intersect;
            } else {
                isChecked = intersect;
            }
            if (item.checkbox.checked !== isChecked) {
                item.checkbox.checked = isChecked;
                item.checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    };
    document.addEventListener('mousemove', function(e) {
        if (!twMarqueeIsSelecting && twMarqueePending) {
            var dx = Math.abs(e.clientX - twMarqueePending.startClientX);
            var dy = Math.abs(e.clientY - twMarqueePending.startClientY);
            if (dx >= twMarqueeMoveThreshold || dy >= twMarqueeMoveThreshold) {
                twBeginMarquee(twMarqueePending.ctx, twMarqueePending.startEvent);
                twMarqueePending = null;
            }
        }
        updateMarquee(e);
    });
    var lastMouseEvent = null;
    document.addEventListener('mousemove', function(e) { lastMouseEvent = e; }, true);
    document.addEventListener('scroll', function(e) {
        if (twMarqueeIsSelecting && lastMouseEvent) {
            updateMarquee(lastMouseEvent);
        }
    }, true);
    document.addEventListener('mouseup', function(e) {
        if (twMarqueePending && !twMarqueeIsSelecting) {
            var ctx = twMarqueePending.ctx;
            if (!twIsInteractiveTarget(e.target) && !e.target.closest('input[type="checkbox"][name^="selected_"]')) {
                var item = e.target.closest('.group, tr');
                if (item && ctx.form.contains(item)) {
                    var cb = item.querySelector('input[type="checkbox"][name^="selected_"]');
                    if (cb) {
                        cb.checked = !cb.checked;
                        cb.dispatchEvent(new Event('change', { bubbles: true }));
                        twSuppressNextClick = true;
                        e.preventDefault();
                    }
                } else if (!item) {
                    var cbs = ctx.form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
                    if (cbs.length > 0) {
                        cbs.forEach(function(cb) {
                            cb.checked = false;
                            cb.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        twSuppressNextClick = true;
                        e.preventDefault();
                    }
                }
            }
            twMarqueePending = null;
            return;
        }
        if (!twMarqueeIsSelecting) return;
        twMarqueeIsSelecting = false;
        if (twMarqueeDiv) {
            twMarqueeDiv.style.display = 'none';
        }
        twMarqueePending = null;
        twMarqueeSelectableItems = [];
        twMarqueeScrollContainer = null;
    });
    document.addEventListener('click', function(e) {
        if (!twSuppressNextClick) return;
        twSuppressNextClick = false;
        e.preventDefault();
        e.stopPropagation();
    }, true);
}

if (!window.twCheckboxStyleBound) {
    window.twCheckboxStyleBound = true;
    document.addEventListener('change', function(e) {
        if (e.target && e.target.type === 'checkbox' && e.target.name && e.target.name.startsWith('selected_')) {
            var label = e.target.closest('label');
            if (label && label.classList.contains('group-hover:opacity-100')) {
                if (e.target.checked) {
                    label.classList.remove('opacity-0');
                } else {
                    label.classList.add('opacity-0');
                }
            }
            var card = e.target.closest('.group');
            if (card && card.classList.contains('rounded-xl') && card.tagName === 'DIV') {
                if (e.target.checked) {
                    card.classList.add('border-primary', 'ring-1', 'ring-inset', 'ring-primary');
                    card.classList.remove('border-gray-200');
                } else {
                    card.classList.remove('border-primary', 'ring-1', 'ring-inset', 'ring-primary');
                    card.classList.add('border-gray-200');
                }
            }
            var tr = e.target.closest('tr');
            if (tr) {
                if (e.target.checked) {
                    tr.classList.add('bg-blue-50/50');
                } else {
                    tr.classList.remove('bg-blue-50/50');
                }
            }
            var form = e.target.closest('form[id^="panorama-project-batch-form"]');
            if (form && window.syncPanoramaProjectAllChecker) {
                window.syncPanoramaProjectAllChecker(form);
            }
            if (form && window.syncPanoramaProjectBatchButtons) {
                window.syncPanoramaProjectBatchButtons();
            }
        }
        if (window.syncPanoramaProjectClipboardUI) {
            window.syncPanoramaProjectClipboardUI();
        }
    });
}
</script>
