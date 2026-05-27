<?php
$panoramaType = 'pano-image';
$folderId = isset($_GET['folder']) && $_GET['folder'] !== '' ? (int) $_GET['folder'] : null;
$search = trim((string) ($_GET['search'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'updated_desc'));
$viewMode = trim((string) ($_GET['view'] ?? 'list'));
if (!in_array($viewMode, ['list', 'thumb'], true)) {
    $viewMode = 'list';
}
$pickerMode = trim((string) ($_GET['picker_mode'] ?? ''));
$isScenePicker = ($isPicker ?? false) && $panoramaType === 'pano-image' && $pickerMode === 'scene';
$folders = [];
$files = [];
if (isset($contentService) && $contentService instanceof \App\WorkbenchContentService && isset($currentUser['id'])) {
    $folders = $contentService->listFolders((int) $currentUser['id'], $panoramaType);
    $files = $contentService->listFiles((int) $currentUser['id'], $panoramaType, $folderId, $search, $sort);
}
$folderMap = [];
foreach ($folders as $folderItem) {
    $folderMap[(int) $folderItem['id']] = $folderItem;
}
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
$children = [];
if ($search !== '') {
    $searchLower = mb_strtolower($search);
    $subtreeIds = [];
    if ($folderId === null) {
        foreach ($folders as $folderItem) {
            $subtreeIds[(int) $folderItem['id']] = true;
        }
    } else {
        $childrenMap = [];
        foreach ($folders as $folderItem) {
            $pid = $folderItem['parent_id'] !== null ? (int) $folderItem['parent_id'] : null;
            $key = $pid === null ? 'root' : (string) $pid;
            $childrenMap[$key][] = (int) $folderItem['id'];
        }
        $stack = [$folderId];
        $seen = [];
        while ($stack) {
            $id = array_pop($stack);
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $subtreeIds[$id] = true;
            $key = (string) $id;
            if (isset($childrenMap[$key])) {
                foreach ($childrenMap[$key] as $childId) {
                    $stack[] = $childId;
                }
            }
        }
    }
    foreach ($folders as $folderItem) {
        if ((int) $folderItem['id'] === $folderId) {
            continue;
        }
        if (isset($subtreeIds[(int) $folderItem['id']]) && mb_strpos(mb_strtolower((string) $folderItem['folder_name']), $searchLower) !== false) {
            $children[] = $folderItem;
        }
    }
} else {
    foreach ($folders as $folderItem) {
        $pid = $folderItem['parent_id'] !== null ? (int) $folderItem['parent_id'] : null;
        if ($pid === $folderId) {
            $children[] = $folderItem;
        }
    }
}

// 对文件夹进行排序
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

$directChildrenFolderNames = [];
foreach ($folders as $folderItem) {
    $pid = $folderItem['parent_id'] !== null ? (int) $folderItem['parent_id'] : null;
    if ($pid === $folderId) {
        $directChildrenFolderNames[] = (string) ($folderItem['folder_name'] ?? '');
    }
}
$directChildrenFileNames = [];
foreach ($files as $fileItem) {
    $fid = $fileItem['folder_id'] ?? null;
    $pid = $fid !== null ? (int) $fid : null;
    if ($pid === $folderId) {
        $directChildrenFileNames[] = (string) ($fileItem['file_name'] ?? '');
    }
}
$wbBase = $workbenchUrl($panoramaType);
$getFolderPathString = function ($fId) use ($folderMap): string {
    if ($fId === null || $fId === '') {
        return '根目录';
    }
    $path = [];
    $cursor = $folderMap[(int) $fId] ?? null;
    while ($cursor) {
        $path[] = (string) $cursor['folder_name'];
        $parentId = isset($cursor['parent_id']) && $cursor['parent_id'] !== null ? (int) $cursor['parent_id'] : null;
        $cursor = $parentId !== null && isset($folderMap[$parentId]) ? $folderMap[$parentId] : null;
    }
    $path[] = '根目录';
    return implode(' / ', array_reverse($path));
};
$buildPageUrl = static function (?int $targetFolderId, string $searchValue, string $sortValue, string $viewValue) use ($wbBase): string {
    $url = $wbBase;
    if ($targetFolderId !== null) {
        $url .= '&folder=' . rawurlencode((string) $targetFolderId);
    }
    if ($searchValue !== '') {
        $url .= '&search=' . rawurlencode($searchValue);
    }
    if ($sortValue !== '') {
        $url .= '&sort=' . rawurlencode($sortValue);
    }
    if ($viewValue !== '') {
        $url .= '&view=' . rawurlencode($viewValue);
    }
    return $url;
};
$formatSize = static function (int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $size = (float) max(0, $bytes);
    $index = 0;
    while ($size >= 1024 && $index < count($units) - 1) {
        $size /= 1024;
        $index++;
    }
    $precision = $index === 0 ? 0 : ($size >= 100 ? 0 : ($size >= 10 ? 1 : 2));
    return number_format($size, $precision) . ' ' . $units[$index];
};
?>
<style>
#panorama-media-root button,
#panorama-media-root a,
#panorama-media-root select,
#panorama-media-root input[type="checkbox"] {
    cursor: pointer;
}
#panorama-dialog-overlay button,
#panorama-dialog-overlay a,
#panorama-dialog-overlay [onclick],
#panorama-dialog-overlay [role="button"],
#panorama-preview-overlay button,
#panorama-preview-overlay a,
#panorama-preview-overlay [onclick],
#panorama-preview-overlay [role="button"] {
    cursor: pointer;
}
#panorama-dialog-body .tw-conflict-dialog button,
#panorama-dialog-body .tw-conflict-dialog [onclick] {
    cursor: pointer;
}
#panorama-media-root table tbody tr .action-buttons {
    opacity: 0;
    transition: opacity 0.2s ease;
}
#panorama-media-root table tbody tr:hover .action-buttons {
    opacity: 1;
}
/* 针对不支持 hover 的设备（如触摸屏） */
@media (hover: none) {
    #panorama-media-root table tbody tr .action-buttons {
        opacity: 0;
    }
    #panorama-media-root table tbody tr:active .action-buttons {
        opacity: 1;
    }
}
@media (min-width: 1455px) {
    #panorama-media-root .tw-wide-inline-flex {
        display: inline-flex !important;
    }
    #panorama-media-root .tw-wide-hidden {
        display: none !important;
    }
    #panorama-media-root .tw-wide-mobile-only {
        display: none !important;
    }
    #panorama-media-root .tw-wide-dropdown {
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
    #panorama-media-root #panorama-toolbar-dropdown > button:not(.hidden) {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 2.5rem !important;
        line-height: 1 !important;
    }
    #panorama-media-root #panorama-toolbar-dropdown > button i {
        line-height: 1 !important;
    }
    #panorama-media-root #panorama-sort-select {
        height: 2.5rem;
    }
}
#panorama-media-root .panorama-progress-circle {
    --progress: 0;
    position: relative;
    width: 48px;
    height: 48px;
    border-radius: 9999px;
    background: conic-gradient(rgb(37 99 235) calc(var(--progress) * 1%), rgb(229 231 235) 0);
}
#panorama-media-root .panorama-progress-circle::after {
    content: '';
    position: absolute;
    inset: 4px;
    border-radius: 9999px;
    background: #fff;
}
#panorama-media-root .panorama-progress-text {
    position: absolute;
    inset: 0;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 600;
    color: #2563eb;
}
#panorama-media-root .panorama-progress-circle.error {
    background: conic-gradient(rgb(220 38 38) 100%, rgb(254 226 226) 0);
}
#panorama-media-root .panorama-progress-circle.error .panorama-progress-text {
    color: #dc2626;
}
#panorama-media-root .panorama-progress-circle.done {
    background: conic-gradient(rgb(22 163 74) 100%, rgb(220 252 231) 0);
}
#panorama-media-root .panorama-progress-circle.done .panorama-progress-text {
    color: #16a34a;
}
#panorama-preview-overlay {
    transition: opacity 220ms ease, padding 220ms ease;
}
#panorama-preview-panel {
    transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease, max-width 220ms ease, height 220ms ease, border-radius 220ms ease;
    will-change: transform, opacity, max-width, height, border-radius;
    backface-visibility: hidden;
}
#panorama-preview-body {
    transition: height 220ms ease;
}
#panorama-preview-overlay.panorama-preview-overlay-max {
    padding: 0;
}
#panorama-preview-panel.panorama-preview-panel-max {
    max-width: 100vw;
    height: 100vh;
    border-radius: 0;
}
#panorama-preview-body.panorama-preview-body-max {
    height: calc(100vh - 73px);
}
</style>
<div
    id="panorama-media-root"
    class="h-full min-h-0 flex flex-col select-none"
    data-base-url="<?php echo htmlspecialchars($wbBase, ENT_QUOTES, 'UTF-8'); ?>"
    data-level-name="<?php echo htmlspecialchars((string) json_encode(['folders' => $directChildrenFolderNames, 'files' => $directChildrenFileNames], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>"
    data-current-folder="<?php echo htmlspecialchars($folderId === null ? '' : (string) $folderId, ENT_QUOTES, 'UTF-8'); ?>"
    data-current-search="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
    data-current-sort="<?php echo htmlspecialchars($sort, ENT_QUOTES, 'UTF-8'); ?>"
    data-current-view="<?php echo htmlspecialchars($viewMode, ENT_QUOTES, 'UTF-8'); ?>"
