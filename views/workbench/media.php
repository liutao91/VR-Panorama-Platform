<?php
require_once __DIR__ . '/audio_cover_shared.php';
$mediaType = in_array($mediaType ?? '', ['image', 'video', 'audio'], true) ? $mediaType : 'image';
$folderId = isset($_GET['folder']) && $_GET['folder'] !== '' ? (int) $_GET['folder'] : null;
$search = trim((string) ($_GET['search'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'updated_desc'));
$viewMode = trim((string) ($_GET['view'] ?? 'list'));
if (!in_array($viewMode, ['list', 'thumb'], true)) {
    $viewMode = 'list';
}
$pickerMode = trim((string) ($_GET['picker_mode'] ?? ''));
$isCoverPicker = ($isPicker ?? false) && $mediaType === 'image' && $pickerMode === 'cover-image';
$isLogoPicker = ($isPicker ?? false) && $mediaType === 'image' && $pickerMode === 'logo-image';
$isHotspotImagePicker = ($isPicker ?? false) && $mediaType === 'image' && $pickerMode === 'hotspot-image';
$isHotspotVideoPicker = ($isPicker ?? false) && $mediaType === 'video' && $pickerMode === 'hotspot-video';
$isArticleImagePicker = ($isPicker ?? false) && $mediaType === 'image' && $pickerMode === 'article-image';
$isArticleVideoPicker = ($isPicker ?? false) && $mediaType === 'video' && $pickerMode === 'article-video';
$isArticleAssetPicker = $isArticleImagePicker || $isArticleVideoPicker;
$pickerSingleImageMode = $isCoverPicker || $isLogoPicker || $isHotspotImagePicker;
$pickerSingleSelectMode = $pickerSingleImageMode || $isHotspotVideoPicker;
$pickerDisableFolderSelect = $isHotspotVideoPicker || $isLogoPicker || $isHotspotImagePicker || $isCoverPicker || $isArticleAssetPicker;
$showPickerConfirmButton = $pickerSingleSelectMode || $isArticleAssetPicker;
$pickerConfirmLabel = $isCoverPicker
    ? '设为封面'
    : ($isLogoPicker ? '设为LOGO' : ($isHotspotImagePicker ? '选择图片' : ($isHotspotVideoPicker ? '选择视频' : ($isArticleImagePicker ? '选择图片' : ($isArticleVideoPicker ? '选择视频' : '插入')))));
$pickerItemInsertLabel = $isArticleImagePicker
    ? '插入图片'
    : ($isArticleVideoPicker ? '插入视频' : $pickerConfirmLabel);
$pickerInsertIconClass = ($isHotspotVideoPicker || $isLogoPicker || $isHotspotImagePicker || $isCoverPicker) ? 'fa-check' : 'fa-plus';
$acceptMap = ['image' => 'image/*', 'video' => 'video/*', 'audio' => 'audio/*'];
$typeLabel = ['image' => '图片', 'video' => '视频', 'audio' => '音频'];
$folders = [];
$files = [];
if (isset($contentService) && $contentService instanceof \App\WorkbenchContentService && isset($currentUser['id'])) {
    $folders = $contentService->listFolders((int) $currentUser['id'], $mediaType);
    $files = $contentService->listFiles((int) $currentUser['id'], $mediaType, $folderId, $search, $sort);
}
$folderMap = [];
foreach ($folders as $f) {
    $folderMap[(int) $f['id']] = $f;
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
if ($search !== '') {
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

$wbBase = $workbenchUrl($mediaType);
if (($isPicker ?? false)) {
    $wbBase .= '&picker=1';
    if ($pickerMode !== '') {
        $wbBase .= '&picker_mode=' . rawurlencode($pickerMode);
    }
}
$directChildrenFolderNames = [];
foreach ($folders as $f) {
    $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
    if ($pid === $folderId) {
        $directChildrenFolderNames[] = trim((string) ($f['folder_name'] ?? ''));
    }
}
$directChildrenFileNames = [];
foreach ($files as $f) {
    $pid = isset($f['folder_id']) && $f['folder_id'] !== null ? (int) $f['folder_id'] : null;
    if ($pid === $folderId) {
        $directChildrenFileNames[] = trim((string) ($f['file_name'] ?? ''));
    }
}
$formatMediaFileSize = static function (int $bytes): string {
    $size = max(0, $bytes);
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $idx = 0;
    while ($size >= 1024 && $idx < count($units) - 1) {
        $size /= 1024;
        $idx++;
    }
    $precision = $idx === 0 ? 0 : ($size >= 100 ? 0 : ($size >= 10 ? 1 : 2));
    return number_format($size, $precision) . ' ' . $units[$idx];
};
?>
<style>
#media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> button,
#media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> a,
#media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> select,
#media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> input[type="checkbox"] {
    cursor: pointer;
}
#tw-media-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> button,
#tw-media-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> a,
#tw-media-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> [onclick],
#tw-media-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> [role="button"],
#media-context-menu-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> button,
#media-context-menu-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> a,
#media-context-menu-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> [onclick],
#media-context-menu-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> [role="button"] {
    cursor: pointer;
}
#tw-media-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> .tw-conflict-dialog button,
#tw-media-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> .tw-conflict-dialog [onclick] {
    cursor: pointer;
}
#media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> table tbody tr .action-buttons {
    opacity: 0;
    transition: opacity 0.2s ease;
}
#media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> table tbody tr:hover .action-buttons {
    opacity: 1;
}
/* 针对不支持 hover 的设备（如触摸屏） */
@media (hover: none) {
    #media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> table tbody tr .action-buttons {
        opacity: 0;
    }
    #media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> table tbody tr:active .action-buttons {
        opacity: 1;
    }
}
@media (min-width: 1455px) {
    #media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> .tw-wide-inline-flex {
        display: inline-flex !important;
    }
    #media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> .tw-wide-hidden {
        display: none !important;
    }
    #media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> .tw-wide-mobile-only {
        display: none !important;
    }
    #media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> .tw-wide-dropdown {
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
<div id="media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" data-folder-tree="<?php echo htmlspecialchars((string) json_encode(array_map(static function ($f) {
    return [
        'id' => (int) ($f['id'] ?? 0),
        'parent_id' => isset($f['parent_id']) && $f['parent_id'] !== null ? (int) $f['parent_id'] : null,
        'folder_name' => (string) ($f['folder_name'] ?? ''),
    ];
}, $folders), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>" data-level-name="<?php echo htmlspecialchars((string) json_encode([
    'folders' => $directChildrenFolderNames ?? [],
    'files' => $directChildrenFileNames ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>" class="h-full flex flex-col min-h-0 select-none">
    <div class="flex items-center gap-1 sm:gap-2 justify-between mb-5 flex-shrink-0">
        <form id="media-search-form-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-1 sm:gap-2 flex-1 min-w-0">
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                </div>
                <input type="text" id="media-search-input-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" class="pl-8 sm:pl-9 pr-2 sm:pr-4 h-9 sm:h-10 border border-gray-300 rounded-lg text-base sm:text-sm w-full focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="搜索文件">
            </div>
            <button type="submit" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap">搜索</button>
        </form>
        <div class="flex items-center gap-1 sm:gap-2 flex-shrink-0 min-w-fit">
            <div class="hidden tw-wide-inline-flex items-center rounded-lg border border-gray-300 overflow-hidden shadow-sm bg-white">
                <button type="button" class="w-10 h-9 inline-flex items-center justify-center cursor-pointer transition-colors <?php echo $viewMode === 'list' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" title="列表模式" onclick="switchMediaView('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>','list')">
                    <i class="fa-solid fa-list"></i>
                </button>
                <button type="button" class="w-10 h-9 inline-flex items-center justify-center cursor-pointer border-l border-gray-300 transition-colors <?php echo $viewMode === 'thumb' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" title="缩略图模式" onclick="switchMediaView('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>','thumb')">
                    <i class="fa-solid fa-th-large"></i>
                </button>
            </div>
            <div class="hidden tw-wide-inline-flex items-center gap-2">
                <label for="media-sort-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="text-sm text-gray-600 hidden sm:inline-block">排序:</label>
                <select id="media-sort-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm cursor-pointer focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyMediaSort('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>', this.value)">
                    <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                    <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                    <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                    <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                </select>
            </div>
            <div class="relative">
                <button type="button" class="tw-wide-hidden tw-media-dropdown-trigger px-2.5 sm:px-3.5 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap" onclick="toggleMediaDropdown(this, event)">
                    <i class="fa-solid fa-ellipsis-vertical mr-0.5 sm:mr-1"></i>更多操作
                </button>
                <div class="tw-media-dropdown tw-wide-dropdown hidden absolute right-0 top-full mt-1 w-fit bg-white rounded-lg shadow-xl border border-gray-100 py-1 z-50 flex flex-col" onclick="if(window.innerWidth < 1455){var t=event&&event.target;if(t&&t.closest&&t.closest('.tw-dropdown-keep-open')){return;}var menu=this;setTimeout(function(){menu.classList.add('hidden');},0)}">
                    <div class="tw-wide-mobile-only px-3 py-2 border-b border-gray-100 space-y-2">
                        <div class="text-xs text-gray-500">视图</div>
                        <div class="inline-flex items-center rounded-lg border border-gray-300 overflow-hidden shadow-sm bg-white">
                            <button type="button" class="w-16 h-8 inline-flex items-center justify-center text-xs cursor-pointer transition-colors <?php echo $viewMode === 'list' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" onclick="switchMediaView('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>','list')">列表</button>
                            <button type="button" class="w-16 h-8 inline-flex items-center justify-center text-xs cursor-pointer border-l border-gray-300 transition-colors <?php echo $viewMode === 'thumb' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50 hover:text-primary'; ?>" onclick="switchMediaView('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>','thumb')">缩略图</button>
                        </div>
                        <div class="text-xs text-gray-500">排序</div>
                        <select class="tw-dropdown-keep-open w-full px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm cursor-pointer focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyMediaSort('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>', this.value)">
                            <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                            <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                            <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                            <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                            <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                            <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                        </select>
                    </div>
                    <?php if (!$pickerSingleSelectMode): ?>
                    <button id="media-select-all-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="selectAllMediaList('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')"><i id="media-select-all-icon-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="fa-regular fa-square-check mr-1 text-gray-400"></i><span id="media-select-all-text-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>">全选</span></button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="invertMediaList('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-arrow-right-arrow-left mr-1 text-gray-400"></i>反选</button>
                    <?php endif; ?>
                    <button id="media-copy-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="copyMediaItems('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')" disabled><i class="fa-solid fa-copy mr-1 text-gray-400"></i>复制</button>
                    <button id="media-cut-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="cutMediaItems('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')" disabled><i class="fa-solid fa-scissors mr-1 text-gray-400"></i>剪切</button>
                    <button id="media-paste-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="pasteMediaItems('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')" disabled><i class="fa-solid fa-paste mr-1 text-gray-400"></i><span class="relative inline-block pr-2">粘贴<span id="media-paste-dot-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="absolute -top-1 right-0 w-2.5 h-2.5 bg-red-500 rounded-full hidden"></span></span></button>
                    <button id="media-clear-clipboard-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="clearMediaClipboard('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-eraser mr-1 text-gray-400"></i>清空剪贴板</button>
                    <button id="media-batch-delete-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:border-red-200 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed min-[1455px]:disabled:hover:bg-white min-[1455px]:disabled:active:scale-100" onclick="runMediaBatchDelete('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')" disabled><i class="fa-solid fa-trash mr-1"></i>批量删除</button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="openMediaFolderModal('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-folder-plus mr-1 text-gray-400"></i>新建文件夹</button>
                </div>
            </div>
            <button type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-primary text-white rounded-lg text-sm hover:bg-primary/90 hover:shadow-md active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap" onclick="openMediaUploadModal('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-upload mr-0.5 sm:mr-1"></i>上传素材</button>
            <?php if ($showPickerConfirmButton): ?>
            <button id="media-set-cover-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-blue-500 text-white rounded-lg text-sm hover:bg-blue-600 hover:shadow-md active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-blue-500 disabled:hover:shadow-sm disabled:active:scale-100" onclick="setSelectedMediaAsCover('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')" disabled><i class="fa-solid fa-check mr-0.5 sm:mr-1"></i><?php echo htmlspecialchars($pickerConfirmLabel, ENT_QUOTES, 'UTF-8'); ?></button>
            <?php endif; ?>
        </div>
    </div>
    <div class="mb-4 text-sm text-gray-600 flex items-center gap-2 bg-gray-50/50 px-4 py-2.5 rounded-lg border border-gray-100 flex-shrink-0">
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

    <form id="media-batch-form-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="flex-1 min-h-0 flex flex-col overflow-visible">
        <?php if ($viewMode === 'thumb'): ?>
            <div class="grid gap-3 overflow-y-auto p-1 pb-4 content-start flex-1 min-h-0" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">
                <?php if ($search !== ''): ?>
                    <a href="<?php echo htmlspecialchars($wbBase . ($folderId !== null ? '&folder=' . rawurlencode((string)$folderId) : '') . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode), ENT_QUOTES, 'UTF-8'); ?>" class="w-full aspect-square bg-gray-50 rounded-lg border border-gray-200 flex flex-col items-center justify-center cursor-pointer hover:bg-gray-100 transition-colors relative">
                        <i class="fa-solid fa-reply text-gray-400 text-4xl mb-2"></i>
                        <div class="text-xs font-medium text-gray-600 truncate px-1 w-full text-center">退出搜索</div>
                    </a>
                <?php elseif ($folderId !== null): ?>
                    <?php
                        $upUrl = $wbBase . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode);
                        if ($parentFolderId !== null) {
                            $upUrl .= '&folder=' . rawurlencode((string) $parentFolderId);
                        }
                    ?>
                    <a href="<?php echo htmlspecialchars($upUrl, ENT_QUOTES, 'UTF-8'); ?>" style="aspect-ratio: 1 / 1;" class="group bg-white border border-dashed border-gray-300 rounded-xl p-4 hover:border-primary hover:shadow-md transition-all cursor-pointer text-center flex flex-col items-center justify-center">
                        <div class="w-12 h-12 rounded-full bg-transparent border border-gray-200 flex items-center justify-center mb-2">
                            <i class="fa-solid fa-arrow-up text-gray-400 text-2xl"></i>
                        </div>
                        <div class="text-sm font-medium text-gray-700">返回上一层</div>
                    </a>
                <?php endif; ?>
                <?php foreach ($children as $folder): ?>
                    <?php $folderUrl = $wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort) . '&view=' . rawurlencode($viewMode); ?>
                    <div class="group bg-white border border-gray-200 rounded-xl p-2 relative hover:border-amber-300 hover:shadow-md transition-all flex flex-col" style="aspect-ratio: 1 / 1;">
                        <label class="absolute top-3 left-3 z-20 bg-white/90 backdrop-blur rounded p-0.5 shadow-sm opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity <?php echo $pickerDisableFolderSelect ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'; ?>">
                            <input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folder['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($folder['parent_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $pickerDisableFolderSelect ? 'disabled data-folder-select-disabled="1"' : ''; ?> class="rounded border-gray-300 text-primary focus:ring-primary/20 w-4 h-4 block <?php echo $pickerDisableFolderSelect ? 'cursor-not-allowed' : 'cursor-pointer'; ?>" onclick="event.stopPropagation()">
                        </label>
                        <a href="<?php echo htmlspecialchars($folderUrl, ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="flex-1 min-h-0 flex flex-col p-0">
                            <div class="flex-1 min-h-0 relative mb-2">
                                <div class="h-full bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">
                                    <i class="fa-solid fa-folder text-6xl text-amber-400 group-hover:scale-110 transition-transform duration-300"></i>
                                </div>
                            </div>
                            <div class="text-xs font-medium text-gray-700 truncate px-1 w-full text-center" title="<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if ($search !== ''): ?>
                            <div class="text-[10px] text-gray-400 truncate px-1 w-full text-center mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </a>
                        <div class="absolute right-2 bottom-2 z-20 inline-flex items-center gap-1.5 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity">
                            <div class="hidden min-[1100px]:inline-flex items-center gap-1.5">
                                <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="重命名" onclick="renameMediaFolder('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>',<?php echo (int) $folder['id']; ?>,'<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil"></i></button>
                                <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-red-500 border border-red-100 hover:bg-red-50 transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="删除" onclick='deleteMediaFolder(<?php echo json_encode((string) $mediaType, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,<?php echo (int) $folder["id"]; ?>,<?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash"></i></button>
                            </div>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" onclick="openMediaItemContextMenu['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'](this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($files as $file): ?>
                    <div class="group bg-white border border-gray-200 rounded-xl p-2 relative hover:border-primary/50 hover:shadow-md transition-all flex flex-col" style="aspect-ratio: 1 / 1;">
                        <label class="absolute top-3 left-3 z-20 bg-white/90 backdrop-blur rounded p-0.5 shadow-sm opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity cursor-pointer">
                            <input type="checkbox" name="selected_ids[]" value="<?php echo (int) $file['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($file['folder_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 w-4 h-4 block cursor-pointer" onclick="event.stopPropagation()">
                        </label>
                        <div class="flex-1 min-h-0 relative mb-2 cursor-pointer" onclick="if('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>' !== 'other') previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')">
                            <div class="h-full bg-transparent rounded-lg flex items-center justify-center overflow-hidden relative">
                            <?php if ($mediaType === 'image'): ?>
                                <?php if (!empty($file['thumb_path'])): ?>
                                <img src="<?php echo htmlspecialchars((string) $file['thumb_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" data-original-src="<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-500" alt="" draggable="false">
                                <?php else: ?>
                                <div class="w-full h-full flex flex-col items-center justify-center text-gray-400 bg-gray-50">
                                    <i class="fa-regular fa-image text-3xl mb-2"></i>
                                    <span class="text-[11px]">无缩略图</span>
                                </div>
                                <?php endif; ?>
                            <?php elseif ($mediaType === 'video'): ?>
                                <video src="<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>#t=0.001" class="w-full h-full object-contain" preload="metadata"></video>
                            <?php elseif ($mediaType === 'audio'): ?>
                                <div class="w-full h-full relative flex items-center justify-center">
                                    <img data-audio-cover-src="<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" class="w-full h-full object-contain hidden" alt="" draggable="false">
                                    <div data-audio-cover-fallback class="text-center p-2 w-full flex flex-col items-center justify-center h-full">
                                        <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mb-2"><i class="fa-solid fa-music text-2xl text-blue-500"></i></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center p-2 w-full flex flex-col items-center justify-center h-full">
                                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mb-2"><i class="fa-solid fa-file text-2xl text-blue-500"></i></div>
                                </div>
                            <?php endif; ?>
                            </div>
                        </div>
                        <div class="absolute right-2 bottom-2 z-20 inline-flex items-center gap-1.5 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity">
                            <?php if ($mediaType === 'image'): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="预览" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','image')"><i class="fa-solid fa-eye"></i></button>
                            <?php if ($isPicker ?? false): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-700 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="<?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?>" data-action="insert" onclick="insertMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>', 'image', '<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars((string) ($file['thumb_path'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-check"></i></button>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($mediaType === 'video'): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="播放" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','video')"><i class="fa-solid fa-play"></i></button>
                            <?php if ($isPicker ?? false): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-700 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="<?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?>" data-action="insert" onclick="insertMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>', 'video', '<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars((string) ($file['thumb_path'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-check"></i></button>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($mediaType === 'audio'): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="播放" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','audio')"><i class="fa-solid fa-play"></i></button>
                            <?php if ($isPicker ?? false): ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-700 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" title="<?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?>" data-action="insert" onclick="insertMediaAssetFromElement(this, '<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>', 'audio', '<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid <?php echo htmlspecialchars($pickerInsertIconClass, ENT_QUOTES, 'UTF-8'); ?>"></i></button>
                            <?php endif; ?>
                            <?php endif; ?>
                            <button type="button" class="w-7 h-7 rounded-full bg-white/90 text-gray-600 border border-gray-200 hover:bg-white hover:text-primary transition-colors shadow-sm flex items-center justify-center cursor-pointer" onclick="openMediaItemContextMenu['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'](this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                        </div>
                        <div class="text-xs font-medium text-gray-700 truncate px-1" title="<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="text-[11px] text-gray-500 truncate px-1 mt-0.5">大小: <?php echo htmlspecialchars($formatMediaFileSize((int) ($file['file_size'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if ($search !== ''): ?>
                        <div class="text-[10px] text-gray-400 truncate px-1 mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                        <div id="upload-progress-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>-<?php echo (int) $file['id']; ?>" class="hidden mt-2">
                            <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-primary w-0 transition-all duration-150"></div></div>
                            <div class="text-[11px] text-gray-500 mt-1">上传中... 0%</div>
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
                        <thead class="bg-gray-50 text-gray-500 font-medium border-b border-gray-200 sticky top-0 z-10" onclick="window.clearMediaSelection('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');">
                        <tr>
                            <th class="px-4 py-2.5 w-12 text-center" onclick="event.stopPropagation();">
                                <?php if (!$pickerSingleSelectMode): ?>
                                <input type="checkbox" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer" onclick="toggleMediaAll(this,'media-batch-form-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')">
                                <?php endif; ?>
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
                                <td class="px-4 py-2.5 text-center"><input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folder['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($folder['parent_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $pickerDisableFolderSelect ? 'disabled data-folder-select-disabled="1"' : ''; ?> class="rounded border-gray-300 text-primary focus:ring-primary/20 <?php echo $pickerDisableFolderSelect ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'; ?>"></td>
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
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="renameMediaFolder('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>',<?php echo (int) $folder['id']; ?>,'<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deleteMediaFolder(<?php echo json_encode((string) $mediaType, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,<?php echo (int) $folder["id"]; ?>,<?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                    </div>
                                    <div class="min-[1100px]:hidden relative inline-block text-left">
                                        <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openMediaItemContextMenu['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'](this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($files as $file): ?>
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="px-4 py-2.5 text-center"><input type="checkbox" name="selected_ids[]" value="<?php echo (int) $file['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($file['folder_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer"></td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-3 w-full">
                                        <?php if ($mediaType === 'image'): ?>
                                            <div class="w-10 h-10 rounded-md overflow-hidden bg-gray-100 border border-gray-200 flex-shrink-0 cursor-pointer" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','image')"><img src="<?php echo htmlspecialchars(!empty($file['thumb_path']) ? (string) $file['thumb_path'] : (string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" data-original-src="<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" class="w-full h-full object-contain" alt="" draggable="false"></div>
                                        <?php elseif ($mediaType === 'video'): ?>
                                            <div class="w-10 h-10 rounded-md overflow-hidden bg-gray-100 border border-gray-200 relative flex-shrink-0 group">
                                                <video src="<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>#t=0.001" class="w-full h-full object-contain" preload="metadata"></video>
                                                <button type="button" class="absolute inset-0 bg-transparent min-[1100px]:bg-black/30 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity flex items-center justify-center cursor-pointer" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','video')" title="播放">
                                                    <span class="hidden min-[1100px]:flex w-7 h-7 rounded-full bg-white/90 text-gray-800 items-center justify-center shadow-sm"><i class="fa-solid fa-play text-xs"></i></span>
                                                </button>
                                            </div>
                                        <?php elseif ($mediaType === 'audio'): ?>
                                            <div class="w-10 h-10 rounded-md overflow-hidden bg-gray-100 border border-gray-200 flex-shrink-0 relative group">
                                                <img data-audio-cover-src="<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>" class="w-full h-full object-contain hidden" alt="" draggable="false">
                                                <div data-audio-cover-fallback class="absolute inset-0 flex items-center justify-center bg-blue-50 border border-blue-100">
                                                    <i class="fa-solid fa-music text-blue-500 text-xl"></i>
                                                </div>
                                                <button type="button" class="absolute inset-0 bg-transparent min-[1100px]:bg-black/30 opacity-100 min-[1100px]:opacity-0 min-[1100px]:group-hover:opacity-100 transition-opacity flex items-center justify-center cursor-pointer" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','audio')" title="播放">
                                                    <span class="hidden min-[1100px]:flex w-7 h-7 rounded-full bg-white/90 text-gray-800 items-center justify-center shadow-sm"><i class="fa-solid fa-play text-xs"></i></span>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <div class="w-10 h-10 rounded-md bg-gray-50 border border-gray-200 flex items-center justify-center flex-shrink-0"><i class="fa-solid fa-file text-gray-400 text-xl"></i></div>
                                        <?php endif; ?>
                                        <div class="flex flex-col min-w-0 flex-1">
                                            <span class="truncate font-medium text-gray-800" title="<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <div class="text-[11px] text-gray-500 truncate mt-0.5 hidden min-[1100px]:block">大小: <?php echo htmlspecialchars($formatMediaFileSize((int) ($file['file_size'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php if ($search !== ''): ?>
                                            <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($file['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endif; ?>
                                            <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5 text-left">
                                                <div>类型: <?php echo htmlspecialchars((string) $typeLabel[$mediaType], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div>大小: <?php echo htmlspecialchars($formatMediaFileSize((int) ($file['file_size'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $file['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $typeLabel[$mediaType], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $file['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="action-buttons hidden min-[1100px]:flex items-center gap-1.5 flex-nowrap whitespace-nowrap justify-end">
                                        <?php if ($mediaType === 'image'): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','image')"><i class="fa-solid fa-eye mr-1"></i>预览</button>
                                        <?php if ($isPicker ?? false): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-primary text-white border border-primary hover:bg-primary/90 transition-colors shadow-sm cursor-pointer whitespace-nowrap" data-action="insert" onclick="insertMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>','image','<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid <?php echo htmlspecialchars($pickerInsertIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?></button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($mediaType === 'video'): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','video')"><i class="fa-solid fa-play mr-1"></i>播放</button>
                                        <?php if ($isPicker ?? false): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-primary text-white border border-primary hover:bg-primary/90 transition-colors shadow-sm cursor-pointer whitespace-nowrap" data-action="insert" onclick="insertMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>','video','<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid <?php echo htmlspecialchars($pickerInsertIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?></button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($mediaType === 'audio'): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="previewMediaAsset('<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo rawurlencode((string) $file['updated_at']); ?>','audio')"><i class="fa-solid fa-play mr-1"></i>播放</button>
                                        <?php if ($isPicker ?? false): ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-primary text-white border border-primary hover:bg-primary/90 transition-colors shadow-sm cursor-pointer whitespace-nowrap" data-action="insert" onclick="insertMediaAssetFromElement(this, '<?php echo htmlspecialchars((string) $file['storage_path'], ENT_QUOTES, 'UTF-8'); ?>', 'audio', '<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid <?php echo htmlspecialchars($pickerInsertIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?></button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="renameMediaFile('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>',<?php echo (int) $file['id']; ?>,'<?php echo htmlspecialchars((string) $file['file_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="replaceMediaFile('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>',<?php echo (int) $file['id']; ?>, '<?php echo htmlspecialchars(pathinfo((string) $file['file_name'], PATHINFO_EXTENSION), ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-refresh mr-1"></i>替换</button>
                                        <button type="button" class="text-xs px-2 py-1.5 rounded bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deleteMediaFile(<?php echo json_encode((string) $mediaType, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,<?php echo (int) $file["id"]; ?>,<?php echo json_encode((string) ($file["file_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                    </div>
                                    <div class="min-[1100px]:hidden relative inline-block text-left">
                                        <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openMediaItemContextMenu['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'](this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                    </div>
                                    <div id="upload-progress-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>-<?php echo (int) $file['id']; ?>" class="hidden mt-2 w-full max-w-[120px] ml-auto">
                                        <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-primary w-0 transition-all duration-150"></div></div>
                                        <div class="text-[11px] text-gray-500 mt-1">上传中... 0%</div>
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

<style>
#media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> button,
#media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> [onclick],
#media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> [role="button"] {
    cursor: pointer;
}
#media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> {
    transition: opacity 220ms ease, padding 220ms ease;
}
#media-preview-panel-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> {
    transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease, max-width 220ms ease, height 220ms ease, border-radius 220ms ease;
    will-change: transform, opacity, max-width, height, border-radius;
    backface-visibility: hidden;
}
#media-preview-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?> {
    transition: height 220ms ease;
    height: auto;
}
#media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>.media-preview-overlay-max {
    padding: 0;
}
#media-preview-panel-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>.media-preview-panel-max {
    max-width: 100vw;
    width: 100vw !important;
    height: 100vh;
    border-radius: 0;
}
#media-preview-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>.media-preview-body-max {
    height: calc(100vh - 69px) !important;
    max-height: none !important;
}
#media-preview-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>.media-preview-body-max > video,
#media-preview-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>.media-preview-body-max > img {
    max-height: 100% !important;
    height: 100% !important;
}
</style>

<div id="tw-media-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 200;">
    <div id="tw-media-panel-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-semibold text-gray-800" id="tw-media-title-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>">操作</h3>
            <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition-colors" onclick="closeMediaModal('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="px-6 py-5 text-sm text-gray-700" id="tw-media-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>"></div>
    </div>
</div>

<div id="media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm items-center justify-center p-6 opacity-0 transition-opacity duration-300" style="z-index: 210;">
    <div id="media-preview-panel-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="inline-block align-middle w-auto max-w-[96vw] bg-white rounded-2xl overflow-hidden transform scale-95 opacity-0 transition-all duration-300 shadow-2xl">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div class="min-w-0 pr-4">
                <h3 id="media-preview-title-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="text-lg font-semibold text-gray-900 truncate">媒体预览</h3>
            </div>
            <div class="flex items-center gap-1 flex-shrink-0">
                <button id="media-preview-max-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="w-9 h-9 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition-colors" title="最大化" aria-label="最大化预览">
                    <i class="fa-solid fa-expand"></i>
                </button>
                <button id="media-preview-close-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" type="button" class="w-9 h-9 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition-colors">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
        </div>
        <div id="media-preview-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="bg-white max-h-[85vh] w-auto flex items-center justify-center relative overflow-hidden"></div>
    </div>
</div>

<div id="media-context-menu-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden fixed bg-white rounded-lg shadow-xl border border-gray-100 py-1 w-fit" style="z-index: 150;">
    <div id="media-context-menu-folder-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden flex flex-col">
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-folder-open fa-fw mr-2 text-gray-400"></i>打开</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-arrow-up-right-from-square fa-fw mr-2 text-gray-400"></i>打开所在目录</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
    </div>
    <div id="media-context-menu-file-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden flex flex-col">
        <?php if ($isPicker ?? false): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-primary font-medium text-sm cursor-pointer whitespace-nowrap" data-action="insert"><i class="fa-solid <?php echo htmlspecialchars($pickerInsertIconClass, ENT_QUOTES, 'UTF-8'); ?> fa-fw mr-2"></i><?php echo htmlspecialchars($pickerItemInsertLabel, ENT_QUOTES, 'UTF-8'); ?></button>
        <?php endif; ?>
        <?php if ($mediaType === 'image'): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-eye fa-fw mr-2 text-gray-400"></i>预览</button>
        <?php elseif ($mediaType === 'video' || $mediaType === 'audio'): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-play fa-fw mr-2 text-gray-400"></i>播放</button>
        <?php else: ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-file fa-fw mr-2 text-gray-400"></i>打开</button>
        <?php endif; ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-arrow-up-right-from-square fa-fw mr-2 text-gray-400"></i>打开所在目录</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="replace"><i class="fa-solid fa-refresh fa-fw mr-2 text-gray-400"></i>替换</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
    </div>
    <div id="media-context-menu-multiple-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden flex flex-col">
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
    </div>
    <div id="media-context-menu-empty-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>" class="hidden flex flex-col">
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="new-folder"><i class="fa-solid fa-folder-plus fa-fw mr-2 text-gray-400"></i>新建文件夹</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="upload"><i class="fa-solid fa-upload fa-fw mr-2 text-gray-400"></i>上传素材</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="paste"><i class="fa-solid fa-paste fa-fw mr-2 text-gray-400"></i>粘贴</button>
    </div>
</div>


<?php echo renderAudioCoverSharedScript(); ?>
<script>
window.toggleMediaDropdown = function(btn, evt) {
    var e = evt || window.event;
    if (e && typeof e.stopPropagation === 'function') {
        e.stopPropagation();
    }
    var menu = btn.nextElementSibling;
    var isHidden = menu.classList.contains('hidden');
    
    // 1. 先关闭右键菜单
    if (typeof hideMediaContextMenu === 'function') {
        hideMediaContextMenu();
    }
    
    // 2. 关闭右上角主菜单 (data-dropdown-root)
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
        // 调整弹出方向，避免遮挡按钮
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

if (!window.mediaPageState) window.mediaPageState = {};
window.mediaPageState['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'] = {
    folder: <?php echo $folderId === null ? 'null' : (int) $folderId; ?>,
    search: <?php echo json_encode($search, JSON_UNESCAPED_UNICODE); ?>,
    sort: <?php echo json_encode($sort, JSON_UNESCAPED_UNICODE); ?>,
    view: <?php echo json_encode($viewMode, JSON_UNESCAPED_UNICODE); ?>
};
if (!window.mediaFolderTreeData) window.mediaFolderTreeData = {};
var mediaRootEl = document.getElementById('media-root-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
var mediaFolderTreeJson = mediaRootEl ? mediaRootEl.getAttribute('data-folder-tree') : '[]';
try {
    window.mediaFolderTreeData['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'] = JSON.parse(mediaFolderTreeJson || '[]');
} catch (e) {
    window.mediaFolderTreeData['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'] = [];
}
if (!window.mediaLevelNameData) window.mediaLevelNameData = {};
var mediaLevelNameJson = mediaRootEl ? mediaRootEl.getAttribute('data-level-name') : '{"folders":[],"files":[]}';
try {
    window.mediaLevelNameData['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'] = JSON.parse(mediaLevelNameJson || '{"folders":[],"files":[]}');
} catch (e) {
    window.mediaLevelNameData['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'] = { folders: [], files: [] };
}
if (!window.adjustMediaActionMenuDirection) {
    window.adjustMediaActionMenuDirection = function(host) {
        if (!host) return;
        var menu = host.querySelector('[data-media-action-menu]');
        if (!menu) return;
        menu.classList.remove('top-full', 'bottom-full');
        var hostRect = host.getBoundingClientRect();
        var spaceBelow = window.innerHeight - hostRect.bottom;
        if (spaceBelow >= 150) {
            menu.classList.add('top-full');
        } else {
            menu.classList.add('bottom-full');
        }
    };
}
if (!window.initMediaPage) {
    window.mediaPendingAction = {};
    window.mediaShowHint = function(type, message) {
        if (window.showTwModal) window.showTwModal({ type: 'error', title: '提示', message: message || '操作失败' });
    };
    window.mediaNormalizeName = function(name) {
        return String(name || '').trim();
    };
    window.mediaHasFolderName = function(type, name, excludeName) {
        var n = window.mediaNormalizeName(name);
        if (!n) return false;
        var ex = window.mediaNormalizeName(excludeName);
        var level = (window.mediaLevelNameData && window.mediaLevelNameData[type]) ? window.mediaLevelNameData[type] : null;
        var list = level && Array.isArray(level.folders) ? level.folders : [];
        for (var i = 0; i < list.length; i++) {
            var cur = window.mediaNormalizeName(list[i]);
            if (!cur) continue;
            if (cur === n && (ex === '' || cur !== ex)) return true;
        }
        return false;
    };
    window.mediaHasFileName = function(type, name, excludeName) {
        var n = window.mediaNormalizeName(name);
        if (!n) return false;
        var ex = window.mediaNormalizeName(excludeName);
        var level = (window.mediaLevelNameData && window.mediaLevelNameData[type]) ? window.mediaLevelNameData[type] : null;
        var list = level && Array.isArray(level.files) ? level.files : [];
        for (var i = 0; i < list.length; i++) {
            var cur = window.mediaNormalizeName(list[i]);
            if (!cur) continue;
            if (cur === n && (ex === '' || cur !== ex)) return true;
        }
        return false;
    };
    
    window.mediaIsFolderDescendant = function(type, childFolderId, parentFolderId) {
        if (!childFolderId || !parentFolderId) return false;
        
        var folderTree = window.mediaFolderTreeData && window.mediaFolderTreeData[type] ? window.mediaFolderTreeData[type] : [];
        var folderMap = {};
        
        // 构建文件夹映射
        folderTree.forEach(function(folder) {
            folderMap[folder.id] = folder;
        });
        
        // 检查目标文件夹是否是源文件夹的子文件夹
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
    window.setWorkbenchViewPref = function(type, view) {
        var v = view === 'thumb' ? 'thumb' : 'list';
        document.cookie = 'wb_view_' + encodeURIComponent(type) + '=' + encodeURIComponent(v) + '; path=/; max-age=31536000';
    };
    <?php
    $normalizeFormats = static function (string $raw): array {
        $parts = array_map(static function ($v) {
            return strtolower(trim((string) $v));
        }, explode(',', $raw));
        $parts = array_values(array_filter($parts, static function ($v) {
            return $v !== '';
        }));
        return array_values(array_unique($parts));
    };
    $imageAllowedFormats = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $videoAllowed = $normalizeFormats((string) ($siteSettings['video_allowed_formats'] ?? 'mp4,webm,ogg'));
    $videoCustom = $normalizeFormats((string) ($siteSettings['video_custom_formats'] ?? ''));
    $videoEnabledCustom = array_values(array_intersect($videoCustom, $videoAllowed));
    $videoAllowedFormatsForView = array_values(array_unique(array_merge($videoAllowed, $videoEnabledCustom)));
    $audioAllowed = $normalizeFormats((string) ($siteSettings['audio_allowed_formats'] ?? 'mp3,wav,ogg'));
    $audioCustom = $normalizeFormats((string) ($siteSettings['audio_custom_formats'] ?? ''));
    $audioEnabledCustom = array_values(array_intersect($audioCustom, $audioAllowed));
    $audioAllowedFormatsForView = array_values(array_unique(array_merge($audioAllowed, $audioEnabledCustom)));
    ?>
    window.mediaAllowedFormats = window.mediaAllowedFormats || {
        image: <?php echo json_encode($imageAllowedFormats, JSON_UNESCAPED_UNICODE); ?>,
        video: <?php echo json_encode($videoAllowedFormatsForView, JSON_UNESCAPED_UNICODE); ?>,
        audio: <?php echo json_encode($audioAllowedFormatsForView, JSON_UNESCAPED_UNICODE); ?>
    };
    window.getMediaAllowedFormats = function(type) {
        var conf = window.mediaAllowedFormats || {};
        var result = Array.isArray(conf[type]) ? conf[type] : [];
        return result.map(function(ext){ return String(ext || '').toLowerCase().trim(); }).filter(function(ext){ return ext !== ''; });
    };
    window.getMediaAllowedFormatsText = function(type) {
        var items = window.getMediaAllowedFormats(type).map(function(ext){ return '.' + ext; });
        return items.length ? items.join(', ') : '';
    };
    window.getMediaAllAllowedFormatsText = function() {
        return '图片：' + window.getMediaAllowedFormatsText('image') + '；视频：' + window.getMediaAllowedFormatsText('video') + '；音频：' + window.getMediaAllowedFormatsText('audio');
    };

    window.initMediaDragAndDrop = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
        if (!form) return;
        
        // 防止重复绑定
        if (form.dataset.dragAndDropBound === 'true') return;
        form.dataset.dragAndDropBound = 'true';
        
        var activeDrags = 0;
        var dropOverlay = null;
        
        // 创建拖拽提示遮罩
        function getDropOverlay() {
            if (!dropOverlay) {
                dropOverlay = document.createElement('div');
                dropOverlay.className = 'absolute inset-0 bg-blue-50/60 backdrop-blur-sm border-2 border-dashed border-primary rounded-xl flex items-center justify-center z-50 pointer-events-none transition-opacity duration-300 opacity-0';
                dropOverlay.innerHTML = `
                    <div class="text-center">
                        <i class="fa-solid fa-cloud-arrow-up text-5xl text-primary mb-3"></i>
                        <div class="text-lg font-medium text-primary">释放以上传文件</div>
                    </div>
                `;
                dropOverlay.style.position = 'absolute';
                dropOverlay.style.top = '0';
                dropOverlay.style.left = '0';
                dropOverlay.style.right = '0';
                dropOverlay.style.bottom = '0';
                
                // 确保 form 是相对定位
                if (getComputedStyle(form).position === 'static') {
                    form.style.position = 'relative';
                }
                form.appendChild(dropOverlay);
            }
            return dropOverlay;
        }
        
        function showDropOverlay() {
            var overlay = getDropOverlay();
            // 强制回流以确保过渡动画生效
            void overlay.offsetWidth;
            overlay.classList.remove('opacity-0');
            overlay.classList.add('opacity-100');
        }
        
        function hideDropOverlay() {
            if (dropOverlay) {
                dropOverlay.classList.remove('opacity-100');
                dropOverlay.classList.add('opacity-0');
            }
        }
        
        // 阻止默认拖拽行为
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function(eventName) {
            form.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
            }, false);
        });
        
        // 拖拽进入
        form.addEventListener('dragenter', function(e) {
            activeDrags++;
            showDropOverlay();
        }, false);
        
        // 拖拽悬停
        form.addEventListener('dragover', function(e) {
            e.dataTransfer.dropEffect = 'copy';
        }, false);
        
        // 拖拽离开
        form.addEventListener('dragleave', function(e) {
            activeDrags--;
            if (activeDrags <= 0) {
                activeDrags = 0;
                hideDropOverlay();
            }
        }, false);
        
        // 放置文件
        form.addEventListener('drop', function(e) {
            activeDrags = 0;
            hideDropOverlay();
            
            var files = e.dataTransfer.files;
            if (!files || files.length === 0) return;
            
            // 过滤文件格式
            var validFiles = [];
            var prefix = type === 'video' ? 'video/' : (type === 'audio' ? 'audio/' : 'image/');
            for (var i = 0; i < files.length; i++) {
                if (files[i].type.startsWith(prefix)) {
                    validFiles.push(files[i]);
                }
            }
            
            if (validFiles.length === 0) {
                if (window.showTwModal) {
                    window.showTwModal({ type: 'warning', title: '提示', message: '拖入的文件格式不符合当前分类要求。当前允许：' + window.getMediaAllowedFormatsText(type) });
                }
                return;
            }
            
            // 打开上传弹窗
            window.openMediaUploadModal(type);
            
            // 等待弹窗渲染完成后填充文本
            setTimeout(function() {
                var fileInput = document.getElementById('tw-upload-files-' + type);
                if (fileInput) {
                    // 创建新的 FileList
                    var dt = new DataTransfer();
                    for (var i = 0; i < validFiles.length; i++) {
                        dt.items.add(validFiles[i]);
                    }
                    fileInput.files = dt.files;
                    
                    // 触发预览
                    window.previewMediaUploadFiles(type);
                }
            }, 100);
        }, false);
    };

    window.initMediaPage = function(type) {
        var state = window.mediaPageState[type];
        if (!state) return;
        var root = document.getElementById('media-root-' + type);
        var folderTreeRaw = root ? root.getAttribute('data-folder-tree') : '';
        if (folderTreeRaw) {
            try {
                if (!window.mediaFolderTreeData) window.mediaFolderTreeData = {};
                window.mediaFolderTreeData[type] = JSON.parse(folderTreeRaw);
            } catch (e) {}
        }
        
        // 更新当前目录下的文件名列表
        var levelNameDataRaw = root ? root.getAttribute('data-level-name') : '';
        if (levelNameDataRaw) {
            try {
                if (!window.mediaLevelNameData) window.mediaLevelNameData = {};
                window.mediaLevelNameData[type] = JSON.parse(levelNameDataRaw);
            } catch (e) {}
        }
        
        // 更新当前目录下的文件名列表
        var levelNameDataRaw = root ? root.getAttribute('data-level-name') : '';
        if (levelNameDataRaw) {
            try {
                if (!window.mediaLevelNameData) window.mediaLevelNameData = {};
                window.mediaLevelNameData[type] = JSON.parse(levelNameDataRaw);
            } catch (e) {}
        }
        var form = document.getElementById('media-search-form-' + type);
        if (form && !form.dataset.bound) {
            form.dataset.bound = '1';
            form.addEventListener('submit', function(e){
                e.preventDefault();
                var input = document.getElementById('media-search-input-' + type);
                state.search = input ? input.value.trim() : '';
                refreshMediaRoot(type, true);
            });
        }
        if (typeof window.loadAudioCovers === 'function') window.loadAudioCovers(type);
        if (typeof window.setWorkbenchViewPref === 'function') window.setWorkbenchViewPref(type, state.view);
        var batchForm = document.getElementById('media-batch-form-' + type);
        if (batchForm && typeof window.syncMediaAllChecker === 'function') window.syncMediaAllChecker(batchForm);
        if (typeof window.syncMediaBatchButtons === 'function') window.syncMediaBatchButtons(type);
        if (typeof window.syncClipboardUI === 'function') window.syncClipboardUI(type);
        if (typeof window.initMediaDragAndDrop === 'function') window.initMediaDragAndDrop(type);
    };
    window.syncMediaBatchButtons = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
        var delBtn = document.getElementById('media-batch-delete-btn-' + type);
        var copyBtn = document.getElementById('media-copy-btn-' + type);
        var cutBtn = document.getElementById('media-cut-btn-' + type);
        var setCoverBtn = document.getElementById('media-set-cover-btn-' + type);
        if (!form) return;
        var checkedCount = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').length;
        var fileCheckedCount = form.querySelectorAll('input[type="checkbox"][name="selected_ids[]"]:checked').length;
        var disabled = checkedCount < 1;
        if (delBtn) delBtn.disabled = disabled;
        if (copyBtn) copyBtn.disabled = disabled;
        if (cutBtn) cutBtn.disabled = disabled;
        if (setCoverBtn) setCoverBtn.disabled = fileCheckedCount < 1;
    };
        window.loadAudioCovers = function(type) {
            var root = document.getElementById('media-root-' + type);
            if (!root) return;
            root.querySelectorAll('img[data-audio-cover-src]').forEach(function(img){
                if (img.dataset.coverLoaded) return;
                img.dataset.coverLoaded = '1';
                var src = img.getAttribute('data-audio-cover-src') || '';
                if (!src) return;
                window.extractAudioCover(src).then(function(url){
                    if (!url) return;
                    img.src = url;
                    img.classList.remove('hidden');
                    var parent = img.parentElement;
                    if (!parent) return;
                    var fb = parent.querySelector('[data-audio-cover-fallback]');
                    if (fb) fb.classList.add('hidden');
                });
            });
        };
    window.mediaBuildUrl = function(type) {
        var state = window.mediaPageState[type];
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        url.searchParams.set('wb', type);
        if (state.folder === null || state.folder === '' || typeof state.folder === 'undefined') url.searchParams.delete('folder'); else url.searchParams.set('folder', String(state.folder));
        if (state.search) url.searchParams.set('search', state.search); else url.searchParams.delete('search');
        if (state.sort) url.searchParams.set('sort', state.sort); else url.searchParams.delete('sort');
        if (state.view) url.searchParams.set('view', state.view); else url.searchParams.delete('view');
        return url;
    };
    window.refreshMediaRoot = function(type, pushState) {
        var url = window.mediaBuildUrl(type);
        fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function(r){ return r.text(); }).then(function(html){
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var next = doc.getElementById('media-root-' + type);
            var cur = document.getElementById('media-root-' + type);
            if (next && cur) {
                cur.outerHTML = next.outerHTML;
            }
            if (typeof window.syncWorkbenchStorageUsageFromDoc === 'function') {
                window.syncWorkbenchStorageUsageFromDoc(doc);
            }
            if (pushState) window.history.replaceState({}, '', url.toString());
            window.initMediaPage(type);
        });
    };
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
    window.mediaAjaxAction = function(type, formData) {
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        url.searchParams.set('wb', type);
        return fetch(url.toString(), {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: formData
        }).then(function(r) {
            return r.json().catch(function() {
                throw new Error('服务器响应无效');
            }).then(function(data) {
                if ((!r.ok || data.success === false) && !(data && data.need_resolution)) {
                    throw new Error(data && data.message ? data.message : '操作失败');
                }
                return data;
            });
        });
    };
    window.setMediaUploadProgress = function(type, id, percent, visible, text) {
        var wrap = document.getElementById('upload-progress-' + type + '-' + id);
        if (!wrap) return;
        var bar = wrap.querySelector('.h-full');
        var label = wrap.querySelector('.text-\\[11px\\]');
        if (visible) {
            wrap.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
        }
        if (bar) {
            bar.style.width = String(Math.max(0, Math.min(100, percent || 0))) + '%';
        }
        if (label) {
            label.textContent = text || ('上传中... ' + String(Math.max(0, Math.min(100, percent || 0))) + '%');
        }
    };
    window.openMediaModal = function(type, title, html, options) {
        var overlay = document.getElementById('tw-media-overlay-' + type);
        var panel = document.getElementById('tw-media-panel-' + type);
        var titleEl = document.getElementById('tw-media-title-' + type);
        var body = document.getElementById('tw-media-body-' + type);
        if (!overlay || !panel || !titleEl || !body) return;
        var closeOnBackdrop = !!(options && options.closeOnBackdrop);
        overlay.setAttribute('data-close-on-backdrop', closeOnBackdrop ? '1' : '0');
        if (!overlay.hasAttribute('data-backdrop-bound')) {
            overlay.setAttribute('data-backdrop-bound', '1');
            overlay.addEventListener('click', function(e) {
                if (e.target !== overlay) return;
                if ((overlay.getAttribute('data-close-on-backdrop') || '0') !== '1') return;
                window.closeMediaModal(type);
            });
        }
        titleEl.textContent = title;
        body.innerHTML = html;
        overlay.classList.remove('hidden');
        void overlay.offsetWidth;
        overlay.classList.remove('opacity-0');
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
    };
    window.closeMediaModal = function(type, forceClose) {
        var submitBtn = document.getElementById('tw-upload-submit-btn-' + type);
        var isUploading = submitBtn && submitBtn.disabled && submitBtn.innerHTML.indexOf('上传中') !== -1;
        
        if (!forceClose && isUploading) {
            // 暂停上传（不中断，只是挂起后续请求；XHR 没有标准 pause，这里表示不关闭弹窗）
            if (window.showTwModal) {
                window.showTwModal({
                    type: 'warning',
                    title: '中断上传',
                    message: '正在上传文件，确定要取消并中断所有上传吗？',
                    showCancel: true,
                    confirmText: '是',
                    cancelText: '否',
                    onConfirm: function() {
                        // 用户点击是，中断所有当前类型的上传请求
                        if (window.mediaUploadXhrs) {
                            var prefix = type + '_';
                            for (var key in window.mediaUploadXhrs) {
                                if (window.mediaUploadXhrs.hasOwnProperty(key) && key.startsWith(prefix)) {
                                    window.mediaUploadXhrs[key].abort();
                                    delete window.mediaUploadXhrs[key];
                                }
                            }
                        }
                        
                        // 恢复按钮状态
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '开始上传';
                        }
                        // 刷新一次列表，以防万一有部分文件已经完成了
                        refreshMediaRoot(type, false);
                        
                        // 强制关闭所有模态框并重置状态
                        var overlay = document.getElementById('tw-media-overlay-' + type);
                        var panel = document.getElementById('tw-media-panel-' + type);
                        if (overlay && panel) {
                            overlay.classList.add('opacity-0');
                            panel.classList.remove('scale-100', 'opacity-100');
                            panel.classList.add('scale-95', 'opacity-0');
                            setTimeout(function(){ overlay.classList.add('hidden'); }, 200);
                        }
                        
                        // 因为是从 twModal 触发的，确保 twModal 也能正确关闭
                        if (window.hideTwModal) {
                            window.hideTwModal();
                        }
                    },
                    onCancel: function() {
                        // 用户点击否，什么也不做，继续上传
                    }
                });
            }
            return; // 阻止直接关闭
        }

        var overlay = document.getElementById('tw-media-overlay-' + type);
        var panel = document.getElementById('tw-media-panel-' + type);
        if (!overlay || !panel) return;
        overlay.classList.add('opacity-0');
        panel.classList.remove('scale-100', 'opacity-100');
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function(){ overlay.classList.add('hidden'); }, 200);
    };
    window.openMediaFolderModal = function(type) {
        var html = `
            <div class="space-y-5">
                <input id="tw-folder-name-${type}" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="请输入文件夹名称">
                <div class="flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium" onclick="closeMediaModal('${type}')">取消</button>
                    <button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium" onclick="submitMediaCreateFolder('${type}')">确认</button>
                </div>
            </div>
        `;
        openMediaModal(type, '新建文件夹', html);
        setTimeout(function() {
            var input = document.getElementById('tw-folder-name-' + type);
            if (input) input.focus();
        }, 50);
    };
    window.submitMediaCreateFolder = function(type) {
        var state = window.mediaPageState[type];
        var input = document.getElementById('tw-folder-name-' + type);
        if (!input || !input.value.trim()) return;
        var folderName = input.value.trim();
        if (window.mediaHasFolderName(type, folderName, '')) {
            window.mediaShowHint(type, '同一层级下文件夹名称不可重复');
            return;
        }
        var fd = new FormData();
        fd.append('action', 'create_folder');
        fd.append('folder_name', folderName);
        if (state.folder !== null) fd.append('folder_id', String(state.folder));
        mediaAjaxAction(type, fd).then(function(data){
            if (data.success) {
                closeMediaModal(type);
                refreshMediaRoot(type, false);
                window.showTwToast({
                    type: 'success',
                    title: '成功',
                    message: data.message || '操作成功'
                });
            } else if (window.showTwModal) {
                window.showTwToast({ type: 'error', title: '错误', message: data.message || '操作失败' });
            }
        });
    };
    window.openMediaUploadModal = function(type) {
        var accept = type === 'video' ? 'video/*' : (type === 'audio' ? 'audio/*' : 'image/*');
        var allowedFormats = window.getMediaAllowedFormats(type);
        if (allowedFormats.length) {
            accept = allowedFormats.map(function(ext){ return '.' + ext; }).join(',');
        }
        var currentAllowedText = '当前分类允许：' + window.getMediaAllowedFormatsText(type);
        <?php
        $uploadTips = [];
        $maxSizeBytes = 0;
        $maxSizeMB = 0;
        if ($mediaType === 'image') {
            if (!empty($siteSettings['image_force_compress']) && $siteSettings['image_force_compress'] === '1') {
                if (!empty($siteSettings['image_max_size_pixel'])) {
                    $uploadTips[] = '超过 ' . $siteSettings['image_max_size_pixel'] . ' 像素将被压缩';
                }
            }
        } elseif ($mediaType === 'video') {
            if (!empty($siteSettings['video_max_size'])) {
                $maxSizeMB = (int)$siteSettings['video_max_size'];
                $maxSizeBytes = $maxSizeMB * 1024 * 1024;
                $uploadTips[] = '最大 ' . $maxSizeMB . ' MB';
            }
        } elseif ($mediaType === 'audio') {
            if (!empty($siteSettings['audio_max_size'])) {
                $maxSizeMB = (int)$siteSettings['audio_max_size'];
                $maxSizeBytes = $maxSizeMB * 1024 * 1024;
                $uploadTips[] = '最大 ' . $maxSizeMB . ' MB';
            }
        }
        $uploadTipText = !empty($uploadTips) ? implode(' | ', $uploadTips) : '';
        ?>
        var html = `
            <div class="space-y-5">
                <div id="tw-upload-dropzone-${type}" class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:bg-gray-50 transition-colors relative cursor-pointer group">
                    <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-400 group-hover:text-primary transition-colors mb-3"></i>
                    <div class="text-gray-600 mb-1">点击或拖拽文件到此处上传</div>
                    <div class="text-xs text-blue-600 mb-1"><i class="fa-solid fa-check-circle mr-1"></i>${currentAllowedText}</div>
                    <?php if (!empty($uploadTipText)): ?>
                    <div class="text-xs text-blue-600 mb-2"><i class="fa-solid fa-info-circle mr-1"></i><?php echo htmlspecialchars($uploadTipText, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php else: ?>
                    <div class="text-xs text-gray-400 mb-2">支持批量上传</div>
                    <?php endif; ?>
                    <input id="tw-upload-files-${type}" type="file" multiple accept="${accept}" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" onchange="window.previewMediaUploadFiles('${type}')">
                </div>
                <div id="tw-upload-preview-container-${type}" class="hidden">
                    <div class="text-sm font-medium text-gray-700 mb-2 flex justify-between items-center">
                        <span>已选文件</span>
                        <span id="tw-upload-count-${type}" class="bg-blue-50 text-primary px-2 py-0.5 rounded-md text-xs"></span>
                    </div>
                    <div id="tw-upload-preview-list-${type}" class="flex flex-col max-h-48 overflow-y-auto border border-gray-200 rounded-lg divide-y divide-gray-100"></div>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium" onclick="closeMediaModal('${type}')">取消</button>
                    <button type="button" id="tw-upload-submit-btn-${type}" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium" onclick="submitMediaUpload('${type}')">开始上传</button>
                </div>
            </div>
        `;
        openMediaModal(type, '上传素材', html);
        // 保存限制到全局变量
        window.mediaUploadLimits = window.mediaUploadLimits || {};
        window.mediaUploadLimits[type] = {
            maxSizeBytes: <?php echo $maxSizeBytes; ?>,
            maxSizeMB: <?php echo $maxSizeMB; ?>
        };
        
        // 绑定拖拽事件
        setTimeout(function() {
            var dropzone = document.getElementById('tw-upload-dropzone-' + type);
            var fileInput = document.getElementById('tw-upload-files-' + type);
            if (dropzone && fileInput) {
                var activeDrags = 0;
                
                dropzone.addEventListener('dragenter', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    activeDrags++;
                    dropzone.classList.add('border-primary', 'bg-blue-50/50');
                    dropzone.classList.remove('border-gray-300');
                    var icon = dropzone.querySelector('.fa-cloud-arrow-up');
                    if (icon) {
                        icon.classList.add('text-primary');
                        icon.classList.remove('text-gray-400');
                    }
                });
                
                dropzone.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                });
                
                dropzone.addEventListener('dragleave', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    activeDrags--;
                    if (activeDrags === 0) {
                        dropzone.classList.remove('border-primary', 'bg-blue-50/50');
                        dropzone.classList.add('border-gray-300');
                        var icon = dropzone.querySelector('.fa-cloud-arrow-up');
                        if (icon) {
                            icon.classList.remove('text-primary');
                            icon.classList.add('text-gray-400');
                        }
                    }
                });
                
                dropzone.addEventListener('drop', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    activeDrags = 0;
                    dropzone.classList.remove('border-primary', 'bg-blue-50/50');
                    dropzone.classList.add('border-gray-300');
                    var icon = dropzone.querySelector('.fa-cloud-arrow-up');
                    if (icon) {
                        icon.classList.remove('text-primary');
                        icon.classList.add('text-gray-400');
                    }
                    
                    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                        var files = e.dataTransfer.files;
                        var validFiles = [];
                        var prefix = type === 'video' ? 'video/' : (type === 'audio' ? 'audio/' : 'image/');
                        for (var i = 0; i < files.length; i++) {
                            if (files[i].type.startsWith(prefix)) {
                                validFiles.push(files[i]);
                            }
                        }
                        
                        if (validFiles.length === 0) {
                            if (window.showTwModal) {
                                window.showTwModal({ type: 'warning', title: '提示', message: '拖入的文件格式不符合当前分类要求。当前允许：' + window.getMediaAllowedFormatsText(type) });
                            }
                            return;
                        }
                        
                        // 因为系统 input type=file 是隐藏在 dropzone 上的，原生其实也能接管，
                        // 但为了确保动画状态正确和一致性，我们手动赋值
                        var dt = new DataTransfer();
                        for (var i = 0; i < validFiles.length; i++) {
                            dt.items.add(validFiles[i]);
                        }
                        fileInput.files = dt.files;
                        // 手动触发 change 事件
                        var event = new Event('change', { bubbles: true });
                        fileInput.dispatchEvent(event);
                    }
                });
            }
        }, 50);
    };
    
    window.previewMediaUploadFiles = function(type) {
        var input = document.getElementById('tw-upload-files-' + type);
        var container = document.getElementById('tw-upload-preview-container-' + type);
        var list = document.getElementById('tw-upload-preview-list-' + type);
        var countEl = document.getElementById('tw-upload-count-' + type);
        var submitBtn = document.getElementById('tw-upload-submit-btn-' + type);
        if (!input || !container || !list || !countEl) return;
        
        list.innerHTML = '';
        
        if (!input.files || input.files.length === 0) {
            container.classList.add('hidden');
            return;
        }
        
        container.classList.remove('hidden');
        
        var formatSize = function(bytes) {
            if (bytes === 0) return '0 B';
            var k = 1024;
            var sizes = ['B', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        };
        
        // 获取限制
        var limits = window.mediaUploadLimits && window.mediaUploadLimits[type];
        var maxSizeBytes = limits ? limits.maxSizeBytes : 0;
        var maxSizeMB = limits ? limits.maxSizeMB : 0;
        
        var validCount = 0;
        var validTotalBytes = 0;
        var hasOversized = false;
        var hasDuplicate = false;
        
        var seen = {};
        for (var i = 0; i < input.files.length; i++) {
            var file = input.files[i];
            var iconClass = 'fa-file';
            if (file.type.startsWith('image/')) iconClass = 'fa-file-image text-blue-500';
            else if (file.type.startsWith('video/')) iconClass = 'fa-file-video text-purple-500';
            else if (file.type.startsWith('audio/')) iconClass = 'fa-file-audio text-green-500';
            
            var isOversized = maxSizeBytes > 0 && file.size > maxSizeBytes;
            if (isOversized) hasOversized = true;
            
            var fileName = file.name.trim();
            var isDuplicate = seen[fileName] || window.mediaHasFileName(type, fileName, '');
            if (isDuplicate) hasDuplicate = true;
            seen[fileName] = true;
            
            if (!isOversized && !isDuplicate) {
                validCount++;
                validTotalBytes += Math.max(0, Number(file.size) || 0);
            }
            
            var hasError = isOversized || isDuplicate;
            var sizeClass = hasError ? 'text-red-500 font-medium' : 'text-gray-500';
            
            var warnings = [];
            if (isOversized) warnings.push(`超过${maxSizeMB}MB`);
            if (isDuplicate) warnings.push('存在同名文件');
            var sizeWarning = warnings.length > 0 ? `<span class="text-red-500 text-xs ml-1"><i class="fa-solid fa-exclamation-triangle"></i> ${warnings.join(', ')}</span>` : '';
            
            var bgClass = hasError ? 'bg-red-50' : 'bg-gray-50';
            var hoverClass = hasError ? 'hover:bg-red-100' : 'hover:bg-gray-100';
            
            var itemHtml = `
                <div id="tw-upload-item-${type}-${i}" class="relative overflow-hidden flex items-center px-3 py-2 ${bgClass} ${hoverClass} transition-colors group/item" data-valid="${!hasError}">
                    <div id="tw-upload-progress-${type}-${i}" class="absolute inset-0 bg-primary/10 w-0 transition-all duration-200 hidden"></div>
                    <div class="relative z-10 flex items-center w-full">
                        <i class="fa ${iconClass} mr-3 text-lg w-5 text-center"></i>
                        <div class="flex-1 truncate min-w-0 pr-4">
                            <div class="text-sm font-medium text-gray-700 truncate" title="${window.twEscapeHtml(file.name)}">${window.twEscapeHtml(file.name)}</div>
                        </div>
                        <div class="text-xs ${sizeClass} whitespace-nowrap mr-2 flex items-center">
                            <span>${formatSize(file.size)}${sizeWarning}</span>
                            <span id="tw-upload-progress-text-${type}-${i}" class="hidden ml-2 text-primary font-medium">0%</span>
                        </div>
                        <button type="button" class="text-gray-400 hover:text-red-500 transition-colors w-6 h-6 flex items-center justify-center rounded-md hover:bg-red-50 opacity-0 group-hover/item:opacity-100 focus:opacity-100" onclick="window.removeMediaUploadFile('${type}', ${i})" title="移除此文件">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', itemHtml);
        }
        
        // 更新计数
        if (hasOversized || hasDuplicate) {
            countEl.innerHTML = '<span class="text-red-500">' + validCount + '</span> / ' + input.files.length + ' 个文件';
        } else {
            countEl.textContent = '共 ' + input.files.length + ' 个文件';
        }
        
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

        if (quotaBlocked && !(hasOversized || hasDuplicate)) {
            countEl.innerHTML = '共 ' + input.files.length + ' 个文件 <span class="text-red-500">· ' + window.twEscapeHtml(quotaBlockMessage) + '</span>';
        }

        // 如果有异常文件，禁用上传按钮；空间不足保留可点击，由点击时弹阻断提示
        var hasErrorFiles = hasOversized || hasDuplicate;
        if (submitBtn) {
            submitBtn.disabled = hasErrorFiles;
            submitBtn.classList.toggle('opacity-50', hasErrorFiles);
            submitBtn.classList.toggle('cursor-not-allowed', hasErrorFiles);
            if (hasErrorFiles || quotaBlocked) {
                var btnTitle = [];
                if (hasOversized) btnTitle.push('存在超过大小限制的文件');
                if (hasDuplicate) btnTitle.push('存在同名文件');
                if (quotaBlocked) btnTitle.push(quotaBlockMessage);
                submitBtn.title = (hasErrorFiles ? '请先处理以下问题：' : '当前无法上传：') + btnTitle.join('；');
            } else {
                submitBtn.title = '';
            }
        }
    };
    
    // 保存所有的 xhr 请求对象，以便可以随时取消
    window.mediaUploadXhrs = window.mediaUploadXhrs || {};

    window.removeMediaUploadFile = function(type, indexToRemove) {
        var input = document.getElementById('tw-upload-files-' + type);
        if (!input || !input.files) return;
        
        // 查找这个被删除的文件在原 FileList 中的实际 file 对象
        var fileToRemove = input.files[indexToRemove];
        
        // 如果该文件正在上传，则取消上传
        var xhrKey = type + '_' + indexToRemove;
        if (window.mediaUploadXhrs[xhrKey]) {
            window.mediaUploadXhrs[xhrKey].abort();
            delete window.mediaUploadXhrs[xhrKey];
        }
        
        var dt = new DataTransfer();
        for (var i = 0; i < input.files.length; i++) {
            if (i !== indexToRemove) {
                dt.items.add(input.files[i]);
            }
        }
        
        input.files = dt.files;
        
        // 我们还需要更新已经在上传中的队列状态，把被删除的文件从 validFiles 关联逻辑中踢出
        // 界面上也要移除对应的 DOM
        var itemEl = document.getElementById('tw-upload-item-' + type + '-' + indexToRemove);
        if (itemEl) {
            itemEl.remove();
        }
        
        // 如果不在上传中，则走预览更新逻辑
        var submitBtn = document.getElementById('tw-upload-submit-btn-' + type);
        if (submitBtn && !submitBtn.disabled) {
            window.previewMediaUploadFiles(type);
        } else {
            // 如果在上传中，需要更新数量显示
            var countEl = document.getElementById('tw-upload-count-' + type);
            if (countEl) {
                var currentCountText = countEl.textContent || countEl.innerText;
                var currentMatch = currentCountText.match(/(\d+)/);
                if (currentMatch) {
                    var newCount = Math.max(0, parseInt(currentMatch[1]) - 1);
                    countEl.textContent = '共 ' + newCount + ' 个文件';
                }
            }
            
            // 如果是因为异常导致按钮禁用，我们在移除后也要重新校验是否还有异常文件，如果有必要，恢复按钮可用状态
            if (submitBtn && submitBtn.disabled && submitBtn.innerHTML.indexOf('上传中') === -1) {
                window.previewMediaUploadFiles(type);
            }
        }
    };
    window.submitMediaUpload = function(type) {
        var state = window.mediaPageState[type];
        var input = document.getElementById('tw-upload-files-' + type);
        var submitBtn = document.getElementById('tw-upload-submit-btn-' + type);
        if (!input || !input.files || !input.files.length) return;
        if (submitBtn && submitBtn.disabled) return;
        
        // 过滤掉超大文件
        var limits = window.mediaUploadLimits && window.mediaUploadLimits[type];
        var maxSizeBytes = limits ? limits.maxSizeBytes : 0;
        var validFiles = [];
        for (var i = 0; i < input.files.length; i++) {
            var file = input.files[i];
            var item = document.getElementById('tw-upload-item-' + type + '-' + i);
            if (item && item.dataset.valid === 'true') {
                validFiles.push({ file: file, index: i });
            }
        }
        
        if (validFiles.length === 0) {
            window.showTwModal({ type: 'error', title: '错误', message: '没有可上传的文件' });
            return;
        }

        var validTotalBytes = validFiles.reduce(function(total, item) {
            return total + Math.max(0, Number(item.file && item.file.size) || 0);
        }, 0);

        var startUpload = function() {
        
        // 禁用提交按钮
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i>上传中...';
        }
        
        // 显示所有进度条
        validFiles.forEach(function(item) {
            var progressEl = document.getElementById('tw-upload-progress-' + type + '-' + item.index);
            var progressText = document.getElementById('tw-upload-progress-text-' + type + '-' + item.index);
            if (progressEl) progressEl.classList.remove('hidden');
            if (progressText) progressText.classList.remove('hidden');
        });
        
        var totalFiles = validFiles.length;
        var completedFiles = 0;
        var hasError = false;
        
        var checkAllCompleted = function() {
            completedFiles++;
            if (completedFiles >= totalFiles) {
                if (!hasError) {
                    closeMediaModal(type, true);
                    refreshMediaRoot(type, false);
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '开始上传';
                    }
                    refreshMediaRoot(type, false);
                }
            }
        };
        
        validFiles.forEach(function(item) {
            var fd = new FormData();
            fd.append('action', 'upload');
            if (state.folder !== null) fd.append('folder_id', String(state.folder));
            fd.append('media_files[]', item.file);
            var csrfToken = (window.__csrfToken || '').toString();
            if (csrfToken) {
                fd.append('csrf_token', csrfToken);
            }

            var xhr = new XMLHttpRequest();
            var xhrKey = type + '_' + item.index;
            window.mediaUploadXhrs[xhrKey] = xhr;
            
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    var percentComplete = Math.round((e.loaded / e.total) * 100);
                    var progressEl = document.getElementById('tw-upload-progress-' + type + '-' + item.index);
                    var progressText = document.getElementById('tw-upload-progress-text-' + type + '-' + item.index);
                    if (progressEl) progressEl.style.width = percentComplete + '%';
                    if (progressText) {
                        progressText.textContent = percentComplete >= 100 ? '100%（处理中）' : (percentComplete + '%');
                    }
                }
            });
            
            xhr.addEventListener('load', function() {
                delete window.mediaUploadXhrs[xhrKey];
                if (xhr.status === 200) {
                    try {
                        var data = JSON.parse(xhr.responseText);
                        if (!data.success) {
                            hasError = true;
                            var itemEl = document.getElementById('tw-upload-item-' + type + '-' + item.index);
                            if (itemEl) {
                                var progressEl = document.getElementById('tw-upload-progress-' + type + '-' + item.index);
                                if (progressEl) progressEl.classList.replace('bg-primary/10', 'bg-red-500/20');
                                var progressText = document.getElementById('tw-upload-progress-text-' + type + '-' + item.index);
                                if (progressText) {
                                    progressText.classList.replace('text-primary', 'text-red-500');
                                    progressText.textContent = '失败';
                                    progressText.title = data.message || '上传失败';
                                }
                            }
                            if (window.showTwModal) {
                                window.showTwModal({ type: 'error', title: '上传错误', message: item.file.name + ': ' + (data.message || '上传失败') });
                            }
                        } else {
                            var okText = document.getElementById('tw-upload-progress-text-' + type + '-' + item.index);
                            if (okText) {
                                okText.textContent = '完成';
                                okText.title = '';
                            }
                        }
                    } catch (e) {
                        hasError = true;
                        if (window.showTwModal) {
                            window.showTwModal({ type: 'error', title: '上传错误', message: item.file.name + ': 服务器返回异常，无法解析响应' });
                        }
                    }
                } else {
                    hasError = true;
                    if (window.showTwModal) {
                        window.showTwModal({ type: 'error', title: '上传错误', message: item.file.name + ': 服务器响应失败（HTTP ' + xhr.status + '）' });
                    }
                }
                checkAllCompleted();
            });
            
            xhr.addEventListener('error', function() {
                delete window.mediaUploadXhrs[xhrKey];
                hasError = true;
                var itemEl = document.getElementById('tw-upload-item-' + type + '-' + item.index);
                if (itemEl) {
                    var progressEl = document.getElementById('tw-upload-progress-' + type + '-' + item.index);
                    if (progressEl) progressEl.classList.replace('bg-primary/10', 'bg-red-500/20');
                    var progressText = document.getElementById('tw-upload-progress-text-' + type + '-' + item.index);
                    if (progressText) {
                        progressText.classList.replace('text-primary', 'text-red-500');
                        progressText.textContent = '失败';
                    }
                }
                checkAllCompleted();
            });
            
            xhr.addEventListener('abort', function() {
                delete window.mediaUploadXhrs[xhrKey];
                // 被中止的上传不视为错误，它直接被移除出了列表，但我们要调用checkAllCompleted确保流程继续
                checkAllCompleted();
            });
            
            var urlObj = new URL(window.location.href);
            urlObj.searchParams.set('route', 'workbench');
            urlObj.searchParams.set('wb', type);
            var url = urlObj.toString();
            xhr.open('POST', url);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            if (csrfToken) {
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            }
            xhr.send(fd);
        });
        };

        if (window.checkWorkbenchUploadQuota) {
            window.checkWorkbenchUploadQuota(validTotalBytes).then(function(result) {
                if (!result || result.ok !== true) {
                    var message = result && result.message ? result.message : '当前空间不足，无法上传';
                    if (window.showTwModal) {
                        window.showTwModal({ type: 'warning', title: '空间不足', message: message });
                    }
                    return;
                }
                startUpload();
            }).catch(function(error) {
                if (window.showTwModal) {
                    window.showTwModal({ type: 'error', title: '错误', message: error && error.message ? error.message : '空间配额检查失败，请重试' });
                }
            });
            return;
        }

        startUpload();
    };
    window.copyMediaItems = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
        if (!form) return;
        var ids = [];
        var folderIds = [];
        form.querySelectorAll('input[type="checkbox"][name^="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
        form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
        if (!ids.length && !folderIds.length) return;
        var state = window.mediaPageState[type];
        sessionStorage.setItem('tw_clipboard', JSON.stringify({
            action: 'copy',
            module: 'media',
            mediaType: type,
            sourceFolderId: state.folder,
            fileIds: ids,
            folderIds: folderIds
        }));
        window.syncClipboardUI(type);
    };

    window.cutMediaItems = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
        if (!form) return;
        var ids = [];
        var folderIds = [];
        form.querySelectorAll('input[type="checkbox"][name^="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
        form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
        if (!ids.length && !folderIds.length) return;
        var state = window.mediaPageState[type];
        sessionStorage.setItem('tw_clipboard', JSON.stringify({
            action: 'cut',
            module: 'media',
            mediaType: type,
            sourceFolderId: state.folder,
            fileIds: ids,
            folderIds: folderIds
        }));
        window.syncClipboardUI(type);
    };

    window.clearMediaClipboard = function(type) {
        sessionStorage.removeItem('tw_clipboard');
        window.syncClipboardUI(type);
    };

    window.syncClipboardUI = function(type) {
        var clipStr = sessionStorage.getItem('tw_clipboard');
        var clip = clipStr ? JSON.parse(clipStr) : null;
        var pasteBtn = document.getElementById('media-paste-btn-' + type);
        var dot = document.getElementById('media-paste-dot-' + type);
        var clearBtn = document.getElementById('media-clear-clipboard-btn-' + type);
        if (!pasteBtn) return;
        
        if (clip && clip.module === 'media' && clip.mediaType === type) {
            var state = window.mediaPageState[type];
            var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(state.folder));
            var isSelfOrDescendant = false;
            
            // 检查是否尝试将文件夹复制到自身或其子文件夹
            if (clip.folderIds && clip.folderIds.length > 0 && state.folder !== null) {
                for (var i = 0; i < clip.folderIds.length; i++) {
                    var folderId = parseInt(clip.folderIds[i]);
                    // 检查是否是同一文件夹
                    if (folderId === state.folder) {
                        isSelfOrDescendant = true;
                        break;
                    }
                    // 检查目标文件夹是否是源文件夹的子文件夹
                    if (window.mediaIsFolderDescendant(type, state.folder, folderId)) {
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

    function splitMediaConflictDisplayName(name, itemType) {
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

    function buildMediaConflictRenameName(type) {
        var input = document.getElementById('tw-paste-rename-' + type);
        if (!input) return '';
        var value = String(input.value || '').trim();
        var ext = String(input.getAttribute('data-file-ext') || '');
        return value ? (value + ext) : '';
    }

    window.pasteMediaItems = function(type, resolution, newName) {
        var clipStr = sessionStorage.getItem('tw_clipboard');
        if (!clipStr) return;
        var clip = JSON.parse(clipStr);
        if (clip.module !== 'media' || clip.mediaType !== type) return;
        var state = window.mediaPageState[type];
        
        var fd = new FormData();
        fd.append('action', 'paste_items');
        fd.append('clipboard_action', clip.action);
        if (state.folder !== null) fd.append('target_folder_id', state.folder);
        clip.fileIds.forEach(function(id){ fd.append('selected_ids[]', id); });
        clip.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
        fd.append('resolution', resolution || 'none');
        if (newName) fd.append('rename_to', newName);

        mediaAjaxAction(type, fd).then(function(data){
            if (data.need_resolution) {
                window.mediaPendingAction[type] = { kind: 'paste_resolution', clip: clip };
                var html = '<div class="tw-conflict-dialog space-y-4 text-gray-700">';
                if (data.is_single) {
                    var singleType = String(data.single_type || '');
                    var singleNameParts = splitMediaConflictDisplayName(data.single_name, singleType);
                    html += '<div class="text-base font-medium">目标目录存在同名对象：<span class="text-red-500">' + window.twEscapeHtml(data.single_name) + '</span></div>';
                    html += '<div class="text-sm">请选择处理方式：</div>';
                    html += '<input id="tw-paste-rename-' + type + '" type="text" class="w-full px-4 py-2 border border-gray-300 rounded focus:border-primary outline-none" value="' + window.twEscapeHtml(singleNameParts.base) + '" data-file-ext="' + window.twEscapeHtml(singleNameParts.ext) + '" placeholder="输入新名称">';
                    html += '<div class="flex justify-end gap-3 mt-4">';
                    html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearMediaClipboard(\'' + type + '\'); closeMediaModal(\'' + type + '\')">取消操作</button>';
                    html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pasteMediaItems(\'' + type + '\', \'skip\')">跳过</button>';
                    html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pasteMediaItems(\'' + type + '\', \'overwrite\')">合并/覆盖</button>';
                    html += '<button class="px-4 py-2 bg-primary text-white rounded hover:bg-primary/90" onclick="var n=buildMediaConflictRenameName(\'' + type + '\'); window.pasteMediaItems(\'' + type + '\', \'rename\', n)">更改名称</button>';
                    html += '</div>';
                } else {
                    html += '<div class="text-base font-medium">目标目录存在同名文件夹或文件</div>';
                    html += '<div class="text-sm">冲突列表：</div>';
                    html += '<div class="max-h-32 overflow-y-auto text-sm text-gray-600 space-y-1 bg-gray-50 p-2 rounded">';
                    data.conflicts.forEach(function(c){
                        html += '<div>' + window.twEscapeHtml(c.name) + ' (' + (c.type==='file' ? '文件' : '文件夹') + ')</div>';
                    });
                    html += '</div>';
                    html += '<div class="flex justify-end gap-3 mt-4">';
                    html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearMediaClipboard(\'' + type + '\'); closeMediaModal(\'' + type + '\')">取消操作</button>';
                    html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pasteMediaItems(\'' + type + '\', \'skip\')">跳过同名</button>';
                    html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pasteMediaItems(\'' + type + '\', \'overwrite\')">合并/全部覆盖</button>';
                    html += '</div>';
                }
                html += '</div>';
                openMediaModal(type, '冲突处理', html);
            } else if (data.success) {
                if (window.closeMediaModal) closeMediaModal(type);
                window.clearMediaClipboard(type);
                refreshMediaRoot(type, false);
            } else if (window.showTwModal) {
                window.showTwModal({ type: 'error', title: '错误', message: data.message || '操作失败' });
            }
        }).catch(function(err) {
            window.mediaShowHint(type, err.message || '操作失败');
        });
    };

    window.twEscapeHtml = function(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    window.runMediaBatchDelete = function(type) {
        window.deleteMediaItems(type, true);
    };
    window.deleteMediaFolder = function(type, id, folderName) {
        window.deleteMediaItems(type, false, id, 'folder', folderName);
    };
    window.deleteMediaFile = function(type, id, fileName) {
        window.deleteMediaItems(type, false, id, 'file', fileName);
    };

    window.deleteMediaItems = function(type, isBatch, singleId, singleType, singleName) {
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
            var desc = singleType === 'file' ? '确定删除该文件吗？此操作不可恢复。' : '确定删除该文件夹吗？将同时删除其子目录及内部素材。';
            var label = singleType === 'file' ? '文件名' : '文件夹名';
            
            summaryHtml = `
                <div class="text-base">${desc}</div>
                <div class="text-sm text-gray-600">${label}<span class="font-semibold text-gray-900 break-all">${name}</span></div>
            `;
        } else {
            var form = document.getElementById('media-batch-form-' + type);
            if (!form) return;
            form.querySelectorAll('input[name="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
            form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
            if (!ids.length && !folderIds.length) return;

            var a = [];
            if (ids.length) a.push(ids.length + ' 个文件');
            if (folderIds.length) a.push(folderIds.length + ' 个文件夹及其子目录和内部素材');
            var summary = escapeHtml(a.join('，'));

            summaryHtml = `
                <div class="text-base">确定删除选中项吗？此操作不可恢复。</div>
                <div class="text-sm text-gray-600">将删除 <span class="font-semibold text-gray-900">${summary}</span></div>
            `;
        }

        window.mediaPendingAction[type] = { kind: 'batch_delete', ids: ids, folderIds: folderIds };

        var html = `
            <div class="space-y-5">
                <div class="text-gray-700 flex items-start gap-3">
                    <i class="fa-solid fa-exclamation-triangle text-amber-500 text-xl mt-0.5"></i>
                    <div class="space-y-1">
                        ${summaryHtml}
                    </div>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closeMediaModal('${type}')">取消</button>
                    <button type="button" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitMediaDeleteItems('${type}')">确认删除</button>
                </div>
            </div>
        `;
        openMediaModal(type, isBatch ? '批量删除确认' : '删除确认', html, { closeOnBackdrop: true });
    };

    function buildPanoramaProjectEditUrlFromMedia(projectId) {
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

    function buildArticleEditUrlFromMedia(articleId) {
        var id = Number(articleId) || 0;
        if (!id) return '#';
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        url.searchParams.set('wb', 'article');
        url.searchParams.set('article_id', String(id));
        url.searchParams.delete('folder');
        url.searchParams.delete('search');
        url.searchParams.delete('sort');
        url.searchParams.delete('view');
        url.searchParams.delete('_reload');
        return url.toString();
    }

    function escapeMediaUsageHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function resolveMediaUsageAssetUrl(path) {
        var raw = String(path || '').trim();
        if (!raw) return '';
        if (/^https?:\/\//i.test(raw)) return raw;
        return window.location.origin + (raw.charAt(0) === '/' ? raw : ('/' + raw));
    }

    var mediaAssetInUseMaximized = false;
    var mediaAssetInUseMaxStateKey = 'media_asset_in_use_maximized';

    function readMediaAssetInUseMaxState() {
        try {
            return window.localStorage && window.localStorage.getItem(mediaAssetInUseMaxStateKey) === '1';
        } catch (e) {
            return false;
        }
    }

    function persistMediaAssetInUseMaxState(maximized) {
        try {
            if (!window.localStorage) return;
            window.localStorage.setItem(mediaAssetInUseMaxStateKey, maximized ? '1' : '0');
        } catch (e) {}
    }

    function applyMediaAssetInUseMaximized(maximized, persistState) {
        mediaAssetInUseMaximized = !!maximized;
        if (persistState !== false) persistMediaAssetInUseMaxState(mediaAssetInUseMaximized);
        var panel = document.getElementById('media-asset-in-use-panel');
        if (panel) {
            panel.classList.toggle('w-[860px]', !mediaAssetInUseMaximized);
            panel.classList.toggle('h-[560px]', !mediaAssetInUseMaximized);
            panel.classList.toggle('max-w-[95vw]', !mediaAssetInUseMaximized);
            panel.classList.toggle('max-h-[90vh]', !mediaAssetInUseMaximized);
            panel.classList.toggle('mx-4', !mediaAssetInUseMaximized);
            panel.classList.toggle('rounded-xl', !mediaAssetInUseMaximized);
            panel.classList.toggle('w-screen', mediaAssetInUseMaximized);
            panel.classList.toggle('h-screen', mediaAssetInUseMaximized);
            panel.classList.toggle('max-w-none', mediaAssetInUseMaximized);
            panel.classList.toggle('max-h-none', mediaAssetInUseMaximized);
            panel.classList.toggle('mx-0', mediaAssetInUseMaximized);
            panel.classList.toggle('rounded-none', mediaAssetInUseMaximized);
        }
        var icon = document.getElementById('media-asset-in-use-max-icon');
        if (icon) {
            icon.classList.toggle('fa-expand', !mediaAssetInUseMaximized);
            icon.classList.toggle('fa-compress', mediaAssetInUseMaximized);
        }
        var btn = document.getElementById('media-asset-in-use-max-btn');
        if (btn) {
            var label = mediaAssetInUseMaximized ? '还原' : '最大化';
            btn.setAttribute('title', label);
            btn.setAttribute('aria-label', label);
        }
    }

    window.toggleMediaAssetInUseMaximize = function() {
        applyMediaAssetInUseMaximized(!mediaAssetInUseMaximized, true);
    };

    function renderMediaAssetUsageDetail(type, fileId) {
        var state = window.mediaAssetUsageState || { type: type, list: [], selectedFileId: 0 };
        var targetId = Number(fileId) || 0;
        var selected = null;
        state.list.forEach(function(item) {
            if (Number(item && item.file_id || 0) === targetId) selected = item;
        });
        if (!selected && state.list.length) selected = state.list[0];
        if (!selected) return;
        window.mediaAssetUsageState.selectedFileId = Number(selected.file_id || 0);

        var listEl = document.getElementById('media-asset-usage-list');
        if (listEl) {
            listEl.innerHTML = state.list.map(function(item) {
                var fId = Number(item && item.file_id || 0);
                var fName = escapeMediaUsageHtml(String(item && item.file_name || ('素材#' + fId)));
                var isSelected = fId === window.mediaAssetUsageState.selectedFileId;
                return isSelected
                    ? ''
                        + '<button type="button" class="w-full text-left px-4 py-3 text-sm transition-colors bg-[#3b82f6] text-white flex items-center justify-between cursor-pointer">'
                        + '  <span class="truncate font-medium">素材: ' + fName + '</span>'
                        + '  <i class="fa-solid fa-angle-right shrink-0 ml-2"></i>'
                        + '</button>'
                    : ''
                        + '<button type="button" class="w-full text-left px-4 py-3 text-sm transition-colors truncate bg-white text-gray-600 hover:bg-gray-50 border-b border-gray-100 cursor-pointer" onclick="renderMediaAssetUsageDetail(null, ' + fId + ')">'
                        + '  素材: ' + fName
                        + '</button>';
            }).join('');
        }

        var detailEl = document.getElementById('media-asset-usage-detail');
        if (!detailEl) return;
        var projects = Array.isArray(selected.projects) ? selected.projects : [];
        var articles = Array.isArray(selected.articles) ? selected.articles : [];
        var projectCards = projects.map(function(project) {
            var projectName = escapeMediaUsageHtml(String(project && project.project_name || '未命名项目'));
            var editUrl = buildPanoramaProjectEditUrlFromMedia(project && project.project_id);
            var coverUrl = resolveMediaUsageAssetUrl(project && project.project_cover_thumb);
            var coverHtml = coverUrl
                ? ('<img src="' + escapeMediaUsageHtml(coverUrl) + '" alt="' + projectName + '" class="w-full h-full object-cover select-none" draggable="false">')
                : '<div class="w-full h-full bg-gray-100 text-gray-400 text-xs flex items-center justify-center">无封面</div>';
            return ''
                + '<div class="min-w-0 space-y-1.5 select-none">'
                + '  <div class="w-full aspect-square rounded overflow-hidden bg-gray-50">' + coverHtml + '</div>'
                + '  <div class="pt-1 flex items-center justify-between gap-3">'
                + '    <div class="min-w-0 text-sm text-gray-800 leading-5 truncate text-left" title="' + projectName + '">' + projectName + '</div>'
                + '    <a href="' + escapeMediaUsageHtml(editUrl) + '" class="shrink-0 text-[#3b82f6] hover:text-blue-600 hover:underline text-[13px] text-right cursor-pointer" target="_blank" rel="noopener noreferrer">编辑作品</a>'
                + '  </div>'
                + '</div>';
        }).join('');
        var articleCards = articles.map(function(article) {
            var articleTitle = escapeMediaUsageHtml(String(article && article.article_title || ('文章#' + Number(article && article.article_id || 0))));
            var articleEditUrl = buildArticleEditUrlFromMedia(article && article.article_id);
            return ''
                + '<div class="min-w-0 select-none">'
                + '  <div class="w-full aspect-square rounded overflow-hidden bg-amber-50 text-amber-500 flex flex-col items-center justify-center gap-2 px-3 text-center">'
                + '    <i class="fa-regular fa-file-lines text-4xl"></i>'
                + '    <div class="w-full text-sm text-gray-800 leading-5 truncate" title="' + articleTitle + '">' + articleTitle + '</div>'
                + '    <a href="' + escapeMediaUsageHtml(articleEditUrl) + '" class="inline-block text-[#3b82f6] hover:text-blue-600 hover:underline text-[13px] cursor-pointer" target="_blank" rel="noopener noreferrer">编辑文章</a>'
                + '  </div>'
                + '</div>';
        }).join('');

        var projectSection = projects.length
            ? ''
                + '<div class="space-y-4">'
                + '  <div class="flex items-baseline gap-2">'
                + '    <h4 class="text-base font-bold text-gray-900">被如下全景项目占用</h4>'
                + '    <span class="text-[13px] text-gray-500">需要先取消关联后才能删除</span>'
                + '  </div>'
                + '  <div class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-4">' + projectCards + '</div>'
                + '</div>'
            : '';
        var articleSection = articles.length
            ? ''
                + '<div class="space-y-4">'
                + '  <div class="flex items-baseline gap-2">'
                + '    <h4 class="text-base font-bold text-gray-900">被如下文章占用</h4>'
                + '    <span class="text-[13px] text-gray-500">请先移除文章中的引用内容</span>'
                + '  </div>'
                + '  <div class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-4">' + articleCards + '</div>'
                + '</div>'
            : '';

        detailEl.innerHTML = projectSection || articleSection
            ? '<div class="space-y-8">' + projectSection + articleSection + '</div>'
            : '<div class="text-sm text-gray-500">暂无占用信息</div>';
    }

    function openMediaAssetInUseDialog(type, blockedAssets) {
        var list = Array.isArray(blockedAssets) ? blockedAssets : [];
        if (!list.length) {
            window.showTwToast({ type: 'error', title: '错误', message: '素材正在被内容占用，无法删除' });
            return;
        }
        window.mediaAssetUsageState = {
            type: String(type || ''),
            list: list,
            selectedFileId: Number(list[0] && list[0].file_id || 0)
        };

        var overlay = document.getElementById('media-asset-in-use-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'media-asset-in-use-overlay';
            overlay.className = 'hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300 z-[250]';
            overlay.innerHTML = ''
                + '<div id="media-asset-in-use-panel" class="bg-white rounded-xl shadow-2xl w-[860px] max-w-[95vw] mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden flex flex-col h-[560px] max-h-[90vh]">'
                + '  <div class="px-6 py-4 flex items-center justify-between shrink-0">'
                + '    <h3 class="text-base font-bold text-gray-900">素材正在被内容使用中，无法删除</h3>'
                + '    <div class="flex items-center gap-1.5">'
                + '      <button id="media-asset-in-use-max-btn" type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors flex items-center justify-center cursor-pointer" title="最大化" aria-label="最大化" onclick="toggleMediaAssetInUseMaximize()"><i id="media-asset-in-use-max-icon" class="fa-solid fa-expand"></i></button>'
                + '      <button type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors flex items-center justify-center cursor-pointer" onclick="closeMediaAssetInUseDialog()"><i class="fa-solid fa-xmark text-lg"></i></button>'
                + '    </div>'
                + '  </div>'
                + '  <div class="border-t border-gray-100 flex flex-1 min-h-0">'
                + '    <div class="w-[220px] border-r border-gray-100 overflow-y-auto bg-white shrink-0" id="media-asset-usage-list"></div>'
                + '    <div class="flex-1 p-6 overflow-y-auto bg-white" id="media-asset-usage-detail"></div>'
                + '  </div>'
                + '  <div class="p-4 flex justify-end shrink-0 border-t border-gray-100">'
                + '    <button type="button" class="px-5 py-2 bg-white border border-gray-300 text-gray-700 rounded hover:bg-gray-50 transition-colors shadow-sm text-sm cursor-pointer" onclick="closeMediaAssetInUseDialog()">我知道了</button>'
                + '  </div>'
                + '</div>';
            document.body.appendChild(overlay);
        }

        applyMediaAssetInUseMaximized(readMediaAssetInUseMaxState(), false);
        renderMediaAssetUsageDetail(type, window.mediaAssetUsageState.selectedFileId);
        overlay.classList.remove('hidden');
        overlay.style.display = 'flex';
        void overlay.offsetWidth;
        overlay.classList.remove('opacity-0');
        document.getElementById('media-asset-in-use-panel').classList.remove('scale-95', 'opacity-0');
    }

    window.closeMediaAssetInUseDialog = function() {
        var overlay = document.getElementById('media-asset-in-use-overlay');
        if (!overlay) return;
        overlay.classList.add('opacity-0');
        document.getElementById('media-asset-in-use-panel').classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            overlay.style.display = 'none';
            overlay.classList.add('hidden');
        }, 300);
    };

    window.renderMediaAssetUsageDetail = renderMediaAssetUsageDetail;
    window.openMediaAssetInUseDialog = openMediaAssetInUseDialog;

    window.submitMediaDeleteItems = function(type) {
        var pending = window.mediaPendingAction[type] || {};
        if ((!pending.ids || !pending.ids.length) && (!pending.folderIds || !pending.folderIds.length)) return;
        var fd = new FormData();
        fd.append('action', 'batch_delete');
        if (pending.ids) pending.ids.forEach(function(id){ fd.append('selected_ids[]', id); });
        if (pending.folderIds) pending.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
        mediaAjaxAction(type, fd).then(function(data){
            var blockedAssets = [];
            if (Array.isArray(data && data.blocked_assets)) blockedAssets = data.blocked_assets;
            if (!blockedAssets.length && Array.isArray(data && data.data && data.data.blocked_assets)) blockedAssets = data.data.blocked_assets;
            if (data.success) {
                closeMediaModal(type);
                refreshMediaRoot(type, false);
                window.showTwToast({
                    type: 'success',
                    title: '成功',
                    message: data.message || '操作成功'
                });
            } else if (String(data && data.code || '') === 'ASSET_IN_USE' || blockedAssets.length) {
                closeMediaModal(type);
                setTimeout(function() {
                    openMediaAssetInUseDialog(type, blockedAssets);
                }, 120);
            } else if (window.showTwModal) {
                window.showTwToast({ type: 'error', title: '错误', message: data.message || '操作失败' });
            }
        });
    };
    window.renameMediaFolder = function(type, id, oldName) {
        window.mediaPendingAction[type] = { kind: 'rename_folder', id: id, oldName: oldName || '' };
        var html = `
            <div class="space-y-5">
                <input id="tw-rename-folder-name-${type}" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" value="${(oldName || '').replace(/"/g, '&quot;')}" placeholder="请输入新文件夹名称">
                <div class="flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closeMediaModal('${type}')">取消</button>
                    <button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitMediaFolderRename('${type}')">确认重命名</button>
                </div>
            </div>
        `;
        openMediaModal(type, '重命名文件夹', html);
        setTimeout(function() {
            var input = document.getElementById('tw-rename-folder-name-' + type);
            if (input) {
                input.focus();
                input.select();
            }
        }, 30);
    };
    window.submitMediaFolderRename = function(type) {
        var pending = window.mediaPendingAction[type] || {};
        if (!pending.id) return;
        var input = document.getElementById('tw-rename-folder-name-' + type);
        if (!input || !input.value.trim()) return;
        var newName = input.value.trim();
        var oldName = window.mediaNormalizeName(pending.oldName || '');
        if (window.mediaNormalizeName(newName) === oldName) {
            closeMediaModal(type);
            return;
        }
        if (window.mediaHasFolderName(type, newName, oldName)) {
            window.mediaShowHint(type, '同一层级下文件夹名称不可重复');
            return;
        }
        var fd = new FormData();
        fd.append('action', 'rename_folder');
        fd.append('folder_id', String(pending.id));
        fd.append('new_name', newName);
        mediaAjaxAction(type, fd).then(function(data){
            if (data.success) {
                closeMediaModal(type);
                refreshMediaRoot(type, false);
            } else if (window.showTwModal) {
                window.showTwModal({ type: 'error', title: '错误', message: data.message || '操作失败' });
            }
        });
    };
    window.renameMediaFile = function(type, id, oldName) {
        var originalFullName = String(oldName || '');
        var dot = originalFullName.lastIndexOf('.');
        var ext = '';
        var base = originalFullName;
        if (dot > 0 && dot < originalFullName.length - 1) {
            base = originalFullName.slice(0, dot);
            ext = originalFullName.slice(dot + 1);
        }
        window.mediaPendingAction[type] = { kind: 'rename', id: id, oldName: originalFullName, ext: ext };
        var html = `
            <div class="space-y-5">
                <input id="tw-rename-name-${type}" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" value="${(base || '').replace(/"/g, '&quot;')}" placeholder="请输入新文件名（不含后缀名）">
                <div class="flex justify-end gap-3">
                    <button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium cursor-pointer" onclick="closeMediaModal('${type}')">取消</button>
                    <button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium cursor-pointer" onclick="submitMediaRename('${type}')">确认重命名</button>
                </div>
            </div>
        `;
        openMediaModal(type, '重命名', html);
        setTimeout(function() {
            var input = document.getElementById('tw-rename-name-' + type);
            if (input) {
                input.focus();
                input.select();
            }
        }, 30);
    };
    window.submitMediaRename = function(type) {
        var pending = window.mediaPendingAction[type] || {};
        if (!pending.id) return;
        var input = document.getElementById('tw-rename-name-' + type);
        if (!input || !input.value.trim()) return;
        var baseName = input.value.trim();
        if (baseName.indexOf('.') !== -1) {
            window.mediaShowHint(type, '文件名不能包含后缀名');
            return;
        }
        var newName = baseName + (pending.ext ? ('.' + pending.ext) : '');
        var oldName = window.mediaNormalizeName(pending.oldName || '');
        if (window.mediaNormalizeName(newName) === oldName) {
            closeMediaModal(type);
            return;
        }
        if (window.mediaHasFileName(type, newName, oldName)) {
            window.mediaShowHint(type, '同一层级下文件名不可重复');
            return;
        }
        var fd = new FormData();
        fd.append('action', 'rename_file');
        fd.append('file_id', String(pending.id));
        fd.append('new_name', newName);
        mediaAjaxAction(type, fd).then(function(data){
            if (data.success) {
                closeMediaModal(type);
                if (window.clearMediaClipboard) window.clearMediaClipboard(type);
                refreshMediaRoot(type, false);
                window.showTwToast({
                    type: 'success',
                    title: '成功',
                    message: data.message || '操作成功'
                });
            } else if (window.showTwModal) {
                window.showTwToast({ type: 'error', title: '错误', message: data.message || '操作失败' });
            }
        });
    };
    window.replaceMediaFile = function(type, id, originalExt) {
        var input = document.createElement('input');
        input.type = 'file';
        var expectedExt = (originalExt || '').toLowerCase().trim();
        if (expectedExt) {
            input.accept = '.' + expectedExt;
        } else {
            if (window.showTwModal) window.showTwModal({ type: 'error', title: '错误', message: '无法识别原文件格式，不能执行替换' });
            return;
        }
        
        input.onchange = function(){
            if (!input.files || !input.files[0]) return;
            var selectedName = input.files[0].name || '';
            var selectedExt = selectedName.indexOf('.') >= 0 ? selectedName.split('.').pop().toLowerCase() : '';
            if (!selectedExt || selectedExt !== expectedExt) {
                if (window.showTwModal) window.showTwModal({ type: 'error', title: '错误', message: '只能替换 .' + expectedExt + ' 格式文件' });
                input.value = '';
                return;
            }
            setMediaUploadProgress(type, id, 0, true, '上传中... 0%');
            var fd = new FormData();
            fd.append('action', 'replace_file');
            fd.append('file_id', String(id));
            fd.append('replace_file', input.files[0]);
            var csrfToken = (window.__csrfToken || '').toString();
            if (csrfToken) {
                fd.append('csrf_token', csrfToken);
            }
            var url = new URL(window.location.href);
            url.searchParams.set('route', 'workbench');
            url.searchParams.set('wb', type);
            var xhr = new XMLHttpRequest();
            xhr.open('POST', url.toString(), true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            if (csrfToken) {
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            }
            xhr.upload.onprogress = function(e){
                if (e.lengthComputable) {
                    var percent = Math.round((e.loaded / e.total) * 100);
                    setMediaUploadProgress(type, id, percent, true, '上传中... ' + percent + '%');
                }
            };
            xhr.onreadystatechange = function(){
                if (xhr.readyState !== 4) return;
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        var data = JSON.parse(xhr.responseText || '{}');
                        if (data.success) {
                            setMediaUploadProgress(type, id, 100, true, '上传完成');
                            refreshMediaRoot(type, false);
                            window.showTwToast({
                                type: 'success',
                                title: '成功',
                                message: data.message || '上传成功'
                            });
                        } else {
                            setMediaUploadProgress(type, id, 0, false, '');
                            if (window.showTwModal) window.showTwToast({ type: 'error', title: '错误', message: data.message || '操作失败' });
                        }
                    } catch (err) {
                        setMediaUploadProgress(type, id, 0, false, '');
                        if (window.showTwModal) window.showTwToast({ type: 'error', title: '错误', message: '响应解析失败' });
                    }
                } else {
                    setMediaUploadProgress(type, id, 0, false, '');
                    if (window.showTwModal) window.showTwToast({ type: 'error', title: '错误', message: '上传请求失败' });
                }
            };
            xhr.send(fd);
        };
        input.click();
    };
    window.syncMediaAllChecker = function(form) {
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
        if (window.updateMediaSelectAllButton) {
            var formId = form.id || '';
            var type = formId.replace('media-batch-form-', '');
            window.updateMediaSelectAllButton(type, allSelected);
        }
    };
    window.updateMediaSelectAllButton = function(type, allSelected) {
        var text = document.getElementById('media-select-all-text-' + type);
        var icon = document.getElementById('media-select-all-icon-' + type);
        if (text) text.textContent = allSelected ? '取消全选' : '全选';
        if (icon) {
            icon.classList.remove('fa-square-check', 'fa-square-minus');
            icon.classList.add(allSelected ? 'fa-square-minus' : 'fa-square-check');
        }
    };
    window.toggleMediaAll = function(checker, formId) {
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
        if (window.syncMediaAllChecker) window.syncMediaAllChecker(form);
        if (window.syncMediaBatchButtons) {
            var type = formId.replace('media-batch-form-', '');
            window.syncMediaBatchButtons(type);
        }
    };
    window.selectAllMediaList = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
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
        if (window.syncMediaAllChecker) window.syncMediaAllChecker(form);
        if (window.syncMediaBatchButtons) window.syncMediaBatchButtons(type);
    };
    window.clearMediaSelection = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
        if (!form) return;
        form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(el){
            el.checked = false;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
        if (window.syncMediaAllChecker) window.syncMediaAllChecker(form);
        if (window.syncMediaBatchButtons) window.syncMediaBatchButtons(type);
    };
    window.invertMediaList = function(type) {
        var form = document.getElementById('media-batch-form-' + type);
        if (!form) return;
        form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(el){
            el.checked = !el.checked;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
        if (window.syncMediaAllChecker) window.syncMediaAllChecker(form);
        if (window.syncMediaBatchButtons) window.syncMediaBatchButtons(type);
    };
    window.applyMediaSort = function(type, value) {
        window.mediaPageState[type].sort = value || 'updated_desc';
        refreshMediaRoot(type, true);
    };
    window.switchMediaView = function(type, view) {
        var v = view === 'thumb' ? 'thumb' : 'list';
        window.mediaPageState[type].view = v;
        if (typeof window.setWorkbenchViewPref === 'function') window.setWorkbenchViewPref(type, v);
        // Also save to document cookie directly to support iframe mode
        document.cookie = 'wb_view_' + type + '=' + encodeURIComponent(v) + '; path=/; max-age=31536000';
        refreshMediaRoot(type, true);
    };
window.insertMediaAsset = function(src, kind, displayName, thumb, keepPickerOpen, coverSource) {
        var cleanSrc = src.split('?')[0];
        var cleanName = String(displayName || '').trim();
        var cleanThumb = String(thumb || '').trim();
        var cleanCoverSource = String(coverSource || '').trim();
        if (window.parent && window.parent.ArticleEditor) {
            if (kind === 'video') {
                window.parent.ArticleEditor.insertVideo(cleanSrc, cleanName);
            } else if (kind === 'image') {
                window.parent.ArticleEditor.insertImage(cleanSrc, cleanName);
            } else if (kind === 'audio') {
                if (typeof window.parent.ArticleEditor.insertAudio === 'function') {
                    window.parent.ArticleEditor.insertAudio(cleanSrc, cleanName, cleanThumb, cleanCoverSource || cleanSrc);
                }
            }
            if (!keepPickerOpen && typeof window.parent.closeArticleAssetPicker === 'function') {
                window.parent.closeArticleAssetPicker();
            }
        }
    };
window.insertMediaAssetFromElement = function(triggerEl, src, kind, fallbackName, keepPickerOpen) {
        var item = triggerEl ? triggerEl.closest('.group, tr') : null;
        var displayName = String(fallbackName || '').trim();
        var thumb = '';
        var coverSource = '';
        if (item) {
            var nameEl = item.querySelector('.truncate');
            if (nameEl) {
                var pickedName = String(nameEl.textContent || '').trim();
                if (pickedName) displayName = pickedName;
            }
            if (kind === 'audio') {
                var audioCoverEl = item.querySelector('img[data-audio-cover-src]');
                if (audioCoverEl) {
                    coverSource = String(audioCoverEl.getAttribute('data-audio-cover-src') || '').trim();
                }
                if (audioCoverEl && !audioCoverEl.classList.contains('hidden')) {
                    thumb = String(audioCoverEl.getAttribute('src') || audioCoverEl.src || '').trim();
                }
            } else {
                thumb = String(item.getAttribute('data-file-thumb') || '').trim();
            }
        }
        insertMediaAsset(src, kind, displayName, thumb, keepPickerOpen, coverSource);
    };
    var mediaPreviewOverlayEl = document.getElementById('media-preview-overlay-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    var mediaPreviewPanelEl = document.getElementById('media-preview-panel-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    var mediaPreviewBodyEl = document.getElementById('media-preview-body-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    var mediaPreviewTitleEl = document.getElementById('media-preview-title-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    var mediaPreviewMaxBtnEl = document.getElementById('media-preview-max-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    var mediaPreviewCloseBtnEl = document.getElementById('media-preview-close-btn-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    var mediaPreviewCurrentKind = '';
    var mediaPreviewMaximized = false;
    var mediaPreviewMaxStateKey = 'media_preview_maximized:<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>';
    try {
        mediaPreviewMaximized = window.localStorage.getItem(mediaPreviewMaxStateKey) === '1';
    } catch (e) {
        mediaPreviewMaximized = false;
    }
    function setMediaPreviewMaximized(maximized, persistState) {
        mediaPreviewMaximized = !!maximized;
        if (persistState !== false) {
            try {
                window.localStorage.setItem(mediaPreviewMaxStateKey, mediaPreviewMaximized ? '1' : '0');
            } catch (e) {}
        }
        if (!mediaPreviewOverlayEl || !mediaPreviewPanelEl || !mediaPreviewBodyEl) return;
        mediaPreviewOverlayEl.classList.toggle('media-preview-overlay-max', mediaPreviewMaximized);
        mediaPreviewPanelEl.classList.toggle('media-preview-panel-max', mediaPreviewMaximized);
        mediaPreviewBodyEl.classList.toggle('media-preview-body-max', mediaPreviewMaximized);
        if (!mediaPreviewMaxBtnEl) return;
        var icon = mediaPreviewMaxBtnEl.querySelector('i');
        mediaPreviewMaxBtnEl.title = mediaPreviewMaximized ? '还原' : '最大化';
        mediaPreviewMaxBtnEl.setAttribute('aria-label', mediaPreviewMaximized ? '还原预览' : '最大化预览');
        if (icon) {
            icon.classList.toggle('fa-expand', !mediaPreviewMaximized);
            icon.classList.toggle('fa-compress', mediaPreviewMaximized);
        }
    }
    function resetMediaPreviewContent() {
        if (!mediaPreviewBodyEl) return;
        mediaPreviewBodyEl.querySelectorAll('video, audio').forEach(function(el) {
            try {
                el.pause();
                el.currentTime = 0;
                el.removeAttribute('src');
                if (typeof el.load === 'function') el.load();
            } catch (e) {}
        });
        mediaPreviewBodyEl.innerHTML = '';
    }
    function closeMediaPreviewModal() {
        if (!mediaPreviewOverlayEl || !mediaPreviewPanelEl) return;
        mediaPreviewOverlayEl.classList.add('opacity-0');
        mediaPreviewPanelEl.classList.remove('scale-100', 'opacity-100');
        mediaPreviewPanelEl.classList.add('scale-95', 'opacity-0');
        window.setTimeout(function() {
            if (!mediaPreviewOverlayEl) return;
            mediaPreviewOverlayEl.classList.add('hidden');
            mediaPreviewOverlayEl.classList.remove('flex');
            resetMediaPreviewContent();
        }, 180);
    }
    function openMediaPreviewModal(src, kind) {
        if (!mediaPreviewOverlayEl || !mediaPreviewPanelEl || !mediaPreviewBodyEl) {
            window.open(src, '_blank');
            return;
        }
        var cleanKind = kind === 'video' || kind === 'audio' ? kind : 'image';
        mediaPreviewCurrentKind = cleanKind;
        if (mediaPreviewTitleEl) {
            mediaPreviewTitleEl.textContent = cleanKind === 'video' ? '视频预览' : (cleanKind === 'audio' ? '音频预览' : '图片预览');
        }
        if (mediaPreviewMaxBtnEl) {
            var disableMax = cleanKind === 'audio';
            if (disableMax) {
                mediaPreviewMaxBtnEl.style.display = 'none';
            } else {
                mediaPreviewMaxBtnEl.style.display = '';
            }
            mediaPreviewMaxBtnEl.disabled = disableMax;
            if (disableMax) {
                setMediaPreviewMaximized(false, false);
            } else {
                setMediaPreviewMaximized(mediaPreviewMaximized, false);
            }
        }
        resetMediaPreviewContent();
        if (cleanKind === 'video') {
            var v = document.createElement('video');
            v.controls = true;
            v.preload = 'metadata';
            v.src = src;
            v.className = 'max-w-full object-contain block';
            v.style.maxHeight = '85vh';
            mediaPreviewBodyEl.appendChild(v);
            try { v.play().catch(function() {}); } catch (e) {}
        } else if (cleanKind === 'audio') {
            var a = document.createElement('audio');
            a.controls = true;
            a.src = src;
            a.className = 'w-full min-w-[320px] m-8 outline-none';
            mediaPreviewBodyEl.appendChild(a);
            try { a.play().catch(function() {}); } catch (e) {}
        } else {
            var img = document.createElement('img');
            img.src = src;
            img.draggable = false;
            img.className = 'max-w-full object-contain block';
            img.style.maxHeight = '85vh';
            mediaPreviewBodyEl.appendChild(img);
        }
        mediaPreviewOverlayEl.classList.remove('hidden');
        mediaPreviewOverlayEl.classList.add('flex');
        requestAnimationFrame(function() {
            mediaPreviewOverlayEl.classList.remove('opacity-0');
            mediaPreviewPanelEl.classList.remove('scale-95', 'opacity-0');
            mediaPreviewPanelEl.classList.add('scale-100', 'opacity-100');
        });
    }
    if (mediaPreviewCloseBtnEl) {
        mediaPreviewCloseBtnEl.addEventListener('click', closeMediaPreviewModal);
    }
    if (mediaPreviewMaxBtnEl) {
        mediaPreviewMaxBtnEl.addEventListener('click', function() {
            if (mediaPreviewCurrentKind === 'audio') return;
            setMediaPreviewMaximized(!mediaPreviewMaximized);
        });
    }
    if (mediaPreviewOverlayEl) {
        mediaPreviewOverlayEl.addEventListener('click', function(e) {
            if (e.target === mediaPreviewOverlayEl) closeMediaPreviewModal();
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        if (!mediaPreviewOverlayEl || mediaPreviewOverlayEl.classList.contains('hidden')) return;
        closeMediaPreviewModal();
    });
    window.previewMediaAsset = function(src, kind) {
        openMediaPreviewModal(src, kind);
    };
}
window.initMediaPage('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
var mediaSingleSelectMode = <?php echo $pickerSingleImageMode ? 'true' : 'false'; ?>;
var mediaCoverPickerMode = <?php echo $pickerSingleImageMode ? 'true' : 'false'; ?>;
var mediaLogoPickerMode = <?php echo $isLogoPicker ? 'true' : 'false'; ?>;
var mediaArticlePickerMode = <?php echo $isArticleAssetPicker ? 'true' : 'false'; ?>;
var mediaPickerInsertLabel = <?php echo json_encode($pickerConfirmLabel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
var mediaPickerSingleFileMode = <?php echo $pickerSingleSelectMode ? 'true' : 'false'; ?>;
if (!window.mediaSingleSelectModeMap) window.mediaSingleSelectModeMap = {};
window.mediaSingleSelectModeMap['<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>'] = mediaSingleSelectMode || mediaPickerSingleFileMode;
if (mediaSingleSelectMode) {
    var singleSelectForm = document.getElementById('media-batch-form-<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
    if (singleSelectForm) {
        singleSelectForm.addEventListener('change', function(e) {
            var target = e.target;
            if (!target || target.type !== 'checkbox' || !target.checked) return;
            if (target.name !== 'selected_ids[]' && target.name !== 'selected_folder_ids[]') return;
            singleSelectForm.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                if (cb !== target) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }
}
window.setSelectedMediaAsCover = function(type) {
    var form = document.getElementById('media-batch-form-' + type);
    if (!form) return;
    var checkedFiles = Array.prototype.slice.call(form.querySelectorAll('input[type="checkbox"][name="selected_ids[]"]:checked'));
    if (!checkedFiles.length) {
        if (window.showTwModal) {
            var needText = mediaPickerInsertLabel === '选择视频'
                ? '请先选择一个视频'
                : (mediaPickerInsertLabel === '选择图片' ? '请先选择一张图片' : '请先选择一个文件');
            window.showTwModal({ type: 'info', title: '提示', message: needText });
        }
        return;
    }
    if (mediaArticlePickerMode) {
        checkedFiles.forEach(function(checked, index) {
            var item = checked.closest('.group, tr');
            if (!item) return;
            var img = item.querySelector('img[data-original-src], img');
            if (img && type === 'image') {
                var imageSrc = img.getAttribute('data-original-src') || img.getAttribute('src') || '';
                var imageNameEl = item.querySelector('.truncate');
                var imageDisplayName = imageNameEl ? String(imageNameEl.textContent || '').trim() : '';
                if (imageSrc) {
                    var thumb = item.getAttribute('data-file-thumb') || '';
                    insertMediaAsset(imageSrc, 'image', imageDisplayName, thumb, true);
                }
                return;
            }
            var video = item.querySelector('video');
            if (video && type === 'video') {
                var videoSrc = String(video.getAttribute('src') || video.src || '').trim();
                var pickedNameEl = item.querySelector('.truncate');
                var pickedName = pickedNameEl ? String(pickedNameEl.textContent || '').trim() : '';
                if (videoSrc) {
                    var thumb = item.getAttribute('data-file-thumb') || '';
                    insertMediaAsset(videoSrc, 'video', pickedName, thumb, true);
                }
            }
        });
        if (typeof window.parent !== 'undefined' && typeof window.parent.closeArticleAssetPicker === 'function') {
            window.parent.closeArticleAssetPicker();
        }
        return;
    }
    var checked = checkedFiles[0];
    var item = checked.closest('.group, tr');
    if (!item) return;
    var insertBtn = item.querySelector('button[data-action="insert"], button[title="设为封面"], button[title="设为LOGO"], button[title="插入"], button[title="选择视频"]');
    if (insertBtn) {
        insertBtn.click();
        return;
    }
    var img = item.querySelector('img[data-original-src], img');
    if (img) {
        var src = mediaCoverPickerMode
            ? (img.getAttribute('src') || '')
            : (img.getAttribute('data-original-src') || img.getAttribute('src') || '');
        var imageNameEl = item.querySelector('.truncate');
        var imageDisplayName = imageNameEl ? String(imageNameEl.textContent || '').trim() : '';
        if (src) {
            var thumb = item.getAttribute('data-file-thumb') || '';
            insertMediaAsset(src, 'image', imageDisplayName, thumb);
            return;
        }
    }
    var video = item.querySelector('video');
    if (video) {
        var videoSrc = String(video.getAttribute('src') || video.src || '').trim();
        if (videoSrc) {
            var pickedNameEl = item.querySelector('.truncate');
            var pickedName = pickedNameEl ? String(pickedNameEl.textContent || '').trim() : '';
            var thumb = item.getAttribute('data-file-thumb') || '';
            insertMediaAsset(videoSrc, 'video', pickedName, thumb);
        }
    }
};

if (!window.mediaContextMenuInitialized) {
    window.mediaContextMenuInitialized = true;
    window.mediaContextMenuInitMap = window.mediaContextMenuInitMap || {};
    
    function initMediaContextMenu(type) {
        if (window.mediaContextMenuInitMap[type]) return;
        var mediaContextMenu = document.getElementById('media-context-menu-' + type);
        var mediaContextMenuFolder = document.getElementById('media-context-menu-folder-' + type);
        var mediaContextMenuFile = document.getElementById('media-context-menu-file-' + type);
        var mediaContextMenuMultiple = document.getElementById('media-context-menu-multiple-' + type);
        var mediaContextMenuEmpty = document.getElementById('media-context-menu-empty-' + type);
        if (!mediaContextMenu || !mediaContextMenuFolder || !mediaContextMenuFile || !mediaContextMenuMultiple || !mediaContextMenuEmpty) return;
        window.mediaContextMenuInitMap[type] = true;
        
        var mediaCurrentItem = null;
        var mediaCurrentTriggerBtn = null;
        
        function showMediaContextMenu(e, menuType, item) {
            e.preventDefault();
            e.stopPropagation();
            
            // 1. 关闭全局下拉菜单
            document.querySelectorAll('.tw-media-dropdown').forEach(function(el) {
                if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
                    el.classList.add('hidden');
                }
            });
            
            // 隐藏所有菜单
            mediaContextMenuFolder.classList.add('hidden');
            mediaContextMenuFile.classList.add('hidden');
            mediaContextMenuMultiple.classList.add('hidden');
            mediaContextMenuEmpty.classList.add('hidden');
            
            // 显示对应菜单
            if (menuType === 'single') {
                var mediaState = (window.mediaPageState && window.mediaPageState[type]) ? window.mediaPageState[type] : { search: '' };
                var isSearch = mediaState.search !== '';
                // 检查是文件夹还是文件
                var folderCheckbox = item.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                if (folderCheckbox) {
                    // 文件夹
                    mediaContextMenuFolder.classList.remove('hidden');
                    var locBtn = mediaContextMenuFolder.querySelector('button[data-action="open-location"]');
                    if (locBtn) locBtn.style.display = isSearch ? 'block' : 'none';
                } else {
                    // 文件
                    mediaContextMenuFile.classList.remove('hidden');
                    var locBtn = mediaContextMenuFile.querySelector('button[data-action="open-location"]');
                    if (locBtn) locBtn.style.display = isSearch ? 'block' : 'none';
                }
                mediaCurrentItem = item;
            } else if (menuType === 'multiple') {
                mediaContextMenuMultiple.classList.remove('hidden');
                mediaCurrentItem = null;
            } else if (menuType === 'empty') {
                mediaContextMenuEmpty.classList.remove('hidden');
                mediaCurrentItem = null;
            }
            
            // 控制粘贴选项的显示
            var pasteButton = mediaContextMenuEmpty.querySelector('button[data-action="paste"]');
            var pasteDivider = pasteButton ? pasteButton.previousElementSibling : null;
            if (pasteButton && pasteDivider) {
                if (canMediaPaste()) {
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
                // 从按钮触发：优先下方对齐按钮右侧
                x = triggerRect.right - menuWidth;
                y = triggerRect.bottom + 2;
                // 下方空间不足则弹到上方
                if (y + menuHeight > window.innerHeight - margin) {
                    y = triggerRect.top - menuHeight - 2;
                }
            } else {
                // 鼠标右键触发
                if (x + menuWidth > window.innerWidth - margin) {
                    x = window.innerWidth - menuWidth - margin;
                }
                if (y + menuHeight > window.innerHeight - margin) {
                    y = window.innerHeight - menuHeight - margin;
                }
            }

            // 最终边界修正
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
        
        if (!window.openMediaItemContextMenu) window.openMediaItemContextMenu = {};
        window.openMediaItemContextMenu[type] = function(btn) {
            if (!btn) return;
            if (!mediaContextMenu.classList.contains('hidden') && mediaCurrentTriggerBtn === btn) {
                hideMediaContextMenu();
                return;
            }
            var item = btn.closest('.group, tr');
            if (!item) return;
            var form = document.getElementById('media-batch-form-' + type);
            if (!form) return;
            var checkbox = item.querySelector('input[type="checkbox"][name^="selected_"]');
            if (!checkbox) return;
            if (checkbox.disabled) return;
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
        
        // 监听鼠标按下事件以隐藏菜单
        document.addEventListener('mousedown', function(e) {
            // 检查是否点击了右键菜单本身
            if (e.target.closest('#media-context-menu-' + type)) {
                return;
            }
            // 点击项目“更多操作”按钮时不提前关闭，交给按钮点击逻辑处理开启
            if (e.target.closest('button[onclick*="openMediaItemContextMenu"]')) {
                return;
            }
            // 其他任何位置点击都关闭右键菜单
            hideMediaContextMenu();
        }, true); // 使用捕获阶段以确保事件被正确捕获
        
        // 监听滚动和触摸移动，关闭所有弹出菜单
        (function() {
            var hideAll = function() {
                hideMediaContextMenu();
                document.querySelectorAll('.tw-media-dropdown').forEach(function(el) {
                    if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
                        el.classList.add('hidden');
                    }
                });
                // 关闭右上角主菜单 (data-dropdown-root)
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
        
        // 额外添加一个针对表格行和分组的鼠标按下事件监听
        document.addEventListener('mousedown', function(e) {
            if (e.target.closest('button[onclick*="openMediaItemContextMenu"]')) {
                return;
            }
            if (e.target.closest('tr') || e.target.closest('.group')) {
                hideMediaContextMenu();
            }
        }, true);
        document.addEventListener('contextmenu', function(e) {
            // 阻止默认右键菜单
            if (e.target.closest('#media-root-' + type)) {
                e.preventDefault();
            }
        });
        
        // 监听媒体页面的右键点击
        document.addEventListener('contextmenu', function(e) {
            var mediaRoot = e.target.closest('#media-root-' + type);
            if (!mediaRoot) return;
            
            // 检查是否点击了交互式元素
            var interactiveSelectors = ['input', 'select', 'textarea', 'label'];
            for (var i = 0; i < interactiveSelectors.length; i++) {
                if (e.target.closest(interactiveSelectors[i])) {
                    return;
                }
            }
            
            var form = document.getElementById('media-batch-form-' + type);
            if (!form) return;
            var checkedItems = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
            
            // 检查是否点击了单个项目（包括文件夹和文件）
            var item = e.target.closest('.group, tr');
            if (item) {
                // 确保项目包含复选框
                var checkbox = item.querySelector('input[type="checkbox"][name^="selected_"]');
                if (checkbox) {
                    if (checkbox.disabled) {
                        showMediaContextMenu(e, 'single', item);
                        return;
                    }
                    // 如果当前对象未被选中，清除其他选中项并只选中当前对象
                    if (!checkbox.checked) {
                        // 清除所有选中
                        form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                            cb.checked = false;
                            cb.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        // 选中当前对象
                        checkbox.checked = true;
                        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                        showMediaContextMenu(e, 'single', item);
                    } else {
                        // 如果当前对象已被选中，检查是否有其他选中项
                        if (checkedItems.length === 1) {
                            showMediaContextMenu(e, 'single', item);
                        } else {
                            showMediaContextMenu(e, 'multiple');
                        }
                    }
                } else {
                    // 空白处右键
                    hideMediaContextMenu();
                    showMediaContextMenu(e, 'empty');
                }
            } else {
                // 空白处右键，清除所有选中
                form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change', { bubbles: true }));
                });
                hideMediaContextMenu();
                showMediaContextMenu(e, 'empty');
            }
        });
        
        // 检查是否可以粘贴
        function canMediaPaste() {
            var clipStr = sessionStorage.getItem('tw_clipboard');
            var clip = clipStr ? JSON.parse(clipStr) : null;
            if (!clip || clip.module !== 'media' || clip.mediaType !== type) return false;
            var state = window.mediaPageState[type];
            var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(state.folder));
            
            // 检查是否尝试将文件夹复制到自身或其子文件夹
            var isSelfOrDescendant = false;
            if (clip.folderIds && clip.folderIds.length > 0 && state.folder !== null) {
                for (var i = 0; i < clip.folderIds.length; i++) {
                    var folderId = parseInt(clip.folderIds[i]);
                    // 检查是否是同一文件夹
                    if (folderId === state.folder) {
                        isSelfOrDescendant = true;
                        break;
                    }
                    // 检查目标文件夹是否是源文件夹的子文件夹
                    if (window.mediaIsFolderDescendant(type, state.folder, folderId)) {
                        isSelfOrDescendant = true;
                        break;
                    }
                }
            }
            
            return !isCutSameDir && !isSelfOrDescendant;
        }
        
        // 处理菜单操作
        mediaContextMenu.addEventListener('click', function(e) {
            var actionBtn = e.target.closest('button');
            if (!actionBtn) return;
            var action = actionBtn.dataset.action;
            
            if (action === 'insert') {
                var previewBtn = mediaCurrentItem.querySelector('button[title="插入"], button[title="设为封面"], button[title="选择视频"], button[data-action="insert"]');
                if (previewBtn) {
                    previewBtn.click();
                } else {
                    // 如果找不到按钮，尝试从 DOM 中获取路径
                    var img = mediaCurrentItem.querySelector('img');
                    if (img && img.src) {
                        var originalSrc = mediaCoverPickerMode
                            ? (img.getAttribute('src') || img.src || '')
                            : (img.getAttribute('data-original-src') || img.src);
                        var imageFileNameEl = mediaCurrentItem.querySelector('.truncate');
                        var imageFileName = imageFileNameEl ? String(imageFileNameEl.textContent || '').trim() : '';
                        var thumb = item.getAttribute('data-file-thumb') || '';
                        insertMediaAsset(originalSrc, 'image', imageFileName, thumb);
                    } else {
                        var video = mediaCurrentItem.querySelector('video');
                        if (video && video.src) {
                            var fileNameEl = mediaCurrentItem.querySelector('.truncate');
                            var mediaDisplayName = fileNameEl ? String(fileNameEl.textContent || '').trim() : '';
                            var thumb = item.getAttribute('data-file-thumb') || '';
                            insertMediaAsset(video.src, 'video', mediaDisplayName, thumb);
                        } else {
                            var audio = mediaCurrentItem.querySelector('audio');
                            if (audio && audio.src) {
                                var audioCoverEl = mediaCurrentItem.querySelector('img[data-audio-cover-src]');
                                var thumb = (audioCoverEl && !audioCoverEl.classList.contains('hidden'))
                                    ? String(audioCoverEl.getAttribute('src') || audioCoverEl.src || '').trim()
                                    : '';
                                var fileNameEl = mediaCurrentItem.querySelector('.truncate');
                                var mediaDisplayName = fileNameEl ? String(fileNameEl.textContent || '').trim() : '';
                                var coverSource = audioCoverEl ? String(audioCoverEl.getAttribute('data-audio-cover-src') || '').trim() : '';
                                insertMediaAsset(audio.src, 'audio', mediaDisplayName, thumb, false, coverSource);
                            }
                        }
                    }
                }
            } else if (action === 'open') {
                // 打开文件夹或预览媒体
                var link = mediaCurrentItem.querySelector('a');
                if (link) {
                    link.click();
                } else {
                    // 预览媒体
                    var previewBtn = mediaCurrentItem.querySelector('button[title="预览"], button[title="播放"]');
                    if (previewBtn) {
                        previewBtn.click();
                    } else {
                        // 尝试从图片元素获取路径
                        var img = mediaCurrentItem.querySelector('img');
                        if (img && img.src) {
                            var originalSrc = img.getAttribute('data-original-src') || img.src;
                            previewMediaAsset(originalSrc, 'image');
                        } else {
                            // 尝试从视频元素获取路径
                            var video = mediaCurrentItem.querySelector('video');
                            if (video && video.src) {
                                previewMediaAsset(video.src, 'video');
                            } else {
                                // 尝试从音频元素获取路径
                                var audio = mediaCurrentItem.querySelector('audio');
                                if (audio && audio.src) {
                                    previewMediaAsset(audio.src, 'audio');
                                }
                            }
                        }
                    }
                }
            } else if (action === 'open-location') {
                var checkbox = mediaCurrentItem.querySelector('input[type="checkbox"][name^="selected_"]');
                if (checkbox && checkbox.dataset.parentId !== undefined) {
                    var pid = checkbox.dataset.parentId;
                    var url = new URL(window.location.href);
                    url.searchParams.set('folder', pid);
                    url.searchParams.delete('search');
                    window.location.href = url.toString();
                }
            } else if (action === 'rename') {
                // 重命名
                var checkbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                if (checkbox) {
                    // 文件夹
                    var folderName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                    renameMediaFolder(type, parseInt(checkbox.value), folderName);
                } else {
                    // 文件
                    var fileCheckbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                    if (fileCheckbox) {
                        var fileName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                        renameMediaFile(type, parseInt(fileCheckbox.value), fileName);
                    }
                }
            } else if (action === 'replace') {
                // 替换文件
                var fileCheckbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                if (fileCheckbox) {
                    var fileName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                    if (!fileName) {
                        // try to find it from list view column if truncate is not directly available
                        var nameEl = mediaCurrentItem.querySelector('.text-sm.font-medium.text-gray-900');
                        if (nameEl) fileName = nameEl.textContent.trim();
                    }
                    var ext = fileName ? fileName.split('.').pop().toLowerCase() : '';
                    replaceMediaFile(type, parseInt(fileCheckbox.value), ext);
                }
            } else if (action === 'copy') {
                // 复制
                copyMediaItems(type);
            } else if (action === 'cut') {
                // 剪切
                cutMediaItems(type);
            } else if (action === 'delete') {
                // 删除
                if (mediaCurrentItem) {
                    var checkbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                    if (checkbox) {
                        // 文件夹
                        var folderName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                        deleteMediaFolder(type, parseInt(checkbox.value), folderName);
                    } else {
                        // 文件
                        var fileCheckbox = mediaCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                        if (fileCheckbox) {
                            var fileName = mediaCurrentItem.querySelector('.truncate').textContent.trim();
                            deleteMediaFile(type, parseInt(fileCheckbox.value), fileName);
                        }
                    }
                } else {
                    // 批量删除
                    runMediaBatchDelete(type);
                }
            } else if (action === 'new-folder') {
                // 新建文件夹
                openMediaFolderModal(type);
            } else if (action === 'upload') {
                // 上传素材
                openMediaUploadModal(type);
            } else if (action === 'paste') {
                // 粘贴
                pasteMediaItems(type);
                // 粘贴后更新粘贴按钮状态
                setTimeout(updateMediaPasteButton, 100);
            }
            
            hideMediaContextMenu();
        });
        
        // 监听剪贴板变化，更新粘贴按钮和分割线显示
        function updateMediaPasteButton() {
            var pasteButton = mediaContextMenuEmpty.querySelector('button[data-action="paste"]');
            var divider = mediaContextMenuEmpty.querySelector('.h-px');
            if (pasteButton && divider) {
                if (canMediaPaste()) {
                    pasteButton.classList.remove('hidden');
                    divider.classList.remove('hidden');
                } else {
                    pasteButton.classList.add('hidden');
                    divider.classList.add('hidden');
                }
            }
        }
        
        // 初始化时更新粘贴按钮状态
        updateMediaPasteButton();
        
        // 监听剪贴板变化
        window.addEventListener('storage', updateMediaPasteButton);
    }
    
    // 初始化所有媒体类型的右键菜单，避免仅首个类型可用
    document.querySelectorAll('[id^="media-context-menu-"]:not([id^="media-context-menu-folder-"]):not([id^="media-context-menu-file-"]):not([id^="media-context-menu-multiple-"]):not([id^="media-context-menu-empty-"])').forEach(function(el) {
        var type = el.id.replace('media-context-menu-', '');
        if (type) initMediaContextMenu(type);
    });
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
        var startForm = target.closest('form[id^="media-batch-form-"], #article-batch-form');
        if (!startForm) return null;
        var container = startForm.closest('#media-root-image, #media-root-video, #media-root-audio, #article-root');
        if (!container) return null;
        var scrollContainer = target.closest('.overflow-y-auto, .overflow-x-auto');
        if (!scrollContainer) scrollContainer = container.querySelector('.overflow-y-auto, .overflow-x-auto') || container;
        return { form: startForm, container: container, scrollContainer: scrollContainer };
    };

    var twCollectSelectableItems = function(form) {
        var items = [];
        if (!form) return items;
        form.querySelectorAll('input[type="checkbox"][name^="selected_"]:not(:disabled)').forEach(function(cb){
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
                    if (cb && !cb.disabled) {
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
            var form = e.target.closest('form[id^="media-batch-form-"]');
            var type = form ? form.id.replace('media-batch-form-', '') : '';
            var singleSelectEnabled = !!(type && window.mediaSingleSelectModeMap && window.mediaSingleSelectModeMap[type]);
            if (singleSelectEnabled && e.target.checked && form) {
                form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                    if (cb !== e.target) {
                        cb.checked = false;
                        cb.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            }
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
            if (form && window.syncMediaAllChecker) {
                window.syncMediaAllChecker(form);
            }
            if (form && window.syncMediaBatchButtons) {
                window.syncMediaBatchButtons(type);
            }
        }
        if (window.syncClipboardUI) {
            window.syncClipboardUI('<?php echo htmlspecialchars($mediaType, ENT_QUOTES, 'UTF-8'); ?>');
        }
    });
}

</script>