>
    <div class="flex items-center gap-1 sm:gap-2 justify-between mb-5 flex-shrink-0">
        <form id="panorama-search-form" class="flex items-center gap-1 sm:gap-2 flex-1 min-w-0">
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                </div>
                <input type="text" id="panorama-search-input" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" class="pl-8 sm:pl-9 pr-2 sm:pr-4 h-9 sm:h-10 border border-gray-300 rounded-lg text-base sm:text-sm w-full focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="搜索文件">
            </div>
            <button type="submit" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm whitespace-nowrap">搜索</button>
        </form>
        <div class="flex items-center gap-1 sm:gap-2 flex-shrink-0 min-w-fit">
            <div class="hidden tw-wide-inline-flex items-center rounded-lg border border-gray-300 overflow-hidden shadow-sm bg-white">
                <button type="button" class="w-10 h-9 inline-flex items-center justify-center transition-colors <?php echo $viewMode === 'list' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" title="列表模式" onclick="switchPanoramaView('list')">
                    <i class="fa-solid fa-list"></i>
                </button>
                <button type="button" class="w-10 h-9 inline-flex items-center justify-center border-l border-gray-300 transition-colors <?php echo $viewMode === 'thumb' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" title="缩略图模式" onclick="switchPanoramaView('thumb')">
                    <i class="fa-solid fa-th-large"></i>
                </button>
            </div>
            <div class="hidden tw-wide-inline-flex items-center gap-2">
                <label for="panorama-sort-select" class="text-sm text-gray-600 hidden sm:inline-block">排序:</label>
                <select id="panorama-sort-select" class="px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyPanoramaSort(this.value)">
                    <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                    <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                    <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                    <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                </select>
            </div>
            <div class="relative">
                <button type="button" class="tw-wide-hidden px-2.5 sm:px-3.5 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm whitespace-nowrap" onclick="togglePanoramaDropdown(this, event)">
                    <i class="fa-solid fa-ellipsis-vertical mr-0.5 sm:mr-1"></i>更多操作
                </button>
                <div id="panorama-toolbar-dropdown" class="tw-media-dropdown tw-wide-dropdown hidden absolute right-0 top-full mt-1 w-fit bg-white rounded-lg shadow-xl border border-gray-100 py-1 z-50 flex flex-col" onclick="if(window.innerWidth < 1455){var t=event&&event.target;if(t&&t.closest&&t.closest('.tw-dropdown-keep-open')){return;}var menu=this;setTimeout(function(){menu.classList.add('hidden');},0)}">
                    <div class="tw-wide-mobile-only px-3 py-2 border-b border-gray-100 space-y-2">
                        <div class="text-xs text-gray-500">视图</div>
                        <div class="inline-flex items-center rounded-lg border border-gray-300 overflow-hidden shadow-sm bg-white">
                            <button type="button" class="w-16 h-8 inline-flex items-center justify-center text-xs transition-colors <?php echo $viewMode === 'list' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" onclick="switchPanoramaView('list')">列表</button>
                            <button type="button" class="w-16 h-8 inline-flex items-center justify-center text-xs border-l border-gray-300 transition-colors <?php echo $viewMode === 'thumb' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" onclick="switchPanoramaView('thumb')">缩略图</button>
                        </div>
                        <div class="text-xs text-gray-500">排序</div>
                        <select class="tw-dropdown-keep-open w-full px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyPanoramaSort(this.value)">
                            <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                            <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                            <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                            <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                            <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                            <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                        </select>
                    </div>
                    <button id="panorama-select-all-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all whitespace-nowrap" onclick="togglePanoramaSelection()"><i class="fa-regular fa-square-check mr-1 text-gray-400"></i><span>全选</span></button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all whitespace-nowrap" onclick="invertPanoramaSelection()"><i class="fa-solid fa-arrow-right-arrow-left mr-1 text-gray-400"></i>反选</button>
                    <button id="panorama-copy-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="copyPanoramaItems()" disabled><i class="fa-regular fa-copy mr-1 text-gray-400"></i>复制</button>
                    <button id="panorama-cut-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="cutPanoramaItems()" disabled><i class="fa-solid fa-scissors mr-1 text-gray-400"></i>剪切</button>
                    <button id="panorama-paste-btn" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="pastePanoramaItems()" disabled>
                        <i class="fa-solid fa-paste mr-1 text-gray-400"></i><span class="relative inline-block pr-2">粘贴<span id="panorama-paste-dot" class="absolute -top-1 right-0 w-2.5 h-2.5 bg-red-500 rounded-full hidden"></span></span>
                    </button>
                    <button id="panorama-clear-clipboard-btn" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="clearPanoramaClipboard()"><i class="fa-solid fa-eraser mr-1 text-gray-400"></i>清空剪贴板</button>
                    <button id="panorama-batch-delete-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:border-red-200 min-[1455px]:active:scale-95 transition-all whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="runPanoramaBatchDelete()" disabled><i class="fa-solid fa-trash mr-1"></i>批量删除</button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all whitespace-nowrap" onclick="openPanoramaFolderModal()"><i class="fa-solid fa-folder-plus mr-1 text-gray-400"></i>新建文件夹</button>
                </div>
            </div>
            <button type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-primary text-white rounded-lg text-sm hover:bg-primary/90 hover:shadow-md active:scale-95 transition-all shadow-sm whitespace-nowrap" onclick="openPanoramaUploadModal()"><i class="fa-solid fa-upload mr-0.5 sm:mr-1"></i>上传全景图</button>
            <?php if ($isPicker ?? false): ?>
            <button id="panorama-add-to-project-btn" type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-blue-500 text-white rounded-lg text-sm hover:bg-blue-600 hover:shadow-md active:scale-95 transition-all shadow-sm whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-blue-500 disabled:hover:shadow-sm disabled:active:scale-100" onclick="addSelectedPanoramaToProject()" disabled><i class="fa-solid fa-plus mr-0.5 sm:mr-1"></i>添加到项目</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="mb-4 text-sm text-gray-600 flex items-center gap-2 bg-gray-50/50 px-4 py-2.5 rounded-lg border border-gray-100 flex-shrink-0">
        <i class="fa-solid fa-home text-gray-400"></i>
        <a href="<?php echo htmlspecialchars($buildPageUrl(null, '', $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $folderId === null ? 'text-primary font-medium' : 'text-gray-500 hover:text-primary transition-colors'; ?>">根目录</a>
        <?php if ($folderBreadcrumbs): ?>
            <?php foreach ($folderBreadcrumbs as $index => $crumb): ?>
                <span class="text-gray-400">/</span>
                <?php if ($index === count($folderBreadcrumbs) - 1): ?>
                    <span class="text-primary font-medium"><?php echo htmlspecialchars((string) $crumb['folder_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($buildPageUrl((int) $crumb['id'], $search, $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="text-gray-500 hover:text-primary transition-colors"><?php echo htmlspecialchars((string) $crumb['folder_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form id="panorama-batch-form" class="flex-1 min-h-0 flex flex-col overflow-visible">
        <?php if ($viewMode === 'thumb'): ?>
            <div class="grid gap-3 overflow-y-auto p-1 pb-4 content-start flex-1 min-h-0" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">
                <?php if ($search !== ''): ?>
                    <a href="<?php echo htmlspecialchars($buildPageUrl($folderId, '', $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="w-full aspect-square bg-gray-50 rounded-lg border border-gray-200 flex flex-col items-center justify-center hover:bg-gray-100 transition-colors relative cursor-pointer">
                        <i class="fa-solid fa-reply text-gray-400 text-4xl mb-2"></i>
                        <div class="text-xs font-medium text-gray-600 truncate px-1 w-full text-center">退出搜索</div>
                    </a>
                <?php elseif ($folderId !== null): ?>
                    <a href="<?php echo htmlspecialchars($buildPageUrl($parentFolderId, $search, $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="group bg-white border border-dashed border-gray-300 rounded-xl p-4 hover:border-primary hover:shadow-md transition-all text-center flex flex-col items-center justify-center cursor-pointer" style="aspect-ratio: 1 / 1;">
                        <div class="w-12 h-12 rounded-full bg-transparent border border-gray-200 flex items-center justify-center mb-2">
                            <i class="fa-solid fa-arrow-up text-gray-400 text-2xl"></i>
                        </div>
                        <div class="text-sm font-medium text-gray-700">返回上一层</div>
                    </a>
                <?php endif; ?>

                <?php foreach ($children as $folderItem): ?>
                    <div class="group bg-white border border-gray-200 rounded-xl p-2 relative hover:border-amber-300 hover:shadow-md transition-all flex flex-col" style="aspect-ratio: 1 / 1;">
                        <?php if (!$isScenePicker): ?>
                        <label class="absolute top-3 left-3 z-20 bg-white/90 backdrop-blur rounded p-0.5 shadow-sm opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity cursor-pointer">
                            <input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folderItem['id']; ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 w-4 h-4 block panorama-select-checkbox cursor-pointer" onclick="event.stopPropagation()">
                        </label>
                        <?php endif; ?>
                        <a href="<?php echo htmlspecialchars($buildPageUrl((int) $folderItem['id'], $search, $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="flex-1 min-h-0 flex flex-col p-0">
                            <div class="flex-1 min-h-0 relative mb-2">
                                <div class="h-full bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">
                                    <i class="fa-solid fa-folder text-6xl text-amber-400 group-hover:scale-110 transition-transform duration-300"></i>
                                </div>
                            </div>
                        <div data-panorama-name class="text-xs font-medium text-gray-700 truncate px-1 w-full text-center" title="<?php echo htmlspecialchars((string) $folderItem['folder_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $folderItem['folder_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if ($search !== ''): ?>
                                <div class="text-[10px] text-gray-400 truncate px-1 w-full text-center mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($folderItem['parent_id']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($getFolderPathString($folderItem['parent_id']), ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </a>
                        <div class="absolute right-2 bottom-2 z-20 inline-flex items-center gap-1.5 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity">
                            <div class="hidden min-[1100px]:inline-flex items-center gap-1.5">
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center" onclick="event.preventDefault(); event.stopPropagation(); openPanoramaRenameFolderModal(<?php echo (int) $folderItem['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $folderItem['folder_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-red-500 border border-red-100 hover:bg-red-50 transition-colors shadow-sm flex items-center justify-center" onclick="event.preventDefault(); event.stopPropagation(); deletePanoramaFolders([<?php echo (int) $folderItem['id']; ?>], <?php echo htmlspecialchars((string) json_encode((string) $folderItem['folder_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            </div>
                            <button type="button" data-panorama-context-trigger="1" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center" onclick="openPanoramaItemContextMenu(this, event)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($files as $file): ?>
                    <?php $thumbSrc = !empty($file['thumb_path']) ? (string) $file['thumb_path'] : ''; ?>
                    <div class="group bg-white border border-gray-200 rounded-xl p-2 relative hover:border-primary/50 hover:shadow-md transition-all flex flex-col" style="aspect-ratio: 1 / 1;">
                        <label class="absolute top-3 left-3 z-20 bg-white/90 backdrop-blur rounded p-0.5 shadow-sm opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity">
                            <input type="checkbox" name="selected_ids[]" value="<?php echo (int) $file['id']; ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 w-4 h-4 block panorama-select-checkbox">
                        </label>
                        <div class="flex-1 min-h-0 relative mb-2 cursor-pointer" onclick="openPanoramaPreview(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)">
                        <div class="h-full bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">
                            <?php if ($thumbSrc !== ''): ?>
                                <img src="<?php echo htmlspecialchars($thumbSrc, ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-500" alt="" draggable="false">
                            <?php else: ?>
                                <div class="text-center p-2 w-full flex flex-col items-center justify-center h-full">
                                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mb-2"><i class="fa-solid fa-globe text-2xl text-blue-500"></i></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        </div>
                        <div class="absolute right-2 bottom-2 z-20 inline-flex items-center gap-1.5 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity">
                            <?php if ($isPicker ?? false): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-primary/90 text-white border border-primary hover:bg-primary transition-colors shadow-sm flex items-center justify-center" title="添加到项目" onclick="event.preventDefault(); event.stopPropagation(); insertPanoramaPickerAsset(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars((string) json_encode($thumbSrc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-plus"></i></button>
                            <?php endif; ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center" title="预览" onclick="openPanoramaPreview(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-eye"></i></button>
                            <button type="button" data-panorama-context-trigger="1" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center" onclick="openPanoramaItemContextMenu(this, event)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                        </div>
                        <div data-panorama-name class="text-xs font-medium text-gray-700 truncate px-1" title="<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if ($search !== ''): ?>
                            <div class="text-[10px] text-gray-400 truncate px-1 mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                        <div class="text-[10px] text-gray-400 truncate px-1 mt-0.5">大小: <?php echo htmlspecialchars($formatSize((int) ($file['file_size'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="hidden mt-2" data-panorama-upload-progress>
                            <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-primary w-0 transition-all duration-150" data-panorama-upload-progress-bar></div></div>
                            <div class="text-[11px] text-gray-500 mt-1" data-panorama-upload-progress-label>处理中... 0%</div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($children) && empty($files) && $search !== ''): ?>
                    <div class="col-span-full flex flex-col items-center justify-center py-20 text-gray-400" style="grid-column: 1 / -1;">
                        <i class="fa-solid fa-magnifying-glass text-4xl mb-4 opacity-50"></i>
                        <p class="text-sm">无搜索结果</p>
                    </div>
                <?php elseif (empty($children) && empty($files)): ?>
                    <div class="col-span-full flex flex-col items-center justify-center py-20 text-gray-400" style="grid-column: 1 / -1;">
                        <i class="fa-solid fa-folder-open text-4xl mb-4 opacity-50"></i>
                        <p class="text-sm">此文件夹为空</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm bg-white flex-1 flex flex-col min-h-0">
                <div class="overflow-x-auto overflow-y-auto flex-1 bg-white">
                    <table class="w-full text-sm text-left table-fixed">
                        <thead class="bg-gray-50 text-gray-500 font-medium border-b border-gray-200 sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-2.5 w-12 text-center">
                                    <input type="checkbox" class="rounded border-gray-300 text-primary focus:ring-primary/20" id="panorama-select-all-checkbox">
                                </th>
                                <th class="px-4 py-2.5 w-full">名称</th>
                                <th class="px-4 py-2.5 w-24 whitespace-nowrap hidden min-[1100px]:table-cell">类型</th>
                                <th class="px-4 py-2.5 w-44 whitespace-nowrap hidden min-[1100px]:table-cell">更新时间</th>
                                <th class="px-4 py-2.5 w-20 min-[1100px]:w-[340px] text-right whitespace-nowrap">操作</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            <?php if ($search !== ''): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-4 py-2.5 text-center"></td>
                                    <td class="px-4 py-2.5">
                                        <a href="<?php echo htmlspecialchars($buildPageUrl($folderId, '', $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="inline-flex items-center gap-3 font-medium text-gray-700 hover:text-primary transition-colors cursor-pointer">
                                            <span class="w-10 h-10 rounded-md bg-gray-50 border border-gray-200 inline-flex items-center justify-center">
                                                <i class="fa-solid fa-reply text-gray-400 text-xl"></i>
                                            </span>
                                            <span>退出搜索</span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell">-</td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell">-</td>
                                    <td class="px-4 py-2.5 text-right">-</td>
                                </tr>
                            <?php elseif ($folderId !== null): ?>
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-4 py-2.5 text-center"></td>
                                    <td class="px-4 py-2.5">
                                        <a href="<?php echo htmlspecialchars($buildPageUrl($parentFolderId, $search, $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="inline-flex items-center gap-3 font-medium text-gray-700 hover:text-primary transition-colors cursor-pointer">
                                            <span class="w-10 h-10 rounded-md bg-gray-50 border border-gray-200 inline-flex items-center justify-center">
                                                <i class="fa-solid fa-arrow-up text-gray-400 text-xl"></i>
                                            </span>
                                            <span>返回上一层</span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell">-</td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell">-</td>
                                    <td class="px-4 py-2.5 w-20 text-right whitespace-nowrap">-</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($children as $folderItem): ?>
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-4 py-2.5 text-center">
                                        <?php if (!$isScenePicker): ?>
                                        <input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folderItem['id']; ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 panorama-select-checkbox cursor-pointer" onclick="event.stopPropagation()">
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="flex items-center gap-3 w-full">
                                            <a href="<?php echo htmlspecialchars($buildPageUrl((int) $folderItem['id'], $search, $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="w-10 h-10 rounded-md bg-amber-50 border border-amber-100 flex items-center justify-center flex-shrink-0 cursor-pointer">
                                                <i class="fa-solid fa-folder text-amber-400 text-xl"></i>
                                            </a>
                                            <div class="flex flex-col min-w-0 flex-1">
                                                <a href="<?php echo htmlspecialchars($buildPageUrl((int) $folderItem['id'], $search, $sort, $viewMode), ENT_QUOTES, 'UTF-8'); ?>" data-panorama-name data-no-marquee class="truncate font-medium text-gray-800 hover:text-primary transition-colors cursor-pointer" title="<?php echo htmlspecialchars((string) $folderItem['folder_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $folderItem['folder_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                                                <?php if ($search !== ''): ?>
                                                    <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($folderItem['parent_id']), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($folderItem['parent_id']), ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                                <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5 text-left">
                                                    <div>类型: 文件夹</div>
                                                    <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $folderItem['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell">文件夹</td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $folderItem['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                        <div class="action-buttons hidden min-[1100px]:flex items-center gap-1.5 flex-nowrap whitespace-nowrap justify-end">
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm" onclick="openPanoramaRenameFolderModal(<?php echo (int) $folderItem['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $folderItem['folder_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm" onclick="deletePanoramaFolders([<?php echo (int) $folderItem['id']; ?>], <?php echo htmlspecialchars((string) json_encode((string) $folderItem['folder_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                        </div>
                                        <div class="min-[1100px]:hidden relative inline-block text-left">
                                            <button type="button" data-panorama-context-trigger="1" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center shadow-sm" onclick="openPanoramaItemContextMenu(this, event)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php foreach ($files as $file): ?>
                                <?php $thumbSrc = !empty($file['thumb_path']) ? (string) $file['thumb_path'] : ''; ?>
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-4 py-2.5 text-center">
                                        <input type="checkbox" name="selected_ids[]" value="<?php echo (int) $file['id']; ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 panorama-select-checkbox cursor-pointer" onclick="event.stopPropagation()">
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="flex items-center gap-3 w-full">
                                            <button type="button" class="w-10 h-10 rounded-md overflow-hidden bg-gray-100 border border-gray-200 flex-shrink-0" onclick="openPanoramaPreview(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <?php if ($thumbSrc !== ''): ?>
                                                    <img src="<?php echo htmlspecialchars($thumbSrc, ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" class="w-full h-full object-contain" alt="" draggable="false">
                                                <?php else: ?>
                                                    <span class="w-full h-full inline-flex items-center justify-center text-gray-400"><i class="fa-solid fa-globe"></i></span>
                                                <?php endif; ?>
                                            </button>
                                            <div class="flex flex-col min-w-0 flex-1">
                                                <span data-panorama-name class="truncate font-medium text-gray-800" title="<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <div class="text-[11px] text-gray-500 truncate mt-0.5 hidden min-[1100px]:block">大小: <?php echo htmlspecialchars($formatSize((int) ($file['file_size'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php if ($search !== ''): ?>
                                                    <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                                <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5 text-left">
                                                    <div>类型: 全景图片</div>
                                                    <div>大小: <?php echo htmlspecialchars($formatSize((int) ($file['file_size'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $file['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell">全景图片</td>
                                    <td class="px-4 py-2.5 hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $file['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                        <div class="action-buttons hidden min-[1100px]:flex items-center gap-1.5 flex-nowrap whitespace-nowrap justify-end">
                                            <?php if ($isPicker ?? false): ?>
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-primary text-white hover:bg-primary/90 transition-colors shadow-sm" onclick="insertPanoramaPickerAsset(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars((string) json_encode($thumbSrc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-plus mr-1"></i>添加到项目</button>
                                            <?php endif; ?>
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm" onclick="openPanoramaPreview(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-eye mr-1"></i>预览</button>
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm" onclick="openPanoramaRenameFileModal(<?php echo (int) $file['id']; ?>, <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="replacePanoramaFile(<?php echo (int) $file['id']; ?>, '<?php echo htmlspecialchars(pathinfo((string) $file['file_name'], PATHINFO_EXTENSION), ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-refresh mr-1"></i>替换</button>
                                            <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm" onclick="deletePanoramaFiles([<?php echo (int) $file['id']; ?>], <?php echo htmlspecialchars((string) json_encode((string) $file['file_name'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                        </div>
                                        <div class="min-[1100px]:hidden relative inline-block text-left">
                                            <button type="button" data-panorama-context-trigger="1" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center shadow-sm" onclick="openPanoramaItemContextMenu(this, event)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                        </div>
                                        <div class="hidden mt-2 w-full max-w-[120px] ml-auto" data-panorama-upload-progress>
                                            <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-primary w-0 transition-all duration-150" data-panorama-upload-progress-bar></div></div>
                                            <div class="text-[11px] text-gray-500 mt-1" data-panorama-upload-progress-label>处理中... 0%</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($children) && empty($files) && $search !== ''): ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="flex flex-col items-center justify-center py-20 text-gray-400">
                                            <i class="fa-solid fa-magnifying-glass text-4xl mb-4 opacity-50"></i>
                                            <p class="text-sm">无搜索结果</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php elseif (empty($children) && empty($files)): ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="flex flex-col items-center justify-center py-20 text-gray-400">
                                            <i class="fa-solid fa-folder-open text-4xl mb-4 opacity-50"></i>
                                            <p class="text-sm">此文件夹为空</p>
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

<div id="panorama-context-menu-folder-template" class="hidden">
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-folder-open w-4 mr-2 text-center text-gray-400"></i>打开</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil w-4 mr-2 text-center text-gray-400"></i>重命名</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-regular fa-copy w-4 mr-2 text-center text-gray-400"></i>复制</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors w-4 mr-2 text-center text-gray-400"></i>剪切</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-red-600 hover:bg-red-50 transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash w-4 mr-2 text-center text-red-400"></i>删除</button>
</div>
<div id="panorama-context-menu-file-template" class="hidden">
    <?php if ($isPicker ?? false): ?>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-primary hover:bg-gray-50 transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="insert"><i class="fa-solid fa-plus w-4 mr-2 text-center"></i>添加到项目</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <?php endif; ?>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-eye w-4 mr-2 text-center text-gray-400"></i>预览</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil w-4 mr-2 text-center text-gray-400"></i>重命名</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="replace"><i class="fa-solid fa-refresh w-4 mr-2 text-center text-gray-400"></i>替换</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-regular fa-copy w-4 mr-2 text-center text-gray-400"></i>复制</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors w-4 mr-2 text-center text-gray-400"></i>剪切</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-location-dot w-4 mr-2 text-center text-gray-400"></i>打开所在位置</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-red-600 hover:bg-red-50 transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash w-4 mr-2 text-center text-red-400"></i>删除</button>
</div>
<div id="panorama-context-menu-multiple-template" class="hidden">
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-regular fa-copy w-4 mr-2 text-center text-gray-400"></i>复制</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors w-4 mr-2 text-center text-gray-400"></i>剪切</button>
    <div class="h-px bg-gray-100 my-1 mx-2"></div>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-red-600 hover:bg-red-50 transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash w-4 mr-2 text-center text-red-400"></i>批量删除</button>
</div>
<div id="panorama-context-menu-empty-template" class="hidden">
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="new-folder"><i class="fa-solid fa-folder-plus w-4 mr-2 text-center text-gray-400"></i>新建文件夹</button>
    <button type="button" class="flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="upload"><i class="fa-solid fa-upload w-4 mr-2 text-center text-gray-400"></i>上传全景图</button>
    <div class="h-px bg-gray-100 my-1 mx-2 hidden"></div>
    <button type="button" class="hidden flex items-center w-full text-left px-3 py-1.5 text-gray-700 hover:bg-gray-50 hover:text-primary transition-colors text-sm cursor-pointer whitespace-nowrap" data-action="paste"><i class="fa-solid fa-paste w-4 mr-2 text-center text-gray-400"></i>粘贴</button>
</div>

<div id="panorama-dialog-overlay" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 200;">
    <div id="panorama-dialog-panel" class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-semibold text-gray-800" id="panorama-dialog-title">操作</h3>
            <button id="panorama-dialog-close-btn" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition-colors" onclick="closePanoramaDialog()"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="px-6 py-5 text-sm text-gray-700" id="panorama-dialog-body"></div>
    </div>
</div>

<div id="panorama-preview-overlay" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm items-center justify-center p-6 opacity-0 transition-opacity duration-300" style="z-index: 210;">
    <div id="panorama-preview-panel" class="w-full max-w-5xl bg-white rounded-2xl overflow-hidden transform scale-95 opacity-0 transition-all duration-300 shadow-2xl">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-gray-900 truncate" id="panorama-preview-title">预览</h3>
            </div>
            <div class="flex items-center gap-1">
                <button id="panorama-preview-max-btn" type="button" class="w-9 h-9 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition-colors" title="最大化" aria-label="最大化预览" onclick="togglePanoramaPreviewMaximize()"><i class="fa-solid fa-expand"></i></button>
                <button type="button" class="w-9 h-9 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition-colors" onclick="closePanoramaPreview()"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>
        <div id="panorama-preview-body" class="bg-gray-950 h-[80vh] w-full flex items-center justify-center relative">
            <iframe id="panorama-preview-iframe" class="w-full h-full border-0 hidden" loading="lazy"></iframe>
            <div id="panorama-preview-empty" class="hidden text-gray-300 text-sm">暂无可预览缩略图</div>
        </div>
    </div>
</div>

<script>
(function() {
    var root = document.getElementById('panorama-media-root');
    if (!root) {
        return;
    }

    var dialogOverlay = document.getElementById('panorama-dialog-overlay');
    var dialogPanel = document.getElementById('panorama-dialog-panel');
    var dialogTitle = document.getElementById('panorama-dialog-title');
    var dialogBody = document.getElementById('panorama-dialog-body');
    var previewOverlay = document.getElementById('panorama-preview-overlay');
    var previewPanel = document.getElementById('panorama-preview-panel');
    var previewBody = document.getElementById('panorama-preview-body');
    var previewIframe = document.getElementById('panorama-preview-iframe');
    var previewTitle = document.getElementById('panorama-preview-title');
    var previewEmpty = document.getElementById('panorama-preview-empty');
    var previewMaxBtn = document.getElementById('panorama-preview-max-btn');
    var selectAllButton = document.getElementById('panorama-select-all-btn');
    var tableSelectAll = document.getElementById('panorama-select-all-checkbox');
    var toolbarDropdown = document.getElementById('panorama-toolbar-dropdown');
    var replaceLockActive = false;
    var previewMaxStateKey = 'panorama_preview_maximized';
    var panoramaThumbVersionKey = 'panorama_media_thumb_versions';
    var previewIsMaximized = false;
    var previewCacheBusters = Object.create(null);
    var currentPreviewId = null;
    try {
        previewIsMaximized = window.localStorage.getItem(previewMaxStateKey) === '1';
    } catch (e) {
        previewIsMaximized = false;
    }

    function handleReplaceBeforeUnload(event) {
        if (!replaceLockActive) {
            return;
        }
        event.preventDefault();
        event.returnValue = '全景图替换正在进行中，请勿关闭或刷新页面。';
        return event.returnValue;
    }

    function setReplaceLock(active) {
        replaceLockActive = !!active;
        if (replaceLockActive) {
            window.addEventListener('beforeunload', handleReplaceBeforeUnload);
        } else {
            window.removeEventListener('beforeunload', handleReplaceBeforeUnload);
        }
    }

    function persistPanoramaThumbVersion(fileId, version) {
        try {
            var raw = window.localStorage.getItem(panoramaThumbVersionKey);
            var map = {};
            if (raw) {
                map = JSON.parse(raw) || {};
            }
            map[String(fileId)] = String(version);
            window.localStorage.setItem(panoramaThumbVersionKey, JSON.stringify(map));
        } catch (e) {}
    }

    if (typeof window.syncWorkbenchStorageUsageFromDoc !== 'function') {
        window.syncWorkbenchStorageUsageFromDoc = function(doc) {
            if (!doc || !doc.querySelectorAll) return;
            var selectors = [
                '[data-storage-total-summary]',
                '[data-storage-total-detail]',
                '[data-storage-size="pano-image"]',
                '[data-storage-size="image"]',
                '[data-storage-size="video"]',
                '[data-storage-size="audio"]',
                '[data-storage-size="article"]'
            ];
            selectors.forEach(function(sel) {
                var srcNodes = doc.querySelectorAll(sel);
                var dstNodes = document.querySelectorAll(sel);
                if (!srcNodes.length || !dstNodes.length) return;
                var len = Math.min(srcNodes.length, dstNodes.length);
                for (var i = 0; i < len; i++) {
                    dstNodes[i].textContent = srcNodes[i].textContent;
                }
            });

            var srcModal = doc.querySelector('[data-modal="storage-detail"]');
            var dstModal = document.querySelector('[data-modal="storage-detail"]');
            if (!srcModal || !dstModal) return;
            var srcBarRoot = srcModal.querySelector('[data-storage-bar-root]');
            var dstBarRoot = dstModal.querySelector('[data-storage-bar-root]');
            if (srcBarRoot && dstBarRoot) {
                dstBarRoot.innerHTML = srcBarRoot.innerHTML;
            }
        };
    }

    function getCurrentFolder() {
        var value = root.getAttribute('data-current-folder') || '';
        return value === '' ? null : value;
    }

    function getCurrentSearch() {
        return root.getAttribute('data-current-search') || '';
    }

    function getCurrentSort() {
        return root.getAttribute('data-current-sort') || 'updated_desc';
    }

    function getCurrentView() {
        return root.getAttribute('data-current-view') || 'list';
    }

    function buildPageUrl(params) {
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        url.searchParams.set('wb', 'pano-image');
        url.searchParams.delete('_reload');
        var folder = Object.prototype.hasOwnProperty.call(params, 'folder') ? params.folder : getCurrentFolder();
        var search = Object.prototype.hasOwnProperty.call(params, 'search') ? params.search : getCurrentSearch();
        var sort = Object.prototype.hasOwnProperty.call(params, 'sort') ? params.sort : getCurrentSort();
        var view = Object.prototype.hasOwnProperty.call(params, 'view') ? params.view : getCurrentView();
        if (folder === null || folder === '') {
            url.searchParams.delete('folder');
        } else {
            url.searchParams.set('folder', folder);
        }
        if (search) {
            url.searchParams.set('search', search);
        } else {
            url.searchParams.delete('search');
        }
        if (sort) {
            url.searchParams.set('sort', sort);
        } else {
            url.searchParams.delete('sort');
        }
        if (view) {
            url.searchParams.set('view', view);
        } else {
            url.searchParams.delete('view');
        }
        return url.toString();
    }

    function setViewCookie(view) {
        document.cookie = 'wb_view_pano-image=' + encodeURIComponent(view) + '; path=/; max-age=31536000; SameSite=Lax';
    }

    function collectSelected() {
        var fileIds = [];
        var folderIds = [];
        root.querySelectorAll('input[name="selected_ids[]"]:checked').forEach(function(input) {
            fileIds.push(input.value);
        });
        root.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(input) {
            folderIds.push(input.value);
        });
        return { fileIds: fileIds, folderIds: folderIds };
    }

    function updateSelectionUi() {
        var selection = collectSelected();
        var total = selection.fileIds.length + selection.folderIds.length;
        var fileOnlyCount = selection.fileIds.length;
        var totalCheckboxes = root.querySelectorAll('.panorama-select-checkbox').length;
        var checkedCheckboxes = root.querySelectorAll('.panorama-select-checkbox:checked').length;
        var batchDeleteButton = document.getElementById('panorama-batch-delete-btn');
        var copyBtn = document.getElementById('panorama-copy-btn');
        var cutBtn = document.getElementById('panorama-cut-btn');
        var addToProjectBtn = document.getElementById('panorama-add-to-project-btn');
        
        if (batchDeleteButton) {
            batchDeleteButton.disabled = total === 0;
        }
        if (copyBtn) {
            copyBtn.disabled = total === 0;
        }
        if (cutBtn) {
            cutBtn.disabled = total === 0;
        }
        if (addToProjectBtn) {
            addToProjectBtn.disabled = fileOnlyCount < 1;
        }
        
        if (selectAllButton) {
            var selectAllText = selectAllButton.querySelector('span');
            var selectAllIcon = selectAllButton.querySelector('i');
            var isAllSelected = total > 0 && checkedCheckboxes === totalCheckboxes && totalCheckboxes > 0;
            if (selectAllText) {
                selectAllText.textContent = isAllSelected ? '取消全选' : '全选';
            }
            if (selectAllIcon) {
                selectAllIcon.className = isAllSelected ? 'fa-regular fa-square-minus mr-1 text-gray-400' : 'fa-regular fa-square-check mr-1 text-gray-400';
            }
        }
        if (tableSelectAll) {
            tableSelectAll.checked = totalCheckboxes > 0 && checkedCheckboxes === totalCheckboxes;
            tableSelectAll.indeterminate = checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes;
        }
    }

    window.togglePanoramaDropdown = function(trigger, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        toolbarDropdown = document.getElementById('panorama-toolbar-dropdown');
        if (!toolbarDropdown) {
            return;
        }
        var isHidden = toolbarDropdown.classList.contains('hidden');
        document.querySelectorAll('.tw-media-dropdown').forEach(function(dropdown) {
            dropdown.classList.add('hidden');
        });
        if (!isHidden) {
            toolbarDropdown.classList.add('hidden');
            return;
        }
        toolbarDropdown.classList.remove('hidden');
    };

    function openDialog(title, html, options) {
        var closeOnBackdrop = !(options && options.closeOnBackdrop === false);
        var hideClose = !!(options && options.hideClose);
        var lockClose = !!(options && options.lockClose);
        var closeBtn = document.getElementById('panorama-dialog-close-btn');
        dialogOverlay.setAttribute('data-close-on-backdrop', closeOnBackdrop ? '1' : '0');
        dialogOverlay.setAttribute('data-lock-close', lockClose ? '1' : '0');
        dialogTitle.textContent = title;
        dialogBody.innerHTML = html;
        if (closeBtn) {
            closeBtn.classList.toggle('hidden', hideClose);
        }
        dialogOverlay.classList.remove('hidden');
        dialogOverlay.classList.add('flex');
        void dialogOverlay.offsetWidth;
        dialogOverlay.classList.remove('opacity-0');
        dialogPanel.classList.remove('scale-95', 'opacity-0');
        dialogPanel.classList.add('scale-100', 'opacity-100');
    }

    function closeDialog(forceClose) {
        if (!forceClose && (dialogOverlay.getAttribute('data-lock-close') || '0') === '1') {
            return;
        }
        dialogOverlay.classList.add('opacity-0');
        dialogPanel.classList.remove('scale-100', 'opacity-100');
        dialogPanel.classList.add('scale-95', 'opacity-0');
        window.setTimeout(function() {
            dialogOverlay.classList.add('hidden');
            dialogOverlay.classList.remove('flex');
            dialogOverlay.setAttribute('data-lock-close', '0');
            dialogBody.innerHTML = '';
        }, 180);
    }

    function openPreview(id, name) {
        setPreviewMaximized(previewIsMaximized, false);
        previewTitle.textContent = name || '预览';
        if (id) {
            currentPreviewId = String(id);
            var previewSrc = <?php echo json_encode($routeUrl('/workbench', ['wb' => 'pano-image', 'action' => 'viewer', 'id' => '']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?> + encodeURIComponent(id);
            var cacheBuster = previewCacheBusters[currentPreviewId];
            if (cacheBuster) {
                previewSrc += '&_pv=' + encodeURIComponent(cacheBuster);
            }
            previewIframe.src = previewSrc;
            previewIframe.classList.remove('hidden');
            previewEmpty.classList.add('hidden');
        } else {
            currentPreviewId = null;
            previewIframe.src = '';
            previewIframe.classList.add('hidden');
            previewEmpty.classList.remove('hidden');
        }
        previewOverlay.classList.remove('hidden');
        previewOverlay.classList.add('flex');
        requestAnimationFrame(function() {
            previewOverlay.classList.remove('opacity-0');
            previewPanel.classList.remove('scale-95', 'opacity-0');
            previewPanel.classList.add('scale-100', 'opacity-100');
        });
    }

    function closePreview() {
        currentPreviewId = null;
        previewOverlay.classList.add('opacity-0');
        previewPanel.classList.remove('scale-100', 'opacity-100');
        previewPanel.classList.add('scale-95', 'opacity-0');
        window.setTimeout(function() {
            previewOverlay.classList.add('hidden');
            previewOverlay.classList.remove('flex');
            previewIframe.src = ''; // clear iframe
        }, 180);
    }

    function buildActionFormData(action) {
        var fd = new FormData();
        fd.append('action', action);
        var folder = getCurrentFolder();
        if (folder !== null) {
            fd.append('folder_id', folder);
        }
        return fd;
    }

    function requestAction(formData) {
        return fetch(buildPageUrl({}), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).then(function(resp) {
            return resp.json().catch(function() {
                throw new Error('服务器响应无效');
            });
        }).then(function(data) {
            if (!data || data.success !== true) {
                throw new Error(data && data.message ? data.message : '操作失败');
            }
            return data;
        });
    }

    function syncRootStateFrom(nextRoot) {
        ['data-current-folder', 'data-current-search', 'data-current-sort', 'data-current-view', 'data-level-name'].forEach(function(attr) {
            if (nextRoot.hasAttribute(attr)) {
                root.setAttribute(attr, nextRoot.getAttribute(attr) || '');
            } else {
                root.removeAttribute(attr);
            }
        });
    }

    function bindSelectionHandlers() {
        tableSelectAll = document.getElementById('panorama-select-all-checkbox');
        root.querySelectorAll('.panorama-select-checkbox').forEach(function(input) {
            input.addEventListener('change', updateSelectionUi);
        });
        if (tableSelectAll) {
            tableSelectAll.onchange = function() {
                var checked = tableSelectAll.checked;
                root.querySelectorAll('.panorama-select-checkbox').forEach(function(input) {
                    if (input.checked !== checked) {
                        input.checked = checked;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
                updateSelectionUi();
            };
        }
    }

    window.refreshPanoramaRoot = function(pushState) {
        var url = new URL(buildPageUrl({}));
        url.searchParams.set('_ajax', '1');
        return fetch(url.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
        }).then(function(resp) {
            return resp.text();
        }).then(function(html) {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var nextRoot = doc.getElementById('panorama-media-root');
            if (!nextRoot) {
                throw new Error('刷新列表失败');
            }
            root.innerHTML = nextRoot.innerHTML;
            if (typeof window.syncWorkbenchStorageUsageFromDoc === 'function') {
                window.syncWorkbenchStorageUsageFromDoc(doc);
            }
            syncRootStateFrom(nextRoot);
            bindSelectionHandlers();
            updateSelectionUi();
            updatePanoramaPasteButton();
            if (pushState) {
                window.history.replaceState({}, '', buildPageUrl({}));
            }
            if (window.panoramaAfterRootRefresh) {
                window.panoramaAfterRootRefresh();
            }
        });
    };

    window.switchPanoramaView = function(view) {
        setViewCookie(view);
        window.location.href = buildPageUrl({ view: view });
    };

    window.applyPanoramaSort = function(sort) {
        window.location.href = buildPageUrl({ sort: sort });
    };

    window.togglePanoramaSelection = function() {
        var checkboxes = root.querySelectorAll('.panorama-select-checkbox');
        var shouldCheck = Array.from(checkboxes).some(function(input) { return !input.checked; });
        checkboxes.forEach(function(input) {
            if (input.checked !== shouldCheck) {
                input.checked = shouldCheck;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        updateSelectionUi();
    };

    window.invertPanoramaSelection = function() {
        root.querySelectorAll('.panorama-select-checkbox').forEach(function(input) {
            input.checked = !input.checked;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        updateSelectionUi();
    };

    window.openPanoramaPreview = function(id, name) {
        openPreview(id, name);
    };

    function setPreviewMaximized(maximized, persistState) {
        previewIsMaximized = !!maximized;
        if (persistState !== false) {
            try {
                window.localStorage.setItem(previewMaxStateKey, previewIsMaximized ? '1' : '0');
            } catch (e) {}
        }
        if (!previewOverlay || !previewPanel || !previewBody) {
            return;
        }
        previewOverlay.classList.toggle('panorama-preview-overlay-max', previewIsMaximized);
        previewPanel.classList.toggle('panorama-preview-panel-max', previewIsMaximized);
        previewBody.classList.toggle('panorama-preview-body-max', previewIsMaximized);
        if (!previewMaxBtn) {
            return;
        }
        var icon = previewMaxBtn.querySelector('i');
        previewMaxBtn.title = previewIsMaximized ? '还原' : '最大化';
        previewMaxBtn.setAttribute('aria-label', previewIsMaximized ? '还原预览' : '最大化预览');
        if (icon) {
            icon.classList.toggle('fa-expand', !previewIsMaximized);
            icon.classList.toggle('fa-compress', previewIsMaximized);
        }
    }

    window.togglePanoramaPreviewMaximize = function() {
        setPreviewMaximized(!previewIsMaximized);
    };

    window.closePanoramaPreview = closePreview;
    window.closePanoramaDialog = closeDialog;

    window.openPanoramaFolderModal = function() {
        openDialog('新建文件夹', ''
            + '<form id="panorama-folder-form" class="space-y-4">'
            + '  <div>'
            + '    <label class="block text-sm font-medium text-gray-700 mb-2">文件夹名称</label>'
            + '    <input id="panorama-folder-name" type="text" class="w-full h-11 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none" placeholder="输入文件夹名称" required>'
            + '  </div>'
            + '  <div class="flex justify-end gap-3">'
            + '    <button type="button" class="px-4 h-10 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50" onclick="closePanoramaDialog()">取消</button>'
            + '    <button type="submit" class="px-4 h-10 rounded-lg bg-primary text-white hover:bg-primary/90">创建</button>'
            + '  </div>'
            + '</form>');
        var form = document.getElementById('panorama-folder-form');
        var input = document.getElementById('panorama-folder-name');
        if (input) {
            input.focus();
        }
        if (form) {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                var value = input ? input.value.trim() : '';
                if (!value) {
                    if (window.showTwModal) {
                        window.showTwModal({ type: 'error', title: '提示', message: '文件夹名称不能为空' });
                    } else {
                        showPanoramaToast('error', '提示', '文件夹名称不能为空');
                    }
                    return;
                }
                
                var levelNameRaw = root ? (root.getAttribute('data-level-name') || '') : '';
                var siblingFolders = [];
                try {
                    var parsed = levelNameRaw ? JSON.parse(levelNameRaw) : null;
                    if (parsed && Array.isArray(parsed.folders)) {
                        siblingFolders = parsed.folders;
                    }
                } catch (e) {}
                
                var hasDup = siblingFolders.some(function(n) {
                    return String(n || '').trim() === value;
                });
                
                if (hasDup) {
                    if (window.showTwModal) {
                        window.showTwModal({ type: 'error', title: '提示', message: '同一层级下文件夹名称不可重复' });
                    } else {
                        showPanoramaToast('error', '提示', '同一层级下文件夹名称不可重复');
                    }
                    return;
                }

                var fd = buildActionFormData('create_folder');
                fd.append('folder_name', value);
                requestAction(fd).then(function() {
                    closePanoramaDialog();
                    window.refreshPanoramaRoot(false).then(function() {
                        showPanoramaToast('success', '成功', '文件夹创建成功');
                    });
                }).catch(function(error) {
                    if (window.showTwModal) {
                        window.showTwModal({ type: 'error', title: '错误', message: error.message || '创建失败' });
                    } else {
                        showPanoramaToast('error', '错误', error.message || '创建失败');
                    }
                });
            });
        }
    };

    window.openPanoramaRenameFolderModal = function(id, name) {
        openDialog('重命名文件夹', ''
            + '<form id="panorama-rename-folder-form" class="space-y-4">'
            + '  <div>'
            + '    <label class="block text-sm font-medium text-gray-700 mb-2">文件夹名称</label>'
            + '    <input id="panorama-rename-folder-name" type="text" class="w-full h-11 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none" required>'
            + '  </div>'
            + '  <div class="flex justify-end gap-3">'
            + '    <button type="button" class="px-4 h-10 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50" onclick="closePanoramaDialog()">取消</button>'
            + '    <button type="submit" class="px-4 h-10 rounded-lg bg-primary text-white hover:bg-primary/90">保存</button>'
            + '  </div>'
            + '</form>', { closeOnBackdrop: false });
        var form = document.getElementById('panorama-rename-folder-form');
        var input = document.getElementById('panorama-rename-folder-name');
        if (input) {
            input.value = name || '';
            input.focus();
            input.select();
        }
        if (form) {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                var notify = function(type, title, message) {
                    var payload = { type: type || 'info', title: title || '提示', message: message || '' };
                    if (window.showTwModal) {
                        window.showTwModal(payload);
                        return;
                    }
                    if (window.showTwToast) {
                        window.showTwToast(payload);
                        return;
                    }
                    window.alert(payload.message || payload.title);
                };
                var value = input ? input.value.trim() : '';
                var originalName = String(name || '').trim();
                if (!value) {
                    notify('error', '提示', '文件夹名称不能为空');
                    return;
                }
                if (value === originalName) {
                    closePanoramaDialog();
                    return;
                }
                var levelNameRaw = root ? (root.getAttribute('data-level-name') || '') : '';
                var siblingFolders = [];
                try {
                    var parsed = levelNameRaw ? JSON.parse(levelNameRaw) : null;
                    if (parsed && Array.isArray(parsed.folders)) {
                        siblingFolders = parsed.folders;
                    }
                } catch (e) {}
                var hasDup = siblingFolders.some(function(n) {
                    var cur = String(n || '').trim();
                    if (!cur) return false;
                    if (cur !== value) return false;
                    return String(originalName || '').trim() === '' || cur !== String(originalName || '').trim();
                });
                if (hasDup) {
                    notify('error', '提示', '同一层级下文件夹名称不可重复');
                    return;
                }
                var fd = buildActionFormData('rename_folder');
                fd.set('folder_id', String(id));
                fd.append('new_name', value);
                requestAction(fd).then(function() {
                    closePanoramaDialog();
                    window.refreshPanoramaRoot(false).then(function() {
                        notify('success', '成功', '文件夹重命名成功');
                    });
                }).catch(function(error) {
                    notify('error', '错误', error.message || '重命名失败');
                });
            });
        }
    };

    window.openPanoramaRenameFileModal = function(id, name) {
        openDialog('重命名全景图片', ''
            + '<form id="panorama-rename-file-form" class="space-y-4">'
            + '  <div>'
            + '    <label class="block text-sm font-medium text-gray-700 mb-2">文件名称</label>'
            + '    <input id="panorama-rename-file-name" type="text" class="w-full h-11 px-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none" required>'
            + '  </div>'
            + '  <div class="flex justify-end gap-3">'
            + '    <button type="button" class="px-4 h-10 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50" onclick="closePanoramaDialog()">取消</button>'
            + '    <button type="submit" class="px-4 h-10 rounded-lg bg-primary text-white hover:bg-primary/90">保存</button>'
            + '  </div>'
            + '</form>', { closeOnBackdrop: false });
        var form = document.getElementById('panorama-rename-file-form');
        var input = document.getElementById('panorama-rename-file-name');
        var originalFullName = String(name || '').trim();
        var dot = originalFullName.lastIndexOf('.');
        var ext = '';
        var originalBase = originalFullName;
        if (dot > 0 && dot < originalFullName.length - 1) {
            originalBase = originalFullName.slice(0, dot);
            ext = originalFullName.slice(dot + 1);
        }
        if (input) {
            input.value = originalBase || '';
            input.focus();
            input.select();
        }
        if (form) {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                var notify = function(type, title, message) {
                    var payload = { type: type || 'info', title: title || '提示', message: message || '' };
                    if (window.showTwModal) {
                        window.showTwModal(payload);
                        return;
                    }
                    if (window.showTwToast) {
                        window.showTwToast(payload);
                        return;
                    }
                    window.alert(payload.message || payload.title);
                };
                var value = input ? input.value.trim() : '';
                var originalName = originalFullName;
                if (!value) {
                    notify('error', '提示', '文件名称不能为空');
                    return;
                }
                if (value.indexOf('.') !== -1) {
                    notify('error', '提示', '文件名不能包含后缀名');
                    return;
                }
                var finalName = value + (ext ? ('.' + ext) : '');
                if (finalName === originalName) {
                    closePanoramaDialog();
                    return;
                }
                var levelNameRaw = root ? (root.getAttribute('data-level-name') || '') : '';
                var siblingFiles = [];
                try {
                    var parsed = levelNameRaw ? JSON.parse(levelNameRaw) : null;
                    if (parsed && Array.isArray(parsed.files)) {
                        siblingFiles = parsed.files;
                    }
                } catch (e) {}
                var hasDup = siblingFiles.some(function(n) {
                    var cur = String(n || '').trim();
                    if (!cur) return false;
                    if (cur !== finalName) return false;
                    return String(originalName || '').trim() === '' || cur !== String(originalName || '').trim();
                });
                if (hasDup) {
                    notify('error', '提示', '同一层级下文件名不可重复');
                    return;
                }
                var fd = buildActionFormData('rename_file');
                fd.append('file_id', String(id));
                fd.append('new_name', finalName);
                requestAction(fd).then(function() {
                    closePanoramaDialog();
                    window.refreshPanoramaRoot(false).then(function() {
                        notify('success', '成功', '全景图片重命名成功');
                    });
                }).catch(function(error) {
                    notify('error', '错误', error.message || '重命名失败');
                });
            });
        }
    };

    window.replacePanoramaFile = function(id, originalExt) {
        var input = document.createElement('input');
        input.type = 'file';
        var expectedExt = (originalExt || '').toLowerCase().trim();
        if (expectedExt) {
            input.accept = '.' + expectedExt;
        } else {
            showPanoramaToast('error', '错误', '无法识别原文件格式，不能执行替换');
            return;
        }
        
        input.onchange = function(){
            if (!input.files || !input.files[0]) return;
            var file = input.files[0];
            var selectedName = file.name || '';
            var selectedExt = selectedName.indexOf('.') >= 0 ? selectedName.split('.').pop().toLowerCase() : '';
            if (!selectedExt || selectedExt !== expectedExt) {
                showPanoramaToast('error', '错误', '只能替换 .' + expectedExt + ' 格式文件');
                input.value = '';
                return;
            }
            
            // Show the upload dialog to display progress
            openDialog('替换全景图', ''
                + '<div class="space-y-5">'
                + '  <div id="panorama-replace-status" class="text-sm font-medium text-gray-700 text-center">准备上传...</div>'
                + '  <div class="flex items-center gap-3">'
                + '    <div class="flex-1">'
                + '      <div class="text-sm text-gray-600 truncate mb-1">' + escapeHtml(selectedName) + '</div>'
                + '      <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">'
                + '        <div id="panorama-replace-progress-bar" class="bg-primary h-2 rounded-full transition-all duration-300" style="width: 0%"></div>'
                + '      </div>'
                + '      <div id="panorama-replace-progress-text" class="text-xs text-gray-500 mt-1 text-right">0%</div>'
                + '    </div>'
                + '  </div>'
                + '</div>', { closeOnBackdrop: false, hideClose: true, lockClose: true });
                
            var statusEl = document.getElementById('panorama-replace-status');
            var barEl = document.getElementById('panorama-replace-progress-bar');
            var textEl = document.getElementById('panorama-replace-progress-text');
            setReplaceLock(true);
            
            function setProgress(percent, msg) {
                if (barEl) barEl.style.width = Math.max(0, Math.min(100, percent || 0)) + '%';
                if (textEl) textEl.textContent = msg || (Math.round(percent || 0) + '%');
            }
            function setStatusMsg(msg) {
                if (statusEl) statusEl.textContent = msg;
            }
            function closeReplaceDialog(delay) {
                window.setTimeout(function() {
                    dialogOverlay.setAttribute('data-lock-close', '0');
                    setReplaceLock(false);
                    closeDialog(true);
                }, Math.max(0, Number(delay) || 0));
            }
            
            // 1. Upload
            var fd = buildActionFormData('replace_panorama');
            fd.append('file_id', String(id));
            fd.append('panorama_file', file);
            if (window.__csrfToken && !fd.has('csrf_token')) {
                fd.append('csrf_token', window.__csrfToken);
            }
            var xhr = new XMLHttpRequest();
            xhr.open('POST', buildPageUrl({}), true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            if (window.__csrfToken) {
                xhr.setRequestHeader('X-CSRF-TOKEN', window.__csrfToken);
            }
            xhr.upload.addEventListener('progress', function(event) {
                if (event.lengthComputable) {
                    var percent = event.total > 0 ? Math.round((event.loaded / event.total) * 100) : 0;
                    setStatusMsg('正在上传替换文件...');
                    setProgress(percent, '上传 ' + percent + '%');
                }
            });
            xhr.addEventListener('load', function() {
                try {
                    var data = JSON.parse(xhr.responseText || '{}');
                    if (xhr.status < 200 || xhr.status >= 300 || !data.success || !data.task_id) {
                        setStatusMsg('上传失败：' + (data && data.message ? data.message : '请重试'));
                        setProgress(100, '上传失败');
                        barEl.classList.replace('bg-primary', 'bg-red-500');
                        closeReplaceDialog(3000);
                        return;
                    }
                    var taskId = String(data.task_id);
                    setStatusMsg('上传完成，开始处理切片...');
                    setProgress(0, '处理 0%');
                    
                    // 2. Process
                    var polling = null;
                    function stopPolling() {
                        if (polling) {
                            window.clearInterval(polling);
                            polling = null;
                        }
                    }
                    function poll() {
                        var progressUrl = new URL(buildPageUrl({}), window.location.origin);
                        progressUrl.searchParams.set('action', 'progress');
                        progressUrl.searchParams.set('task_id', String(taskId));
                        fetch(progressUrl.toString(), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        }).then(function(resp) {
                            return resp.json();
                        }).then(function(data) {
                            if (!data || typeof data.percent === 'undefined') return;
                            var processPercent = Math.max(0, Math.min(100, Number(data.percent) || 0));
                            setStatusMsg('正在处理：' + (data.message || '处理中'));
                            setProgress(processPercent, '处理 ' + processPercent + '%');
                        }).catch(function() {});
                    }
                    poll();
                    polling = window.setInterval(poll, 300);
                    
                    var processFd = new FormData();
                    processFd.append('action', 'process_task');
                    processFd.append('task_id', taskId);
                    fetch(buildPageUrl({}), {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: processFd
                    }).then(function(resp) {
                        return resp.json().catch(function() { throw new Error('处理响应解析失败'); });
                    }).then(function(pData) {
                        stopPolling();
                        if (!pData || pData.success !== true) {
                            throw new Error(pData && pData.message ? pData.message : '切片失败');
                        }
                        setStatusMsg('处理完成');
                        setProgress(100, '处理 100%');
                        var replacedId = String(id);
                        previewCacheBusters[replacedId] = String(Date.now());
                        persistPanoramaThumbVersion(replacedId, previewCacheBusters[replacedId]);
                        if (currentPreviewId === replacedId && !previewIframe.classList.contains('hidden')) {
                            previewIframe.src = <?php echo json_encode($routeUrl('/workbench', ['wb' => 'pano-image', 'action' => 'viewer', 'id' => '']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?> + encodeURIComponent(replacedId) + '&_pv=' + encodeURIComponent(previewCacheBusters[replacedId]);
                        }
                        setTimeout(function() {
                            closeReplaceDialog(0);
                            if (window.refreshPanoramaRoot) {
                                window.refreshPanoramaRoot(false).then(function() {
                                    showPanoramaToast('success', '成功', '全景图替换成功');
                                });
                            } else {
                                window.location.reload();
                            }
                        }, 500);
                    }).catch(function(error) {
                        stopPolling();
                        setStatusMsg('处理失败：' + (error && error.message ? error.message : '请重试'));
                        setProgress(100, '处理失败');
                        barEl.classList.replace('bg-primary', 'bg-red-500');
                        closeReplaceDialog(3000);
                    });
                    
                } catch (error) {
                    setStatusMsg('上传响应解析失败');
                    setProgress(100, '上传失败');
                    barEl.classList.replace('bg-primary', 'bg-red-500');
                    closeReplaceDialog(3000);
                }
            });
            xhr.addEventListener('error', function() {
                setStatusMsg('上传失败，请检查网络连接');
                setProgress(100, '上传失败');
                barEl.classList.replace('bg-primary', 'bg-red-500');
                closeReplaceDialog(3000);
            });
            xhr.send(fd);
        };
        input.click();
    };

    window.deletePanoramaFiles = function(ids, label) {
        window.openPanoramaDeleteDialog({
            ids: ids,
            folderIds: [],
            label: label,
            kind: 'file'
        });
    };

    window.deletePanoramaFolders = function(ids, label) {
        window.openPanoramaDeleteDialog({
            ids: [],
            folderIds: ids,
            label: label,
            kind: 'folder'
        });
    };

    window.copyPanoramaItems = function() {
        var selection = collectSelected();
        var currentFolder = getCurrentFolder();
        
        // 尝试从单项上下文获取（如果是通过右键菜单的单项操作）
        if (!selection.fileIds.length && !selection.folderIds.length && state.contextItem) {
            var item = state.contextItem;
            var itemType = item.getAttribute('data-panorama-item');
            if (itemType === 'folder') {
                selection.folderIds.push(item.getAttribute('data-folder-id'));
            } else if (itemType === 'file') {
                selection.fileIds.push(item.getAttribute('data-file-id'));
            }
        }
        
        if (!selection.fileIds.length && !selection.folderIds.length) return;
        
        sessionStorage.setItem('tw_clipboard', JSON.stringify({
            action: 'copy',
            module: 'media',
            mediaType: 'pano-image',
            sourceFolderId: currentFolder ? parseInt(currentFolder) : null,
            fileIds: selection.fileIds,
            folderIds: selection.folderIds
        }));
        updatePanoramaPasteButton();
    };

    window.cutPanoramaItems = function() {
        var selection = collectSelected();
        var currentFolder = getCurrentFolder();
        
        // 尝试从单项上下文获取（如果是通过右键菜单的单项操作）
        if (!selection.fileIds.length && !selection.folderIds.length && state.contextItem) {
            var item = state.contextItem;
            var itemType = item.getAttribute('data-panorama-item');
            if (itemType === 'folder') {
                selection.folderIds.push(item.getAttribute('data-folder-id'));
            } else if (itemType === 'file') {
                selection.fileIds.push(item.getAttribute('data-file-id'));
            }
        }
        
        if (!selection.fileIds.length && !selection.folderIds.length) return;
        
        sessionStorage.setItem('tw_clipboard', JSON.stringify({
            action: 'cut',
            module: 'media',
            mediaType: 'pano-image',
            sourceFolderId: currentFolder ? parseInt(currentFolder) : null,
            fileIds: selection.fileIds,
            folderIds: selection.folderIds
        }));
        updatePanoramaPasteButton();
    };

    window.clearPanoramaClipboard = function() {
        sessionStorage.removeItem('tw_clipboard');
        updatePanoramaPasteButton();
    };

    window.updatePanoramaPasteButton = function() {
        var clipStr = sessionStorage.getItem('tw_clipboard');
        var clip = clipStr ? JSON.parse(clipStr) : null;
        var pasteBtn = document.getElementById('panorama-paste-btn');
        var dot = document.getElementById('panorama-paste-dot');
        var clearBtn = document.getElementById('panorama-clear-clipboard-btn');
        var menu = document.getElementById('panorama-context-menu-enhanced');
        var emptyMenuPasteBtn = menu ? menu.querySelector('[data-group="empty"] button[data-action="paste"]') : null;
        var emptyMenuDivider = menu ? menu.querySelector('[data-group="empty"] [data-paste-divider]') : null;
        var currentFolder = getCurrentFolder();
        var folderId = currentFolder ? parseInt(currentFolder) : null;

        var canPaste = false;
        if (clip && clip.module === 'media' && clip.mediaType === 'pano-image') {
            var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(folderId));
            var isSelfOrDescendant = false;
            
            if (clip.folderIds && clip.folderIds.length > 0 && folderId !== null) {
                for (var i = 0; i < clip.folderIds.length; i++) {
                    var cid = parseInt(clip.folderIds[i]);
                    if (cid === folderId) {
                        isSelfOrDescendant = true;
                        break;
                    }
                    // TODO: Need server-side check for descendant, simple check for now
                }
            }
            
            canPaste = !isCutSameDir && !isSelfOrDescendant;
        }

        if (pasteBtn) {
            pasteBtn.disabled = !canPaste;
            if (clip && clip.module === 'media' && clip.mediaType === 'pano-image') pasteBtn.classList.remove('hidden');
            else pasteBtn.classList.add('hidden');
        }
        if (dot) {
            if (canPaste) dot.classList.remove('hidden');
            else dot.classList.add('hidden');
        }
        if (clearBtn) {
            if (clip && clip.module === 'media' && clip.mediaType === 'pano-image') clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }
        if (emptyMenuPasteBtn && emptyMenuDivider) {
            if (canPaste) {
                emptyMenuPasteBtn.classList.remove('hidden');
                emptyMenuDivider.classList.remove('hidden');
            } else {
                emptyMenuPasteBtn.classList.add('hidden');
                emptyMenuDivider.classList.add('hidden');
            }
        }
    };

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function(char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function splitPanoramaConflictDisplayName(name, itemType) {
        var text = String(name || '');
        if (itemType !== 'file') {
            return { base: text, ext: '' };
        }
        var lastDot = text.lastIndexOf('.');
        if (lastDot <= 0 || lastDot === text.length - 1) {
            return { base: text, ext: '' };
        }
        return {
            base: text.slice(0, lastDot),
            ext: text.slice(lastDot)
        };
    }

    function buildPanoramaConflictRenameName() {
        var input = document.getElementById('panorama-paste-rename');
        if (!input) return '';
        var value = String(input.value || '').trim();
        var ext = String(input.getAttribute('data-file-ext') || '');
        return value ? (value + ext) : '';
    }

    function openPanoramaPasteResolutionDialog(data) {
        var safeData = data || {};
        var isSingle = !!safeData.is_single;
        var singleName = safeData.single_name || '未命名项目';
        var singleType = safeData.single_type || '';
        var conflicts = Array.isArray(safeData.conflicts) ? safeData.conflicts : [];
        var html = '<div class="tw-conflict-dialog space-y-4 text-gray-700">';
        if (isSingle) {
            var singleNameParts = splitPanoramaConflictDisplayName(singleName, singleType);
            html += '<div class="text-base font-medium">目标目录存在同名对象：<span class="text-red-500">' + escapeHtml(singleName) + '</span></div>';
            html += '<div class="text-sm">请选择处理方式：</div>';
            html += '<input id="panorama-paste-rename" type="text" class="w-full px-4 py-2 border border-gray-300 rounded focus:border-primary outline-none" value="' + escapeHtml(singleNameParts.base) + '" data-file-ext="' + escapeHtml(singleNameParts.ext) + '" placeholder="输入新名称">';
            html += '<div class="flex justify-end gap-3 mt-4">';
            html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearPanoramaClipboard(); closePanoramaDialog()">取消操作</button>';
            html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pastePanoramaItems(\'skip\')">跳过</button>';
            html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pastePanoramaItems(\'overwrite\')">合并/覆盖</button>';
            html += '<button class="px-4 py-2 bg-primary text-white rounded hover:bg-primary/90" onclick="var n=buildPanoramaConflictRenameName(); window.pastePanoramaItems(\'rename\', n)">更改名称</button>';
            html += '</div>';
        } else {
            html += '<div class="text-base font-medium">目标目录存在同名文件夹或文件</div>';
            html += '<div class="text-sm">冲突列表：</div>';
            html += '<div class="max-h-32 overflow-y-auto text-sm text-gray-600 space-y-1 bg-gray-50 p-2 rounded">';
            conflicts.forEach(function(c) {
                html += '<div>' + escapeHtml(c.name) + ' (' + (c.type === 'file' ? '文件' : '文件夹') + ')</div>';
            });
            html += '</div>';
            html += '<div class="flex justify-end gap-3 mt-4">';
            html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearPanoramaClipboard(); closePanoramaDialog()">取消操作</button>';
            html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pastePanoramaItems(\'skip\')">跳过同名</button>';
            html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pastePanoramaItems(\'overwrite\')">合并/全部覆盖</button>';
            html += '</div>';
        }
        html += '</div>';
        openDialog('冲突处理', html);
    }

    window.pastePanoramaItems = function(resolution, newName) {
        var clipStr = sessionStorage.getItem('tw_clipboard');
        if (!clipStr) return;
        var clip = JSON.parse(clipStr);
        if (clip.module !== 'media' || clip.mediaType !== 'pano-image') return;
        var currentFolder = getCurrentFolder();
        
        var fd = new FormData();
        fd.append('action', 'paste_items');
        fd.append('clipboard_action', clip.action);
        if (currentFolder) fd.append('target_folder_id', currentFolder);
        clip.fileIds.forEach(function(id){ fd.append('selected_ids[]', id); });
        clip.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
        fd.append('resolution', resolution || 'none');
        if (newName) fd.append('rename_to', newName);

        fetch(buildPageUrl({}), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }).then(function(resp) {
            return resp.json().catch(function() {
                throw new Error('服务器响应无效');
            }).then(function(data) {
                if ((!resp.ok || data.success === false) && !(data && data.need_resolution)) {
                    throw new Error(data && data.message ? data.message : '操作失败');
                }
                return data;
            });
        }).then(function(data) {
            if (data && (data.need_resolution || ((data.success === false) && (data.single_name || (Array.isArray(data.conflicts) && data.conflicts.length > 0))))) {
                openPanoramaPasteResolutionDialog(data);
            } else if (data.success) {
                clearPanoramaClipboard();
                if (window.closePanoramaDialog) {
                    window.closePanoramaDialog();
                }
                window.refreshPanoramaRoot(false).then(function() {
                    showPanoramaToast('success', '成功', data.message || '粘贴成功');
                }).catch(function(error) {
                    showPanoramaToast('error', '错误', error && error.message ? error.message : '刷新列表失败');
                });
            } else {
                showPanoramaToast('error', '错误', data.message || '操作失败');
            }
        }).catch(function(error) {
            console.error('粘贴请求失败', error);
            if (window.showTwModal) {
                window.showTwModal({ type: 'error', title: '提示', message: error && error.message ? error.message : '请求失败' });
            } else {
                showPanoramaToast('error', '错误', error && error.message ? error.message : '请求失败');
            }
        });
    };

    window.runPanoramaBatchDelete = function() {
        var selection = collectSelected();
        var total = selection.fileIds.length + selection.folderIds.length;
        if (total === 0) {
            return;
        }
        window.openPanoramaDeleteDialog({
            ids: selection.fileIds,
            folderIds: selection.folderIds,
            kind: 'batch'
        });
    };

    window.openPanoramaUploadModal = function() {
        openDialog('上传全景图', ''
            + '<form id="panorama-upload-form" class="space-y-5">'
            + '  <div id="panorama-upload-dropzone" class="rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 p-5 text-center transition-colors cursor-pointer">'
            + '    <div class="text-sm text-gray-700 mb-2">点击选择或拖拽 2:1 全景图到此处</div>'
            + '    <div class="text-xs text-blue-600 mb-3"><i class="fa-solid fa-check-circle mr-1"></i>支持 JPG / PNG / WEBP / TIF</div>'
            + '    <button id="panorama-upload-pick-btn" type="button" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-sm text-gray-700 hover:bg-gray-50">选择文件</button>'
            + '    <input id="panorama-upload-file-picker" type="file" accept=".jpg,.jpeg,.png,.webp,.tif,.tiff,image/jpeg,image/png,image/webp,image/tiff" multiple class="hidden">'
            + '  </div>'
            + '  <div id="panorama-upload-preview-container" class="hidden">'
            + '    <div class="text-sm font-medium text-gray-700 mb-2 flex justify-between items-center">'
            + '      <span>已选文件</span>'
            + '      <span id="panorama-upload-count" class="bg-blue-50 text-primary px-2 py-0.5 rounded-md text-xs"></span>'
            + '    </div>'
            + '    <div id="panorama-upload-preview-list" class="flex flex-col max-h-56 overflow-y-auto border border-gray-200 rounded-lg divide-y divide-gray-100"></div>'
            + '  </div>'
            + '  <div class="text-xs text-gray-500 leading-6">支持 JPG / PNG / WEBP / TIF，系统会自动切片并使用首层 F 面瓦片作为缩略图。</div>'
            + '  <div class="flex justify-end gap-3">'
            + '    <button type="button" class="px-4 h-10 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50" onclick="closePanoramaDialog()">关闭</button>'
            + '    <button type="submit" id="panorama-upload-submit" class="px-4 h-10 rounded-lg bg-primary text-white hover:bg-primary/90">开始上传</button>'
            + '  </div>'
            + '</form>');

        var form = document.getElementById('panorama-upload-form');
        var input = document.getElementById('panorama-upload-file-picker');
        var pickBtn = document.getElementById('panorama-upload-pick-btn');
        var dropzone = document.getElementById('panorama-upload-dropzone');
        var previewContainer = document.getElementById('panorama-upload-preview-container');
        var previewList = document.getElementById('panorama-upload-preview-list');
        var countEl = document.getElementById('panorama-upload-count');
        var submitEl = document.getElementById('panorama-upload-submit');
        var selectedFiles = [];
        var uploading = false;

        function setStatus() {}

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function(char) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
            });
        }

        function formatSize(bytes) {
            if (!bytes) return '0 B';
            var units = ['B', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(1024));
            return (bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 2) + ' ' + units[i];
        }

        function getExistingFileNameSet() {
            var levelRaw = root ? (root.getAttribute('data-level-name') || '') : '';
            var set = {};
            try {
                var parsed = levelRaw ? JSON.parse(levelRaw) : null;
                var files = parsed && Array.isArray(parsed.files) ? parsed.files : [];
                files.forEach(function(name) {
                    var n = String(name || '').trim();
                    if (n) set[n] = true;
                });
            } catch (e) {}
            return set;
        }

        function collectFileState() {
            var existing = getExistingFileNameSet();
            var seen = {};
            return selectedFiles.map(function(file, idx) {
                var name = String(file.name || '').trim();
                var duplicateInBatch = !!seen[name];
                var duplicateExisting = !!existing[name];
                seen[name] = true;
                return {
                    file: file,
                    idx: idx,
                    name: name,
                    duplicate: duplicateInBatch || duplicateExisting,
                    duplicateText: duplicateInBatch ? '列表中重名' : (duplicateExisting ? '目录中已存在同名文件' : '')
                };
            });
        }

        function syncInputWithSelectedFiles() {
            if (!input) return;
            var dt = new DataTransfer();
            selectedFiles.forEach(function(file) { dt.items.add(file); });
            input.files = dt.files;
        }

        function renderSelectedFiles() {
            if (!previewContainer || !previewList || !countEl || !submitEl) return;
            previewList.innerHTML = '';
            if (!selectedFiles.length) {
                previewContainer.classList.add('hidden');
                submitEl.disabled = false;
                submitEl.classList.remove('opacity-50', 'cursor-not-allowed');
                submitEl.title = '';
                return;
            }
            previewContainer.classList.remove('hidden');

            var items = collectFileState();
            var validCount = 0;
            var validTotalBytes = 0;
            var hasError = false;
            items.forEach(function(item) {
                if (!item.duplicate) {
                    validCount++;
                    validTotalBytes += Math.max(0, Number(item.file && item.file.size) || 0);
                }
                if (item.duplicate) hasError = true;
                var warnHtml = item.duplicate
                    ? '<span class="text-red-500 text-xs ml-2"><i class="fa-solid fa-exclamation-triangle mr-1"></i>' + escapeHtml(item.duplicateText || '存在同名文件') + '</span>'
                    : '';
                previewList.insertAdjacentHTML('beforeend', ''
                    + '<div id="panorama-upload-item-' + item.idx + '" class="relative overflow-hidden flex items-center px-3 py-2 ' + (item.duplicate ? 'bg-red-50' : 'bg-gray-50') + '">'
                    + '  <div id="panorama-upload-progress-' + item.idx + '" class="absolute inset-0 bg-primary/10 w-0 transition-all duration-200 hidden"></div>'
                    + '  <div class="relative z-10 flex items-center w-full">'
                    + '    <i class="fa-solid fa-image text-blue-500 mr-3"></i>'
                    + '    <div class="flex-1 min-w-0 pr-4">'
                    + '      <div class="text-sm font-medium text-gray-700 truncate" title="' + escapeHtml(item.name) + '">' + escapeHtml(item.name) + '</div>'
                    + '    </div>'
                    + '    <div class="text-xs ' + (item.duplicate ? 'text-red-500' : 'text-gray-500') + ' whitespace-nowrap mr-2">'
                    + '      <span>' + formatSize(item.file.size) + '</span>'
                    + '      <span id="panorama-upload-progress-text-' + item.idx + '" class="hidden ml-2 text-primary font-medium">0%</span>'
                    +      warnHtml
                    + '    </div>'
                    + '    <button type="button" class="text-gray-400 hover:text-red-500 w-6 h-6 inline-flex items-center justify-center rounded hover:bg-red-50" onclick="window.removePanoramaUploadFile(' + item.idx + ')" title="移除此文件"' + (uploading ? ' disabled' : '') + '>'
                    + '      <i class="fa-solid fa-xmark"></i>'
                    + '    </button>'
                    + '  </div>'
                    + '</div>');
            });

            var quotaBlocked = false;
            var quotaBlockMessage = '';
            if (window.getWorkbenchStorageQuotaState) {
                var quotaState = window.getWorkbenchStorageQuotaState();
                if (quotaState && !quotaState.isUnlimited) {
                    if (quotaState.usedBytes >= quotaState.limitBytes) {
                        quotaBlocked = true;
                        quotaBlockMessage = '当前已用空间已达到该用户组上限';
                    } else if (validTotalBytes > quotaState.availableBytes) {
                        quotaBlocked = true;
                        quotaBlockMessage = '本次上传体积将超出当前可用空间';
                    }
                }
            }

            if (quotaBlocked && !hasError) {
                countEl.innerHTML = '共 ' + selectedFiles.length + ' 个文件 <span class="text-red-500">· ' + escapeHtml(quotaBlockMessage) + '</span>';
            }

            if (hasError) {
                countEl.innerHTML = '<span class="text-red-500">' + validCount + '</span> / ' + selectedFiles.length + ' 个文件';
                submitEl.disabled = true;
                submitEl.classList.add('opacity-50', 'cursor-not-allowed');
                submitEl.title = '请先移除重名文件';
            } else {
                countEl.textContent = '共 ' + selectedFiles.length + ' 个文件';
                submitEl.disabled = uploading;
                submitEl.classList.toggle('opacity-50', uploading);
                submitEl.classList.toggle('cursor-not-allowed', uploading);
                submitEl.title = quotaBlocked ? quotaBlockMessage : '';
            }
        }

        window.removePanoramaUploadFile = function(indexToRemove) {
            if (uploading) return;
            if (indexToRemove < 0 || indexToRemove >= selectedFiles.length) return;
            selectedFiles.splice(indexToRemove, 1);
            syncInputWithSelectedFiles();
            renderSelectedFiles();
        };

        function setFileProgress(index, percent, statusText, isError) {
            var progressEl = document.getElementById('panorama-upload-progress-' + index);
            var progressText = document.getElementById('panorama-upload-progress-text-' + index);
            if (progressEl) {
                progressEl.classList.remove('hidden');
                progressEl.style.width = Math.max(0, Math.min(100, percent || 0)) + '%';
                progressEl.classList.toggle('bg-red-500/20', !!isError);
                progressEl.classList.toggle('bg-primary/10', !isError);
            }
            if (progressText) {
                progressText.classList.remove('hidden');
                progressText.textContent = statusText || (Math.round(percent || 0) + '%');
                progressText.classList.toggle('text-red-500', !!isError);
                progressText.classList.toggle('text-primary', !isError);
            }
        }

        function runConcurrentQueue(list, concurrency, worker) {
            return new Promise(function(resolve) {
                var total = Array.isArray(list) ? list.length : 0;
                if (!total) {
                    resolve();
                    return;
                }
                var limit = Math.max(1, Math.min(total, Number(concurrency) || 1));
                var nextIndex = 0;
                var active = 0;
                var completed = 0;
                function launchNext() {
                    while (active < limit && nextIndex < total) {
                        var currentIndex = nextIndex++;
                        active++;
                        Promise.resolve(worker(list[currentIndex], currentIndex, total)).catch(function() {
                            // 单任务失败不打断整体队列，由外层 worker 自行标记错误状态
                        }).finally(function() {
                            active--;
                            completed++;
                            if (completed >= total) {
                                resolve();
                                return;
                            }
                            launchNext();
                        });
                    }
                }
                launchNext();
            });
        }

        function uploadSingleFile(item, index, total) {
            return new Promise(function(resolve, reject) {
                var fd = buildActionFormData('upload');
                fd.append('panorama_file', item.file);
                if (window.__csrfToken && !fd.has('csrf_token')) {
                    fd.append('csrf_token', window.__csrfToken);
                }
                var xhr = new XMLHttpRequest();
                xhr.open('POST', buildPageUrl({}), true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                if (window.__csrfToken) {
                    xhr.setRequestHeader('X-CSRF-TOKEN', window.__csrfToken);
                }
                xhr.upload.addEventListener('progress', function(event) {
                    if (!event.lengthComputable) {
                        return;
                    }
                    var percent = event.total > 0 ? Math.round((event.loaded / event.total) * 100) : 0;
                    setStatus('正在上传第 ' + index + '/' + total + ' 张：' + item.file.name);
                    setFileProgress(item.idx, percent, '上传 ' + percent + '%');
                });
                xhr.addEventListener('load', function() {
                    try {
                        var data = JSON.parse(xhr.responseText || '{}');
                        if (xhr.status < 200 || xhr.status >= 300 || !data.success || !data.task_id) {
                            reject(new Error(data && data.message ? data.message : '上传失败'));
                            return;
                        }
                        setFileProgress(item.idx, 100, '上传 100%，等待处理');
                        resolve(String(data.task_id));
                    } catch (error) {
                        reject(new Error('上传响应解析失败'));
                    }
                });
                xhr.addEventListener('error', function() {
                    reject(new Error('上传失败，请检查网络连接'));
                });
                xhr.send(fd);
            });
        }

        function processSingleTask(item, taskId, index, total) {
            return new Promise(function(resolve, reject) {
                var polling = null;
                setStatus('第 ' + index + '/' + total + ' 张上传完成，开始处理：' + item.file.name);
                setFileProgress(item.idx, 0, '处理 0%');
                function stopPolling() {
                    if (polling) {
                        window.clearInterval(polling);
                        polling = null;
                    }
                }
                function poll() {
                    var progressUrl = new URL(buildPageUrl({}), window.location.origin);
                    progressUrl.searchParams.set('action', 'progress');
                    progressUrl.searchParams.set('task_id', String(taskId));
                    fetch(progressUrl.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    }).then(function(resp) {
                        return resp.json();
                    }).then(function(data) {
                        if (!data || typeof data.percent === 'undefined') {
                            return;
                        }
                        var processPercent = Math.max(0, Math.min(100, Number(data.percent) || 0));
                        setStatus('正在处理第 ' + index + '/' + total + ' 张：' + item.file.name + '，' + (data.message || '处理中'));
                        setFileProgress(item.idx, processPercent, '处理 ' + processPercent + '%');
                    }).catch(function() {});
                }
                poll();
                polling = window.setInterval(poll, 300);

                var fd = new FormData();
                fd.append('action', 'process_task');
                fd.append('task_id', taskId);
                fetch(buildPageUrl({}), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                }).then(function(resp) {
                    return resp.json().catch(function() {
                        throw new Error('处理响应解析失败');
                    });
                }).then(function(data) {
                    stopPolling();
                    if (!data || data.success !== true) {
                        throw new Error(data && data.message ? data.message : '切片失败');
                    }
                    setStatus('第 ' + index + '/' + total + ' 张处理完成：' + item.file.name);
                    setFileProgress(item.idx, 100, '处理 100%');
                    resolve(data);
                }).catch(function(error) {
                    stopPolling();
                    reject(error);
                });
            });
        }

        function appendFiles(files) {
            if (!files || !files.length) return;
            var incoming = Array.from(files);
            selectedFiles = selectedFiles.concat(incoming);
            syncInputWithSelectedFiles();
            renderSelectedFiles();
        }

        if (pickBtn && input) {
            pickBtn.addEventListener('click', function() {
                if (uploading) return;
                input.click();
            });
        }

        if (dropzone && input) {
            dropzone.addEventListener('click', function(event) {
                if (event.target && event.target.id === 'panorama-upload-pick-btn') return;
                if (uploading) return;
                input.click();
            });
            dropzone.addEventListener('dragover', function(event) {
                event.preventDefault();
                dropzone.classList.add('border-primary', 'bg-blue-50');
            });
            dropzone.addEventListener('dragleave', function(event) {
                event.preventDefault();
                dropzone.classList.remove('border-primary', 'bg-blue-50');
            });
            dropzone.addEventListener('drop', function(event) {
                event.preventDefault();
                dropzone.classList.remove('border-primary', 'bg-blue-50');
                if (uploading) return;
                var files = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files : null;
                appendFiles(files);
            });
        }

        if (input) {
            input.addEventListener('change', function() {
                appendFiles(input.files ? Array.from(input.files) : []);
                input.value = '';
            });
        }

        if (form) {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                if (!selectedFiles.length) {
                    showPanoramaToast('warning', '提示', '请先选择至少一张全景图');
                    return;
                }
                var items = collectFileState().filter(function(item) { return !item.duplicate; });
                if (!items.length) {
                    showPanoramaToast('warning', '提示', '请先移除重名文件');
                    return;
                }
                var incomingBytes = items.reduce(function(total, item) {
                    return total + Math.max(0, Number(item.file && item.file.size) || 0);
                }, 0);
                var startUpload = function() {
                    uploading = true;
                    submitEl.disabled = true;
                    submitEl.classList.add('opacity-50', 'cursor-not-allowed');
                    submitEl.title = '';
                    submitEl.textContent = '上传中...';
                    (async function() {
                    var hasError = false;
                    try {
                        var uploadConcurrency = Math.max(1, Math.min(8, Number(window.__panoramaUploadConcurrency || 3) || 3));
                        var processConcurrency = Math.max(1, Math.min(8, Number(window.__panoramaProcessConcurrency || <?php echo max(1, min(8, (int) ($siteSettings['pano_global_queue_concurrency'] ?? 1))); ?>) || <?php echo max(1, min(8, (int) ($siteSettings['pano_global_queue_concurrency'] ?? 1))); ?>));
                        var uploadedTasks = [];
                        var uploadDone = 0;
                        await runConcurrentQueue(items, uploadConcurrency, function(item, i, total) {
                            return uploadSingleFile(item, i + 1, total).then(function(taskId) {
                                uploadDone++;
                                uploadedTasks.push({ item: item, taskId: taskId, order: i });
                                setStatus('上传完成 ' + uploadDone + '/' + total + '，正在进入处理队列...');
                            }).catch(function(error) {
                                hasError = true;
                                setFileProgress(item.idx, 100, '上传失败', true);
                                setStatus('上传失败：' + item.file.name + '，' + (error && error.message ? error.message : '请重试'));
                            });
                        });
                        if (uploadedTasks.length > 0) {
                            uploadedTasks.sort(function(a, b) { return a.order - b.order; });
                            submitEl.textContent = '处理中...';
                            await runConcurrentQueue(uploadedTasks, processConcurrency, function(entry, i, total) {
                                return processSingleTask(entry.item, entry.taskId, i + 1, total).catch(function(error) {
                                    hasError = true;
                                    setFileProgress(entry.item.idx, 100, '处理失败', true);
                                    setStatus('处理失败：' + entry.item.file.name + '，' + (error && error.message ? error.message : '请重试'));
                                });
                            });
                        }
                        if (!hasError) {
                            setStatus('全部处理完成，正在刷新列表...');
                            window.setTimeout(function() {
                                if (window.refreshPanoramaRoot) {
                                    window.refreshPanoramaRoot(false).then(function() {
                                        closePanoramaDialog();
                                        showPanoramaToast('success', '成功', '上传并处理完成');
                                    }).catch(function() {
                                        window.location.reload();
                                    });
                                } else {
                                    window.location.reload();
                                }
                            }, 300);
                        } else {
                            uploading = false;
                            submitEl.disabled = false;
                            submitEl.classList.remove('opacity-50', 'cursor-not-allowed');
                            submitEl.textContent = '开始上传';
                            setStatus('部分文件上传失败，请处理后重试');
                        }
                    } catch (error) {
                        uploading = false;
                        submitEl.disabled = false;
                        submitEl.classList.remove('opacity-50', 'cursor-not-allowed');
                        submitEl.textContent = '开始上传';
                        showPanoramaToast('error', '错误', error.message || '上传失败');
                    }
                    })();
                };

                if (window.checkWorkbenchUploadQuota) {
                    window.checkWorkbenchUploadQuota(incomingBytes).then(function(result) {
                        if (!result || result.ok !== true) {
                            var message = result && result.message ? result.message : '当前空间不足，无法上传';
                            if (window.showTwModal) {
                                window.showTwModal({ type: 'warning', title: '空间不足', message: message });
                            } else {
                                showPanoramaToast('warning', '空间不足', message);
                            }
                            return;
                        }
                        startUpload();
                    }).catch(function(error) {
                        showPanoramaToast('error', '错误', error && error.message ? error.message : '空间配额检查失败，请重试');
                    });
                    return;
                }

                startUpload();
            });
        }
    };

    document.getElementById('panorama-search-form').addEventListener('submit', function(event) {
        event.preventDefault();
        var input = document.getElementById('panorama-search-input');
        var value = input ? input.value.trim() : '';
        window.location.href = buildPageUrl({ search: value });
    });

    bindSelectionHandlers();

    if (dialogOverlay) {
        dialogOverlay.addEventListener('click', function(event) {
            if (event.target === dialogOverlay) {
                if ((dialogOverlay.getAttribute('data-close-on-backdrop') || '1') !== '1') {
                    return;
                }
                closeDialog();
            }
        });
    }

    if (previewOverlay) {
        previewOverlay.addEventListener('click', function(event) {
            if (event.target === previewOverlay) {
                closePreview();
            }
        });
    }

    document.addEventListener('click', function(event) {
        toolbarDropdown = document.getElementById('panorama-toolbar-dropdown');
        if (toolbarDropdown && !event.target.closest('#panorama-toolbar-dropdown') && !event.target.closest('.tw-wide-hidden')) {
            toolbarDropdown.classList.add('hidden');
        }
    });

    document.addEventListener('keydown', function(event) {
        if (replaceLockActive) {
            var key = String(event.key || '').toLowerCase();
            if (key === 'escape' || key === 'f5' || ((event.ctrlKey || event.metaKey) && key === 'r')) {
                event.preventDefault();
                return;
            }
        }
        if (event.key === 'Escape') {
            closeDialog();
            closePreview();
            toolbarDropdown = document.getElementById('panorama-toolbar-dropdown');
            if (toolbarDropdown) {
                toolbarDropdown.classList.add('hidden');
            }
        }
    });

    updateSelectionUi();
})();
</script>
<script>
(function() {
    var root = document.getElementById('panorama-media-root');
    if (!root) {
        return;
    }

    var state = {
        processingCount: 0,
        uploadFinished: false,
        processingFailed: false,
        contextGroup: '',
        contextItem: null,
        contextTrigger: null
    };

    function getCurrentFolder() {
        var value = root.getAttribute('data-current-folder') || '';
        return value === '' ? '' : value;
    }

    function getCurrentSearch() {
        return root.getAttribute('data-current-search') || '';
    }

    function getCurrentSort() {
        return root.getAttribute('data-current-sort') || 'updated_desc';
    }

    function getCurrentView() {
        return root.getAttribute('data-current-view') || 'list';
    }

    function buildPageUrl(params) {
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        url.searchParams.set('wb', 'pano-image');
        url.searchParams.delete('_reload');
        var folder = Object.prototype.hasOwnProperty.call(params, 'folder') ? params.folder : getCurrentFolder();
        var search = Object.prototype.hasOwnProperty.call(params, 'search') ? params.search : getCurrentSearch();
        var sort = Object.prototype.hasOwnProperty.call(params, 'sort') ? params.sort : getCurrentSort();
        var view = Object.prototype.hasOwnProperty.call(params, 'view') ? params.view : getCurrentView();
        if (folder) {
            url.searchParams.set('folder', folder);
        } else {
            url.searchParams.delete('folder');
        }
        if (search) {
            url.searchParams.set('search', search);
        } else {
            url.searchParams.delete('search');
        }
        if (sort) {
            url.searchParams.set('sort', sort);
        } else {
            url.searchParams.delete('sort');
        }
        if (view) {
            url.searchParams.set('view', view);
        } else {
            url.searchParams.delete('view');
        }
        return url.toString();
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function(char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function showPanoramaToast(type, title, message) {
        var payload = {
            type: type || 'info',
            title: title || '提示',
            message: message || ''
        };
        if (window.showTwToast) {
            window.showTwToast(payload);
            return;
        }
        if (window.showTwModal) {
            window.showTwModal(payload);
            return;
        }
        window.alert(payload.message || payload.title);
    }

    function buildPanoramaDeleteFormData() {
        var fd = new FormData();
        fd.append('action', 'batch_delete');
        var currentFolder = getCurrentFolder();
        if (currentFolder !== null && currentFolder !== '') {
            fd.append('folder_id', currentFolder);
        }
        return fd;
    }

    function submitPanoramaDeleteRequest(formData) {
        return fetch(buildPageUrl({}), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).then(function(resp) {
            return resp.json().catch(function() {
                throw new Error('服务器响应无效');
            });
        }).then(function(data) {
            if (!data || data.success !== true) {
                var err = new Error(data && data.message ? data.message : '删除失败');
                err.code = data && data.code ? String(data.code) : '';
                err.blockedAssets = data && data.data && Array.isArray(data.data.blocked_assets) ? data.data.blocked_assets : [];
                throw err;
            }
            return data;
        });
    }

    window.panoramaPendingAction = window.panoramaPendingAction || {};
    window.panoramaAssetUsageState = window.panoramaAssetUsageState || { list: [], selectedFileId: 0 };

    function resolvePanoramaMediaUrl(path) {
        var raw = String(path || '').trim();
        if (!raw) return '';
        if (/^https?:\/\//i.test(raw)) return raw;
        return window.location.origin + (raw.charAt(0) === '/' ? raw : ('/' + raw));
    }

    function buildPanoramaProjectEditUrl(projectId) {
        var id = Number(projectId) || 0;
        if (!id) return '#';
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        url.searchParams.set('wb', 'panorama-editor');
        url.searchParams.set('project_id', String(id));
        url.searchParams.delete('folder');
        url.searchParams.delete('search');
        url.searchParams.delete('sort');
        url.searchParams.delete('view');
        url.searchParams.delete('_reload');
        return url.toString();
    }

    var panoramaAssetInUseMaximized = false;
    var panoramaAssetInUseMaxStateKey = 'panorama_asset_in_use_maximized';

    function readPanoramaAssetInUseMaxState() {
        try {
            return window.localStorage && window.localStorage.getItem(panoramaAssetInUseMaxStateKey) === '1';
        } catch (e) {
            return false;
        }
    }

    function persistPanoramaAssetInUseMaxState(maximized) {
        try {
            if (!window.localStorage) return;
            window.localStorage.setItem(panoramaAssetInUseMaxStateKey, maximized ? '1' : '0');
        } catch (e) {}
    }

    function applyPanoramaAssetInUseMaximized(maximized, persistState) {
        panoramaAssetInUseMaximized = !!maximized;
        if (persistState !== false) persistPanoramaAssetInUseMaxState(panoramaAssetInUseMaximized);
        var panel = document.getElementById('panorama-asset-in-use-panel');
        if (panel) {
            panel.classList.toggle('w-[800px]', !panoramaAssetInUseMaximized);
            panel.classList.toggle('h-[560px]', !panoramaAssetInUseMaximized);
            panel.classList.toggle('max-w-[95vw]', !panoramaAssetInUseMaximized);
            panel.classList.toggle('max-h-[90vh]', !panoramaAssetInUseMaximized);
            panel.classList.toggle('mx-4', !panoramaAssetInUseMaximized);
            panel.classList.toggle('rounded-xl', !panoramaAssetInUseMaximized);
            panel.classList.toggle('w-screen', panoramaAssetInUseMaximized);
            panel.classList.toggle('h-screen', panoramaAssetInUseMaximized);
            panel.classList.toggle('max-w-none', panoramaAssetInUseMaximized);
            panel.classList.toggle('max-h-none', panoramaAssetInUseMaximized);
            panel.classList.toggle('mx-0', panoramaAssetInUseMaximized);
            panel.classList.toggle('rounded-none', panoramaAssetInUseMaximized);
        }
        var icon = document.getElementById('panorama-asset-in-use-max-icon');
        if (icon) {
            icon.classList.toggle('fa-expand', !panoramaAssetInUseMaximized);
            icon.classList.toggle('fa-compress', panoramaAssetInUseMaximized);
        }
        var btn = document.getElementById('panorama-asset-in-use-max-btn');
        if (btn) {
            var label = panoramaAssetInUseMaximized ? '还原' : '最大化';
            btn.setAttribute('title', label);
            btn.setAttribute('aria-label', label);
        }
    }

    window.togglePanoramaAssetInUseMaximize = function() {
        applyPanoramaAssetInUseMaximized(!panoramaAssetInUseMaximized, true);
    };

    function renderPanoramaAssetUsageDetail(fileId) {
        var state = window.panoramaAssetUsageState || { list: [], selectedFileId: 0 };
        var targetId = Number(fileId) || 0;
        var selected = null;
        state.list.forEach(function(item) {
            if (Number(item && item.file_id || 0) === targetId) {
                selected = item;
            }
        });
        if (!selected && state.list.length) {
            selected = state.list[0];
        }
        if (!selected) return;
        window.panoramaAssetUsageState.selectedFileId = Number(selected.file_id || 0);

        var listEl = document.getElementById('panorama-asset-usage-list');
        if (listEl) {
            listEl.innerHTML = state.list.map(function(item) {
                var fId = Number(item && item.file_id || 0);
                var fName = escapeHtml(String(item && item.file_name || ('素材#' + fId)));
                var isSelected = fId === window.panoramaAssetUsageState.selectedFileId;
                if (isSelected) {
                    return ''
                        + '<button type="button" class="w-full text-left px-4 py-3 text-sm transition-colors bg-[#3b82f6] text-white flex items-center justify-between" onclick="renderPanoramaAssetUsageDetail(' + fId + ')">'
                        + '  <span class="truncate font-medium">素材: ' + fName + '</span>'
                        + '  <i class="fa-solid fa-angle-right shrink-0 ml-2"></i>'
                        + '</button>';
                } else {
                    return ''
                        + '<button type="button" class="w-full text-left px-4 py-3 text-sm transition-colors truncate bg-white text-gray-600 hover:bg-gray-50 border-b border-gray-100" onclick="renderPanoramaAssetUsageDetail(' + fId + ')">'
                        + '  素材: ' + fName
                        + '</button>';
                }
            }).join('');
        }

        var detailEl = document.getElementById('panorama-asset-usage-detail');
        if (!detailEl) return;
        var projects = Array.isArray(selected.projects) ? selected.projects : [];
        var projectCards = projects.map(function(project) {
            var projectName = escapeHtml(String(project && project.project_name || '未命名项目'));
            var editUrl = buildPanoramaProjectEditUrl(project && project.project_id);
            var coverUrl = resolvePanoramaMediaUrl(project && project.project_cover_thumb);
            var coverHtml = coverUrl
                ? ('<img src="' + escapeHtml(coverUrl) + '" alt="' + projectName + '" class="w-full h-full object-cover select-none" draggable="false">')
                : '<div class="w-full h-full bg-gray-100 text-gray-400 text-xs flex items-center justify-center">无封面</div>';
            return ''
                + '<div class="min-w-0 space-y-1.5 select-none">'
                + '  <div class="w-full aspect-square rounded overflow-hidden bg-gray-50">' + coverHtml + '</div>'
                + '  <div class="pt-1 flex items-center justify-between gap-3">'
                + '    <div class="min-w-0 text-sm text-gray-800 leading-5 truncate text-left" title="' + projectName + '">' + projectName + '</div>'
                + '    <a href="' + escapeHtml(editUrl) + '" class="shrink-0 text-[#3b82f6] hover:text-blue-600 hover:underline text-[13px] text-right cursor-pointer" target="_blank" rel="noopener noreferrer">编辑作品</a>'
                + '  </div>'
                + '</div>';
        }).join('');

        detailEl.innerHTML = ''
            + '<div class="flex items-baseline gap-2 mb-6">'
            + '  <h4 class="text-base font-bold text-gray-900">被如下项目占用</h4>'
            + '  <span class="text-[13px] text-gray-500">需要先取消关联后才能进行删除</span>'
            + '</div>'
            + '<div class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-4">'
            + (projectCards ? projectCards : '<div class="text-sm text-gray-500">暂无占用项目信息</div>')
            + '</div>';
    }

    function openPanoramaAssetInUseDialog(blockedAssets) {
        var list = Array.isArray(blockedAssets) ? blockedAssets : [];
        if (!list.length) {
            showPanoramaToast('error', '错误', '素材正在被项目占用，无法删除');
            return;
        }
        window.panoramaAssetUsageState = {
            list: list,
            selectedFileId: Number(list[0] && list[0].file_id || 0)
        };
        
        var overlay = document.getElementById('panorama-asset-in-use-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'panorama-asset-in-use-overlay';
            overlay.className = 'hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300 z-[250]';
            overlay.innerHTML = ''
                + '<div id="panorama-asset-in-use-panel" class="bg-white rounded-xl shadow-2xl w-[800px] max-w-[95vw] mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden flex flex-col h-[560px] max-h-[90vh]">'
                + '  <div class="px-6 py-4 flex items-center justify-between shrink-0">'
                + '    <h3 class="text-base font-bold text-gray-900">素材正在被项目使用中，无法删除</h3>'
                + '    <div class="flex items-center gap-1.5">'
                + '      <button id="panorama-asset-in-use-max-btn" type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors flex items-center justify-center" title="最大化" aria-label="最大化" onclick="togglePanoramaAssetInUseMaximize()"><i id="panorama-asset-in-use-max-icon" class="fa-solid fa-expand"></i></button>'
                + '      <button type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors flex items-center justify-center" onclick="closePanoramaAssetInUseDialog()"><i class="fa-solid fa-xmark text-lg"></i></button>'
                + '    </div>'
                + '  </div>'
                + '  <div class="border-t border-gray-100 flex flex-1 min-h-0">'
                + '    <div class="w-[220px] border-r border-gray-100 overflow-y-auto bg-white shrink-0" id="panorama-asset-usage-list"></div>'
                + '    <div class="flex-1 p-6 overflow-y-auto bg-white" id="panorama-asset-usage-detail"></div>'
                + '  </div>'
                + '  <div class="p-4 flex justify-end shrink-0 border-t border-gray-100">'
                + '    <button type="button" class="px-5 py-2 bg-white border border-gray-300 text-gray-700 rounded hover:bg-gray-50 transition-colors shadow-sm text-sm cursor-pointer" onclick="closePanoramaAssetInUseDialog()">我知道了</button>'
                + '  </div>'
                + '</div>';
            document.body.appendChild(overlay);
        }
        
        applyPanoramaAssetInUseMaximized(readPanoramaAssetInUseMaxState(), false);
        renderPanoramaAssetUsageDetail(window.panoramaAssetUsageState.selectedFileId);
        
        overlay.classList.remove('hidden');
        overlay.style.display = 'flex';
        void overlay.offsetWidth;
        overlay.classList.remove('opacity-0');
        document.getElementById('panorama-asset-in-use-panel').classList.remove('scale-95', 'opacity-0');
    }
    
    window.closePanoramaAssetInUseDialog = function() {
        var overlay = document.getElementById('panorama-asset-in-use-overlay');
        if (!overlay) return;
        overlay.classList.add('opacity-0');
        document.getElementById('panorama-asset-in-use-panel').classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            overlay.style.display = 'none';
            overlay.classList.add('hidden');
        }, 300);
    };

    window.openPanoramaAssetInUseDialog = openPanoramaAssetInUseDialog;
    window.renderPanoramaAssetUsageDetail = renderPanoramaAssetUsageDetail;

    window.openPanoramaDeleteDialog = function(options) {
        var safeOptions = options || {};
        var ids = Array.isArray(safeOptions.ids) ? safeOptions.ids.filter(Boolean) : [];
        var folderIds = Array.isArray(safeOptions.folderIds) ? safeOptions.folderIds.filter(Boolean) : [];
        var kind = safeOptions.kind || 'batch';
        var label = safeOptions.label || '';

        if (!ids.length && !folderIds.length) {
            return;
        }

        window.panoramaPendingAction.delete = {
            ids: ids,
            folderIds: folderIds,
            kind: kind,
            label: label
        };

        var summaryHtml = '';
        if (kind === 'file') {
            summaryHtml = ''
                + '<div class="text-base">确定删除这个全景图片吗？此操作不可恢复。</div>'
                + '<div class="text-sm text-gray-600">将删除 <span class="font-semibold text-gray-900 break-all">' + escapeHtml(label) + '</span></div>';
        } else if (kind === 'folder') {
            summaryHtml = ''
                + '<div class="text-base">确定删除这个文件夹吗？此操作不可恢复。</div>'
                + '<div class="text-sm text-gray-600">将删除文件夹 <span class="font-semibold text-gray-900 break-all">' + escapeHtml(label) + '</span> 及其子目录和内部全景图片</div>';
        } else {
            var parts = [];
            if (ids.length) {
                parts.push(ids.length + ' 个全景图片');
            }
            if (folderIds.length) {
                parts.push(folderIds.length + ' 个文件夹及其子目录和内部全景图片');
            }
            summaryHtml = ''
                + '<div class="text-base">确定删除选中项吗？此操作不可恢复。</div>'
                + '<div class="text-sm text-gray-600">将删除 <span class="font-semibold text-gray-900">' + escapeHtml(parts.join('，')) + '</span></div>';
        }

        var html = ''
            + '<div class="space-y-5">'
            + '  <div class="text-gray-700 flex items-start gap-3">'
            + '    <i class="fa-solid fa-exclamation-triangle text-amber-500 text-xl mt-0.5"></i>'
            + '    <div class="space-y-1">' + summaryHtml + '</div>'
            + '  </div>'
            + '  <div class="flex justify-end gap-3">'
            + '    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closePanoramaDialog()">取消</button>'
            + '    <button type="button" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitPanoramaDeleteItems()">确认删除</button>'
            + '  </div>'
            + '</div>';

        openDialog(kind === 'batch' ? '批量删除确认' : '删除确认', html);
    };

    window.submitPanoramaDeleteItems = function() {
        var pending = window.panoramaPendingAction.delete || {};
        var ids = Array.isArray(pending.ids) ? pending.ids : [];
        var folderIds = Array.isArray(pending.folderIds) ? pending.folderIds : [];

        if (!ids.length && !folderIds.length) {
            return;
        }

        var fd = buildPanoramaDeleteFormData();
        ids.forEach(function(id) {
            fd.append('selected_ids[]', String(id));
        });
        folderIds.forEach(function(id) {
            fd.append('selected_folder_ids[]', String(id));
        });

        submitPanoramaDeleteRequest(fd).then(function() {
            closePanoramaDialog();
            window.panoramaPendingAction.delete = null;
            window.refreshPanoramaRoot(false).then(function() {
                showPanoramaToast('success', '成功', '删除成功');
            });
        }).catch(function(error) {
            if (error && String(error.code || '') === 'ASSET_IN_USE') {
                closePanoramaDialog();
                setTimeout(function() {
                    openPanoramaAssetInUseDialog(error.blockedAssets || []);
                }, 150);
                return;
            }
            showPanoramaToast('error', '错误', error.message || '删除失败');
        });
    };

    function reloadWithPanoramaToast(message) {
        var payload = {
            type: 'success',
            title: '成功',
            message: message || '操作成功'
        };
        try {
            sessionStorage.setItem('panorama_post_reload_toast', JSON.stringify(payload));
        } catch (error) {}
        var url = new URL(buildPageUrl({}));
        url.searchParams.set('_reload', String(Date.now()));
        window.location.replace(url.toString());
    }

    function formatSize(bytes) {
        var units = ['B', 'KB', 'MB', 'GB', 'TB'];
        var size = Math.max(0, Number(bytes) || 0);
        var index = 0;
        while (size >= 1024 && index < units.length - 1) {
            size /= 1024;
            index++;
        }
        var precision = index === 0 ? 0 : (size >= 100 ? 0 : (size >= 10 ? 1 : 2));
        return size.toFixed(precision) + ' ' + units[index];
    }

    function openDialog(title, html, options) {
        var overlay = document.getElementById('panorama-dialog-overlay');
        var panel = document.getElementById('panorama-dialog-panel');
        var titleEl = document.getElementById('panorama-dialog-title');
        var body = document.getElementById('panorama-dialog-body');
        if (!overlay || !panel || !titleEl || !body) {
            return;
        }
        var closeOnBackdrop = !(options && options.closeOnBackdrop === false);
        overlay.setAttribute('data-close-on-backdrop', closeOnBackdrop ? '1' : '0');
        titleEl.textContent = title;
        body.innerHTML = html;
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
        void overlay.offsetWidth;
        overlay.classList.remove('opacity-0');
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
    }

    function getThumbGrid() {
        return root.querySelector('div[style*="grid-template-columns"]');
    }

    function getTableBody() {
        return root.querySelector('tbody');
    }

    function markEmptyStates() {
        root.querySelectorAll('tbody tr, div[style*="grid-template-columns"] > div').forEach(function(node) {
            if (node.hasAttribute('data-panorama-empty-state')) {
                return;
            }
            var text = (node.textContent || '').trim();
            if (text.indexOf('无搜索结果') !== -1 || text.indexOf('此文件夹为空') !== -1 || text.indexOf('此分类下暂无全景图片') !== -1) {
                node.setAttribute('data-panorama-empty-state', '1');
            }
        });
    }

    function clearEmptyStates() {
        root.querySelectorAll('[data-panorama-empty-state]').forEach(function(node) {
            node.remove();
        });
    }

    function collectSelected() {
        var fileIds = Array.from(root.querySelectorAll('input[name="selected_ids[]"]:checked')).map(function(input) { return input.value; });
        var folderIds = Array.from(root.querySelectorAll('input[name="selected_folder_ids[]"]:checked')).map(function(input) { return input.value; });
        return {
            fileIds: fileIds,
            folderIds: folderIds
        };
    }

    function parseFolderIdFromHref(href) {
        try {
            var url = new URL(String(href || ''), window.location.origin);
            var folderId = String(url.searchParams.get('folder') || '').trim();
            return folderId !== '' ? folderId : '';
        } catch (e) {
            return '';
        }
    }



    function annotateItems() {
        var currentFolder = getCurrentFolder();
        root.querySelectorAll('div.group.bg-white.border.border-gray-200.rounded-xl, table tbody tr').forEach(function(node) {
            if (node.hasAttribute('data-panorama-enhanced')) {
                return;
            }
            var folderCheckbox = node.querySelector('input[name="selected_folder_ids[]"]');
            var fileCheckbox = node.querySelector('input[name="selected_ids[]"]');
            var folderAnchor = node.tagName === 'A' ? node : node.querySelector('a[href]');
            var inferredFolder = !folderCheckbox && !fileCheckbox && !!folderAnchor && !!node.querySelector('.fa-folder');
            if (!folderCheckbox && !fileCheckbox && !inferredFolder) {
                return;
            }
            node.setAttribute('data-panorama-enhanced', '1');
            if (folderCheckbox || inferredFolder) {
                var folderNameEl = node.querySelector('[data-panorama-name]') || node.querySelector('[title]');
                node.setAttribute('data-panorama-item', 'folder');
                var folderId = folderCheckbox ? String(folderCheckbox.value || '') : parseFolderIdFromHref(folderAnchor ? folderAnchor.getAttribute('href') : '');
                node.setAttribute('data-folder-id', folderId);
                node.setAttribute('data-item-name', folderNameEl ? (folderNameEl.getAttribute('title') || folderNameEl.textContent.trim()) : '');
                node.setAttribute('data-parent-folder', currentFolder);
                if (folderAnchor && folderAnchor.getAttribute('href')) {
                    node.setAttribute('data-open-url', folderAnchor.getAttribute('href'));
                }
            } else if (fileCheckbox) {
                var fileNameEl = node.querySelector('[data-panorama-name]') || node.querySelector('[title]') || node.querySelector('.font-medium');
                node.setAttribute('data-panorama-item', 'file');
                node.setAttribute('data-file-id', fileCheckbox.value);
                node.setAttribute('data-folder-id', currentFolder);
                node.setAttribute('data-item-name', fileNameEl ? (fileNameEl.getAttribute('title') || fileNameEl.textContent.trim()) : '');
            }
        });
    }

    function ensureContextMenu() {
        var existing = document.getElementById('panorama-context-menu-enhanced');
        if (existing) {
            return existing;
        }
        var menu = document.createElement('div');
        menu.id = 'panorama-context-menu-enhanced';
        menu.className = 'hidden fixed bg-white rounded-lg shadow-xl border border-gray-100 py-1 w-fit';
        menu.style.zIndex = '230';
        menu.innerHTML = ''
            + '<div data-group="folder" class="hidden flex flex-col">'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-folder-open fa-fw mr-2 text-gray-400"></i>打开</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-arrow-up-right-from-square fa-fw mr-2 text-gray-400"></i>打开所在目录</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-regular fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>'
            + '</div>'
            + '<div data-group="file" class="hidden flex flex-col">'
            <?php if ($isPicker ?? false): ?>
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-primary text-sm cursor-pointer whitespace-nowrap" data-action="insert"><i class="fa-solid fa-plus fa-fw mr-2"></i>添加到项目</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            <?php endif; ?>
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-eye fa-fw mr-2 text-gray-400"></i>预览</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-arrow-up-right-from-square fa-fw mr-2 text-gray-400"></i>打开所在目录</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="replace"><i class="fa-solid fa-refresh fa-fw mr-2 text-gray-400"></i>替换</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-regular fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>'
            + '</div>'
            + '<div data-group="multiple" class="hidden flex flex-col">'
            <?php if ($isPicker ?? false): ?>
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-primary text-sm cursor-pointer whitespace-nowrap" data-action="insert-selected"><i class="fa-solid fa-plus fa-fw mr-2"></i>添加到项目</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            <?php endif; ?>
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy-selected"><i class="fa-regular fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut-selected"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>'
            + '  <div class="h-px bg-gray-100 my-1"></div>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete-selected"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>批量删除</button>'
            + '</div>'
            + '<div data-group="empty" class="hidden flex flex-col">'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="new-folder"><i class="fa-solid fa-folder-plus fa-fw mr-2 text-gray-400"></i>新建文件夹</button>'
            + '  <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="upload"><i class="fa-solid fa-upload fa-fw mr-2 text-gray-400"></i>上传全景图</button>'
            + '  <div class="h-px bg-gray-100 my-1 hidden" data-paste-divider></div>'
            + '  <button type="button" class="hidden flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="paste"><i class="fa-solid fa-paste fa-fw mr-2 text-gray-400"></i>粘贴</button>'
            + '</div>';
        document.body.appendChild(menu);
        
        // 创建后立即初始化一次粘贴按钮状态
        window.updatePanoramaPasteButton();
        
        menu.addEventListener('click', function(event) {
            var button = event.target.closest('button[data-action]');
            if (!button) {
                return;
            }
            var action = button.getAttribute('data-action') || '';
            var item = state.contextItem;
            var group = state.contextGroup;
            hideContextMenu();
            if (action === 'insert-selected') {
                window.addSelectedPanoramaToProject();
            } else if (action === 'copy-selected' || action === 'copy') {
                window.copyPanoramaItems();
            } else if (action === 'cut-selected' || action === 'cut') {
                window.cutPanoramaItems();
            } else if (action === 'paste') {
                window.pastePanoramaItems();
                setTimeout(window.updatePanoramaPasteButton, 100);
            } else if (group === 'folder' && item) {
                var folderId = item.getAttribute('data-folder-id') || '';
                var folderName = item.getAttribute('data-item-name') || '';
                if (action === 'open' && item.getAttribute('data-open-url')) {
                    window.location.href = item.getAttribute('data-open-url');
                } else if (action === 'open-location') {
                    window.location.href = buildPageUrl({ folder: item.getAttribute('data-parent-folder') || '', search: '', sort: getCurrentSort(), view: getCurrentView() });
                } else if (action === 'rename') {
                    window.openPanoramaRenameFolderModal(Number(folderId), folderName);
                } else if (action === 'delete') {
                    window.deletePanoramaFolders([Number(folderId)], folderName);
                }
            } else if (group === 'file' && item) {
                var fileId = item.getAttribute('data-file-id') || '';
                var fileName = item.getAttribute('data-item-name') || '';
                var thumbEl = item.querySelector('img');
                var thumbSrc = thumbEl ? (thumbEl.getAttribute('src') || '').split('?')[0] : '';
                if (action === 'insert') {
                    window.insertPanoramaPickerAsset(fileId, fileName, thumbSrc);
                } else if (action === 'open') {
                    window.openPanoramaPreview(fileId, fileName);
                } else if (action === 'open-location') {
                    window.location.href = buildPageUrl({ folder: item.getAttribute('data-folder-id') || '', search: '', sort: getCurrentSort(), view: getCurrentView() });
                } else if (action === 'rename') {
                    window.openPanoramaRenameFileModal(Number(fileId), fileName);
                } else if (action === 'replace') {
                    var ext = fileName ? fileName.split('.').pop().toLowerCase() : '';
                    window.replacePanoramaFile(Number(fileId), ext);
                } else if (action === 'delete') {
                    window.deletePanoramaFiles([Number(fileId)], fileName);
                }
            } else if (group === 'multiple' && action === 'delete-selected') {
                window.runPanoramaBatchDelete();
            } else if (group === 'empty') {
                if (action === 'new-folder') {
                    window.openPanoramaFolderModal();
                } else if (action === 'upload') {
                    window.openPanoramaUploadModal();
                }
            }
        });
        return menu;
    }

    function hideContextMenu() {
        var menu = ensureContextMenu();
        menu.classList.add('hidden');
        state.contextGroup = '';
        state.contextItem = null;
        state.contextTrigger = null;
    }
    window.hidePanoramaContextMenu = hideContextMenu;

    window.insertPanoramaPickerAsset = function(fileId, fileName, thumbSrc) {
        if (window.parent && typeof window.parent.insertPanoramaSceneAsset === 'function') {
            window.parent.insertPanoramaSceneAsset({
                id: Number(fileId),
                name: String(fileName || ''),
                thumb: String(thumbSrc || '')
            });
        }
    };

    window.addSelectedPanoramaToProject = function() {
        var selected = collectSelected();
        if (!selected.fileIds.length) {
            return;
        }
        var payloadList = [];
        selected.fileIds.forEach(function(id) {
            var fileId = String(id || '').trim();
            if (!fileId) return;
            var item = null;
            root.querySelectorAll('[data-panorama-item="file"][data-file-id]').forEach(function(node) {
                if (!item && String(node.getAttribute('data-file-id') || '') === fileId) {
                    item = node;
                }
            });
            if (!item) return;
            var name = String(item.getAttribute('data-item-name') || '').trim();
            var thumbEl = item.querySelector('img');
            var thumbSrc = thumbEl ? (thumbEl.getAttribute('src') || '').split('?')[0] : '';
            payloadList.push({
                id: Number(fileId),
                name: name,
                thumb: thumbSrc
            });
        });
        if (!payloadList.length) return;
        if (window.parent && typeof window.parent.insertPanoramaSceneAssets === 'function') {
            window.parent.insertPanoramaSceneAssets(payloadList);
            return;
        }
        if (window.parent && typeof window.parent.insertPanoramaSceneAsset === 'function') {
            payloadList.forEach(function(item) {
                window.parent.insertPanoramaSceneAsset(item);
            });
        }
    };

    function showContextMenu(group, item, x, y, triggerRect, trigger) {
        var menu = ensureContextMenu();
        state.contextGroup = group;
        state.contextItem = item;
        state.contextTrigger = trigger || null;
        menu.querySelectorAll('[data-group]').forEach(function(node) {
            node.classList.add('hidden');
        });
        var groupNode = menu.querySelector('[data-group="' + group + '"]');
        if (!groupNode) {
            return;
        }
        
        // 处理打开所在位置的显隐逻辑 (只在搜索状态下显示)
        var isSearch = getCurrentSearch() !== '';
        var openLocBtns = groupNode.querySelectorAll('button[data-action="open-location"]');
        openLocBtns.forEach(function(btn) {
            if (isSearch) {
                btn.classList.remove('hidden');
            } else {
                btn.classList.add('hidden');
            }
        });
        
        groupNode.classList.remove('hidden');
        menu.classList.remove('hidden');
        menu.style.visibility = 'hidden';
        menu.style.left = '0px';
        menu.style.top = '0px';
        var menuRect = menu.getBoundingClientRect();
        var menuWidth = Math.ceil(menuRect.width) || 180;
        var menuHeight = Math.ceil(menuRect.height) || 240;
        var margin = 10;
        var left = x;
        var top = y;
        if (triggerRect) {
            left = triggerRect.right - menuWidth;
            top = triggerRect.bottom + 2;
            if (top + menuHeight > window.innerHeight - margin) {
                top = triggerRect.top - menuHeight - 2;
            }
        } else {
            if (left + menuWidth > window.innerWidth - margin) {
                left = window.innerWidth - menuWidth - margin;
            }
            if (top + menuHeight > window.innerHeight - margin) {
                top = window.innerHeight - menuHeight - margin;
            }
        }
        if (left + menuWidth > window.innerWidth - margin) left = window.innerWidth - menuWidth - margin;
        if (left < margin) left = margin;
        if (top < margin) top = margin;
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
        menu.style.visibility = '';
    }

    window.openPanoramaItemContextMenu = function(trigger, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        var item = trigger.closest('[data-panorama-item]');
        if (!item) {
            return;
        }
        
        var checkbox = item.querySelector('input[name="selected_ids[]"], input[name="selected_folder_ids[]"]');
        if (checkbox && !checkbox.checked) {
            root.querySelectorAll('.panorama-select-checkbox').forEach(function(input) {
                if (input !== checkbox) {
                    input.checked = false;
                }
            });
            checkbox.checked = true;
            checkbox.dispatchEvent(new Event('change', { bubbles: true }));
        }

        var selection = collectSelected();
        var totalSelected = selection.fileIds.length + selection.folderIds.length;
        var rect = trigger.getBoundingClientRect();
        if (!ensureContextMenu().classList.contains('hidden') && state.contextTrigger === trigger) {
            hideContextMenu();
            return;
        }
        
        if (totalSelected > 1) {
            showContextMenu('multiple', item, rect.left, rect.bottom, rect, trigger);
        } else {
            var itemType = item.getAttribute('data-panorama-item') || ((checkbox && checkbox.name === 'selected_folder_ids[]') ? 'folder' : 'file');
            showContextMenu(itemType, item, rect.left, rect.bottom, rect, trigger);
        }
    };

    function attachContextEvents() {
        document.addEventListener('click', hideContextMenu);
        
        // 额外添加一个针对表格行和分组的鼠标按下事件监听
        document.addEventListener('mousedown', function(e) {
            if (e.target.closest('button[data-panorama-context-trigger]')) {
                return;
            }
            if (e.target.closest('tr') || e.target.closest('.group')) {
                hideContextMenu();
            }
        }, true);
        
        document.addEventListener('contextmenu', function(e) {
            // 阻止默认右键菜单
            if (e.target.closest('#panorama-media-root')) {
                e.preventDefault();
            }
        });
        
        root.addEventListener('contextmenu', function(event) {
            // 检查是否点击了交互式元素（移除了 'label' 以允许在缩略图卡片的复选框区域触发右键）
            var interactiveSelectors = ['input', 'select', 'textarea'];
            for (var i = 0; i < interactiveSelectors.length; i++) {
                if (event.target.closest(interactiveSelectors[i])) {
                    return;
                }
            }
            
            var item = event.target.closest('.group, tr');
            if (item && !item.hasAttribute('data-panorama-item')) {
                // 空目录/空搜索结果提示行不应被当成普通项目，否则右键菜单会中断
                if (item.hasAttribute('data-panorama-empty-state') || !item.querySelector('input[type="checkbox"][name^="selected_"]')) {
                    item = null;
                } else {
                    item = item.closest('[data-panorama-item]') || item;
                }
            }
            
            var selection = collectSelected();
            var totalSelected = selection.fileIds.length + selection.folderIds.length;
            if (item && item.getAttribute('data-panorama-item') !== 'pending') {
                event.preventDefault();
                var checkbox = item.querySelector('input[type="checkbox"][name^="selected_"]');
                if (checkbox && !checkbox.checked) {
                    root.querySelectorAll('.panorama-select-checkbox').forEach(function(input) {
                        if (input !== checkbox) {
                            input.checked = false;
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                    checkbox.checked = true;
                    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                    selection = collectSelected();
                    totalSelected = selection.fileIds.length + selection.folderIds.length;
                }
                if (totalSelected > 1) {
                    showContextMenu('multiple', item, event.clientX, event.clientY);
                } else {
                    var itemType = item.getAttribute('data-panorama-item') || ((checkbox && checkbox.name === 'selected_folder_ids[]') ? 'folder' : 'file');
                    showContextMenu(itemType, item, event.clientX, event.clientY);
                }
                return;
            }
            if (root.contains(event.target)) {
                event.preventDefault();
                root.querySelectorAll('.panorama-select-checkbox').forEach(function(input) {
                    input.checked = false;
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                });
                showContextMenu('empty', null, event.clientX, event.clientY);
            }
        });
        document.addEventListener('scroll', hideContextMenu, true);
    }

    function setPlaceholderProgress(key, percent, message, status) {
        root.querySelectorAll('[data-processing-key="' + key + '"]').forEach(function(item) {
            var circle = item.querySelector('.panorama-progress-circle');
            var text = item.querySelector('.panorama-progress-text');
            var messageEl = item.querySelector('[data-processing-message]');
            if (circle) {
                circle.style.setProperty('--progress', Math.max(0, Math.min(100, percent || 0)));
                circle.classList.remove('error', 'done');
                if (status === 'error') {
                    circle.classList.add('error');
                } else if (status === 'done') {
                    circle.classList.add('done');
                }
            }
            if (text) {
                text.textContent = status === 'error' ? '!' : String(Math.round(Math.max(0, Math.min(100, percent || 0)))) + '%';
            }
            if (messageEl) {
                messageEl.textContent = message || '处理中...';
                messageEl.classList.toggle('text-red-500', status === 'error');
                messageEl.classList.toggle('text-green-600', status === 'done');
                messageEl.classList.toggle('text-gray-400', status !== 'error' && status !== 'done');
            }
        });
    }

    function createPendingItem(taskId, fileName, fileSize) {
        clearEmptyStates();
        var key = 'task-' + taskId;
        if (getCurrentView() === 'thumb') {
            var grid = getThumbGrid();
            if (grid) {
                var wrapper = document.createElement('div');
                wrapper.className = 'group bg-white border border-blue-200 rounded-xl p-2 relative shadow-sm flex flex-col';
                wrapper.style.aspectRatio = '1 / 1';
                wrapper.setAttribute('data-panorama-item', 'pending');
                wrapper.setAttribute('data-processing-key', key);
                wrapper.innerHTML = ''
                    + '<div class="flex-1 min-h-0 relative mb-2 cursor-default">'
                    + '  <div class="h-full bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">'
                    + '    <div class="text-center p-2 w-full flex flex-col items-center justify-center h-full">'
                    + '      <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mb-2"><i class="fa-solid fa-globe text-2xl text-blue-500"></i></div>'
                    + '    </div>'
                    + '  </div>'
                    + '  <div class="absolute inset-0 flex items-center justify-center bg-white/70 backdrop-blur-sm">'
                    + '    <div class="panorama-progress-circle"><div class="panorama-progress-text">0%</div></div>'
                    + '  </div>'
                    + '</div>'
                    + '<div class="text-xs font-medium text-gray-700 truncate px-1" title="' + escapeHtml(fileName) + '">' + escapeHtml(fileName) + '</div>'
                    + '<div class="text-[10px] text-gray-400 truncate px-1 mt-0.5">' + escapeHtml(formatSize(fileSize)) + '</div>'
                    + '<div class="text-[11px] text-gray-500 mt-2" data-processing-message>等待切片...</div>';
                grid.appendChild(wrapper);
            }
        } else {
            var tbody = getTableBody();
            if (tbody) {
                var row = document.createElement('tr');
                row.className = 'hover:bg-blue-50/20 transition-colors';
                row.setAttribute('data-panorama-item', 'pending');
                row.setAttribute('data-processing-key', key);
                row.innerHTML = ''
                    + '<td class="px-4 py-2.5 text-center"><span class="inline-flex w-4 h-4 rounded border border-blue-200 bg-blue-50"></span></td>'
                    + '<td class="px-4 py-2.5"><div class="flex items-center gap-3 w-full"><div class="w-10 h-10 rounded-md overflow-hidden bg-blue-50 border border-blue-100 flex-shrink-0 relative flex items-center justify-center"><i class="fa-solid fa-globe text-blue-500"></i><div class="absolute inset-0 flex items-center justify-center bg-white/75 backdrop-blur-sm"><div class="panorama-progress-circle scale-75"><div class="panorama-progress-text">0%</div></div></div></div><div class="flex flex-col min-w-0 flex-1"><span class="truncate font-medium text-gray-800" title="' + escapeHtml(fileName) + '">' + escapeHtml(fileName) + '</span><div class="text-[11px] text-gray-400 truncate mt-0.5" data-processing-message>等待切片...</div><div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5">类型: 全景图片</div></div></div></td>'
                    + '<td class="px-4 py-2.5 hidden min-[1100px]:table-cell text-gray-500">处理中</td>'
                    + '<td class="px-4 py-2.5 hidden min-[1100px]:table-cell text-gray-500">-</td>'
                    + '<td class="px-4 py-2.5 text-right text-xs text-blue-500 whitespace-nowrap">切片中...</td>';
                tbody.appendChild(row);
            }
        }
        return key;
    }

    function maybeReloadAfterProcessing() {
        if (state.uploadFinished && state.processingCount === 0 && !state.processingFailed) {
            window.setTimeout(function() {
                window.location.reload();
            }, 400);
        }
    }

    function startProcessingTask(taskId, fileName, fileSize) {
        var key = createPendingItem(taskId, fileName, fileSize);
        state.processingCount++;
        var polling = window.setInterval(function() {
            var progressUrl = new URL(buildPageUrl({}), window.location.origin);
            progressUrl.searchParams.set('action', 'progress');
            progressUrl.searchParams.set('task_id', String(taskId));
            fetch(progressUrl.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(resp) {
                return resp.json();
            }).then(function(data) {
                if (data && typeof data.percent !== 'undefined') {
                    setPlaceholderProgress(key, data.percent, data.message || '处理中...', 'processing');
                }
            }).catch(function() {});
        }, 500);

        var fd = new FormData();
        fd.append('action', 'process_task');
        fd.append('task_id', taskId);
        fetch(buildPageUrl({}), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }).then(function(resp) {
            return resp.json().catch(function() {
                throw new Error('处理响应解析失败');
            });
        }).then(function(data) {
            window.clearInterval(polling);
            if (!data || data.success !== true) {
                throw new Error(data && data.message ? data.message : '切片失败');
            }
            setPlaceholderProgress(key, 100, '处理完成，正在刷新...', 'done');
            state.processingCount--;
            maybeReloadAfterProcessing();
        }).catch(function(error) {
            window.clearInterval(polling);
            state.processingFailed = true;
            state.processingCount--;
            setPlaceholderProgress(key, 100, error.message || '处理失败', 'error');
        });
    }

    window.initPanoramaDragAndDrop = function() {
        var form = document.querySelector('form[id^="panorama-batch-form"]');
        if (!form) return;
        if (form.dataset.dragAndDropBound === 'true') return;
        form.dataset.dragAndDropBound = 'true';

        var activeDrags = 0;
        var dropOverlay = null;

        function getDropOverlay() {
            if (!dropOverlay) {
                dropOverlay = document.createElement('div');
                dropOverlay.className = 'absolute inset-0 bg-blue-50/60 backdrop-blur-sm border-2 border-dashed border-primary rounded-xl flex items-center justify-center z-50 pointer-events-none transition-opacity duration-300 opacity-0';
                dropOverlay.innerHTML = ''
                    + '<div class="text-center">'
                    + '  <i class="fa-solid fa-cloud-arrow-up text-5xl text-primary mb-3"></i>'
                    + '  <div class="text-lg font-medium text-primary">释放以上传全景图</div>'
                    + '</div>';
                if (getComputedStyle(form).position === 'static') {
                    form.style.position = 'relative';
                }
                form.appendChild(dropOverlay);
            }
            return dropOverlay;
        }

        function showDropOverlay() {
            var overlay = getDropOverlay();
            void overlay.offsetWidth;
            overlay.classList.remove('opacity-0');
            overlay.classList.add('opacity-100');
        }

        function hideDropOverlay() {
            if (!dropOverlay) return;
            dropOverlay.classList.remove('opacity-100');
            dropOverlay.classList.add('opacity-0');
        }

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function(eventName) {
            form.addEventListener(eventName, function(event) {
                event.preventDefault();
                event.stopPropagation();
            }, false);
        });

        form.addEventListener('dragenter', function() {
            activeDrags++;
            showDropOverlay();
        }, false);

        form.addEventListener('dragover', function(event) {
            event.dataTransfer.dropEffect = 'copy';
        }, false);

        form.addEventListener('dragleave', function() {
            activeDrags--;
            if (activeDrags <= 0) {
                activeDrags = 0;
                hideDropOverlay();
            }
        }, false);

        form.addEventListener('drop', function(event) {
            activeDrags = 0;
            hideDropOverlay();

            var files = event.dataTransfer && event.dataTransfer.files ? Array.from(event.dataTransfer.files) : [];
            if (!files.length) return;

            var allowedExt = { jpg: 1, jpeg: 1, png: 1, webp: 1, tif: 1, tiff: 1 };
            var validFiles = files.filter(function(file) {
                var ext = '';
                var name = String(file.name || '');
                var dot = name.lastIndexOf('.');
                if (dot > -1 && dot < name.length - 1) {
                    ext = name.slice(dot + 1).toLowerCase();
                }
                if (allowedExt[ext]) return true;
                return String(file.type || '').toLowerCase().indexOf('image/') === 0;
            });

            if (!validFiles.length) {
                if (window.showTwModal) {
                    window.showTwModal({ type: 'warning', title: '提示', message: '拖入的文件格式不符合要求（支持 JPG / PNG / WEBP / TIF）' });
                } else {
                    window.alert('拖入的文件格式不符合要求（支持 JPG / PNG / WEBP / TIF）');
                }
                return;
            }

            window.openPanoramaUploadModal();
            window.setTimeout(function() {
                var fileInput = document.getElementById('panorama-upload-file-picker');
                if (!fileInput) return;
                var dt = new DataTransfer();
                validFiles.forEach(function(file) { dt.items.add(file); });
                fileInput.files = dt.files;
                fileInput.dispatchEvent(new Event('change', { bubbles: true }));
            }, 80);
        }, false);
    };

    window.panoramaAfterRootRefresh = function() {
        hideContextMenu();
        markEmptyStates();
        annotateItems();
        updatePanoramaPasteButton();
        if (typeof window.initPanoramaDragAndDrop === 'function') {
            window.initPanoramaDragAndDrop();
        }
    };

    markEmptyStates();

    try {
        var pendingToast = sessionStorage.getItem('panorama_post_reload_toast');
        if (pendingToast) {
            sessionStorage.removeItem('panorama_post_reload_toast');
            var toastPayload = JSON.parse(pendingToast);
            showPanoramaToast(toastPayload.type, toastPayload.title, toastPayload.message);
        }
    } catch (error) {}

    annotateItems();
    ensureContextMenu();
    attachContextEvents();
    if (typeof window.initPanoramaDragAndDrop === 'function') {
        window.initPanoramaDragAndDrop();
    }
    
    // 初始化时更新粘贴按钮状态
    updatePanoramaPasteButton();
    window.addEventListener('storage', updatePanoramaPasteButton);
})();

if (!window.panoramaMarqueeBound) {
    window.panoramaMarqueeBound = true;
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
        var startForm = target.closest('form[id^="panorama-batch-form"]');
        if (!startForm) return null;
        var container = startForm.closest('#panorama-media-root');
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
        if (e.target.closest('button[data-panorama-context-trigger]')) {
            return;
        }
        if (e.target.closest('.group, tr') && typeof window.hidePanoramaContextMenu === 'function') {
            window.hidePanoramaContextMenu();
        }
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
                    if (typeof window.hidePanoramaContextMenu === 'function') {
                        window.hidePanoramaContextMenu();
                    }
                    var cb = item.querySelector('input[type="checkbox"][name^="selected_"]');
                    if (cb) {
                        cb.checked = !cb.checked;
                        cb.dispatchEvent(new Event('change', { bubbles: true }));
                        twSuppressNextClick = true;
                        e.preventDefault();
                    }
                } else if (!item) {
                    if (typeof window.hidePanoramaContextMenu === 'function') {
                        window.hidePanoramaContextMenu();
                    }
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

if (!window.panoramaCheckboxStyleBound) {
    window.panoramaCheckboxStyleBound = true;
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
            if (card && card.classList.contains('rounded-xl')) {
                if (e.target.checked) {
                    card.classList.add('border-primary', 'ring-1', 'ring-inset', 'ring-primary');
                    card.classList.remove('border-gray-200');
                } else {
                    card.classList.remove('border-primary', 'ring-1', 'ring-inset', 'ring-primary');
                    card.classList.add('border-gray-200');
                }
            }
        }
    });
}
</script>
