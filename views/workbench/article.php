<?php
$folderId = isset($_GET['folder']) && $_GET['folder'] !== '' ? (int) $_GET['folder'] : null;
$search = trim((string) ($_GET['search'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'updated_desc'));
$folders = [];
$articles = [];
if (isset($contentService) && $contentService instanceof \App\WorkbenchContentService && isset($currentUser['id'])) {
    $folders = $contentService->listFolders((int) $currentUser['id'], 'article');
    $articles = $contentService->listArticles((int) $currentUser['id'], $folderId, $search, $sort);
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

$wbBase = $workbenchUrl('article');
$directChildrenFolderNames = [];
foreach ($folders as $f) {
    $pid = $f['parent_id'] !== null ? (int) $f['parent_id'] : null;
    if ($pid === $folderId) {
        $directChildrenFolderNames[] = trim((string) ($f['folder_name'] ?? ''));
    }
}
$view = trim((string) ($_GET['view'] ?? ''));
$pickerMode = trim((string) ($_GET['picker_mode'] ?? ''));
$isHotspotArticlePicker = ($isPicker ?? false) && $pickerMode === 'hotspot-article';
if ($view !== '') {
    $wbBase .= '&view=' . rawurlencode($view);
}
if (($isPicker ?? false)) {
    $wbBase .= '&picker=1';
    if ($pickerMode !== '') {
        $wbBase .= '&picker_mode=' . rawurlencode($pickerMode);
    }
}
?>
<style>
#article-root button,
#article-root a,
#article-root select,
#article-root input[type="checkbox"] {
    cursor: pointer;
}
#tw-article-overlay button,
#tw-article-overlay a,
#tw-article-action-overlay button,
#tw-article-action-overlay a,
#tw-article-action-overlay [onclick],
#tw-article-action-overlay [role="button"],
#tw-article-picker-overlay button,
#tw-article-picker-overlay a,
#tw-article-picker-overlay [onclick],
#tw-article-picker-overlay [role="button"],
#article-context-menu button,
#article-context-menu a,
#article-context-menu [onclick],
#article-context-menu [role="button"] {
    cursor: pointer;
}
#tw-article-action-body .tw-conflict-dialog button,
#tw-article-action-body .tw-conflict-dialog [onclick] {
    cursor: pointer;
}
#article-root table tbody tr .action-buttons {
    opacity: 0;
    transition: opacity 0.2s ease;
}
#article-root table tbody tr:hover .action-buttons {
    opacity: 1;
}
@media (min-width: 1455px) {
    #article-root .tw-wide-inline-flex {
        display: inline-flex !important;
    }
    #article-root .tw-wide-hidden {
        display: none !important;
    }
    #article-root .tw-wide-mobile-only {
        display: none !important;
    }
    #article-root .tw-wide-dropdown {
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
<div id="article-root" data-picker-mode="<?php echo htmlspecialchars($pickerMode, ENT_QUOTES, 'UTF-8'); ?>" data-hotspot-article-picker="<?php echo $isHotspotArticlePicker ? '1' : '0'; ?>" data-folder-tree="<?php echo htmlspecialchars((string) json_encode(array_map(static function ($f) {
    return [
        'id' => (int) ($f['id'] ?? 0),
        'parent_id' => isset($f['parent_id']) && $f['parent_id'] !== null ? (int) $f['parent_id'] : null,
        'folder_name' => (string) ($f['folder_name'] ?? ''),
    ];
}, $folders), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>" data-level-name="<?php echo htmlspecialchars((string) json_encode(['folders' => $directChildrenFolderNames], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>" class="h-full flex flex-col min-h-0 select-none">
    <div class="flex items-center gap-1 sm:gap-2 justify-between mb-5 flex-shrink-0">
        <form id="article-search-form" class="flex items-center gap-1 sm:gap-2 flex-1 min-w-0">
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                </div>
                <input type="text" id="article-search-input" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" class="pl-8 sm:pl-9 pr-2 sm:pr-4 h-9 sm:h-10 border border-gray-300 rounded-lg text-base sm:text-sm w-full focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="搜索文章标题">
            </div>
            <button type="submit" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap">搜索</button>
        </form>
        <div class="flex items-center gap-1 sm:gap-2 flex-shrink-0 min-w-fit">
            <div class="hidden tw-wide-inline-flex items-center gap-2">
                <label for="article-sort-select" class="text-sm text-gray-600 hidden sm:inline-block">排序:</label>
                <select id="article-sort-select" class="px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm cursor-pointer focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyArticleSort(this.value)">
                    <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                    <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                    <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                    <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                </select>
            </div>
            <?php if ($isHotspotArticlePicker): ?>
            <button id="article-picker-confirm-btn" type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-primary text-white rounded-lg text-sm hover:bg-primary/90 hover:shadow-md active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:shadow-none" onclick="insertSelectedHotspotArticle()" disabled><i class="fa-solid fa-check mr-0.5 sm:mr-1"></i>选择文章</button>
            <?php else: ?>
            <div class="relative">
                <button type="button" class="tw-wide-hidden tw-article-dropdown-trigger px-2.5 sm:px-3.5 h-9 sm:h-10 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap" onclick="toggleArticleDropdown(this)">
                    <i class="fa-solid fa-ellipsis-vertical mr-0.5 sm:mr-1"></i>更多操作
                </button>
                <div class="tw-article-dropdown tw-wide-dropdown hidden absolute right-0 top-full mt-1 w-fit bg-white rounded-lg shadow-xl border border-gray-100 py-1 z-50 flex flex-col" onclick="if(window.innerWidth < 1455){var t=event&&event.target;if(t&&t.closest&&t.closest('.tw-dropdown-keep-open')){return;}var menu=this;setTimeout(function(){menu.classList.add('hidden');},0)}">
                    <div class="tw-wide-mobile-only px-3 py-2 border-b border-gray-100 space-y-2">
                        <div class="text-xs text-gray-500">排序</div>
                        <select class="tw-dropdown-keep-open w-full px-3 py-2 border border-gray-300 bg-white rounded-lg text-sm cursor-pointer focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" onchange="applyArticleSort(this.value)">
                            <option value="updated_desc" <?php echo $sort === 'updated_desc' ? 'selected' : ''; ?>>最新修改</option>
                            <option value="updated_asc" <?php echo $sort === 'updated_asc' ? 'selected' : ''; ?>>最早修改</option>
                            <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>最新创建</option>
                            <option value="created_asc" <?php echo $sort === 'created_asc' ? 'selected' : ''; ?>>最早创建</option>
                            <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>名称正序</option>
                            <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>名称倒序</option>
                        </select>
                    </div>
                    <button id="article-select-all-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="selectAllArticleList()"><i id="article-select-all-icon" class="fa-regular fa-square-check mr-1 text-gray-400"></i><span id="article-select-all-text">全选</span></button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="invertArticleList()"><i class="fa-solid fa-arrow-right-arrow-left mr-1 text-gray-400"></i>反选</button>
                    <button id="article-copy-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="copyArticleItems()" disabled><i class="fa-solid fa-copy mr-1 text-gray-400"></i>复制</button>
                    <button id="article-cut-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="cutArticleItems()" disabled><i class="fa-solid fa-scissors mr-1 text-gray-400"></i>剪切</button>
                    <button id="article-paste-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-3.5 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed" onclick="pasteArticleItems()" disabled><i class="fa-solid fa-paste mr-1 text-gray-400"></i><span class="relative inline-block pr-2">粘贴<span id="article-paste-dot" class="absolute -top-1 right-0 w-2.5 h-2.5 bg-red-500 rounded-full hidden"></span></span></button>
                    <button id="article-clear-clipboard-btn" type="button" class="hidden w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="clearArticleClipboard()"><i class="fa-solid fa-eraser mr-1 text-gray-400"></i>清空剪贴板</button>
                    <button id="article-batch-delete-btn" type="button" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:border-red-200 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed min-[1455px]:disabled:hover:bg-white min-[1455px]:disabled:active:scale-100" onclick="runArticleBatchDelete()" disabled><i class="fa-solid fa-trash mr-1"></i>批量删除</button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="openArticleFolderModal()"><i class="fa-solid fa-folder-plus mr-1 text-gray-400"></i>新建文件夹</button>
                    <button type="button" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 min-[1455px]:w-auto min-[1455px]:text-center min-[1455px]:px-4 min-[1455px]:py-2 min-[1455px]:bg-white min-[1455px]:border min-[1455px]:border-gray-300 min-[1455px]:rounded-lg min-[1455px]:shadow-sm min-[1455px]:hover:bg-gray-50 min-[1455px]:active:scale-95 transition-all cursor-pointer whitespace-nowrap" onclick="importMarkdownArticle()"><i class="fa-solid fa-file-lines mr-1 text-gray-400"></i>导入Markdown</button>
                    <input type="file" id="article-markdown-import" class="hidden" accept=".md" onchange="handleMarkdownImport(event)">
                </div>
            </div>
            <?php endif; ?>
            <?php if (!$isHotspotArticlePicker): ?>
            <button type="button" class="px-2.5 sm:px-4 h-9 sm:h-10 bg-primary text-white rounded-lg text-sm hover:bg-primary/90 hover:shadow-md active:scale-95 transition-all shadow-sm cursor-pointer whitespace-nowrap" onclick="openArticleEditorModal()"><i class="fa-solid fa-plus mr-0.5 sm:mr-1"></i>新建文章</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="mb-4 text-sm text-gray-600 flex items-center gap-2 bg-gray-50/50 px-4 py-2.5 rounded-lg border border-gray-100 flex-shrink-0">
        <i class="fa-solid fa-home text-gray-400"></i>
        <a href="<?php echo htmlspecialchars($wbBase, ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $folderId === null ? 'text-primary font-medium' : 'text-gray-500 hover:text-primary transition-colors'; ?>">根目录</a>
        <?php if ($folderBreadcrumbs): ?>
            <?php foreach ($folderBreadcrumbs as $index => $crumb): ?>
                <span class="text-gray-400">/</span>
                <?php if ($index === count($folderBreadcrumbs) - 1): ?>
                    <span class="text-primary font-medium"><?php echo htmlspecialchars((string) $crumb['folder_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($wbBase . '&folder=' . rawurlencode((string) $crumb['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort), ENT_QUOTES, 'UTF-8'); ?>" class="text-gray-500 hover:text-primary transition-colors"><?php echo htmlspecialchars((string) $crumb['folder_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <form id="article-batch-form" class="flex-1 min-h-0 flex flex-col overflow-hidden">
        <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm bg-white flex-1 flex flex-col min-h-0">
            <div class="overflow-x-auto overflow-y-auto flex-1 bg-white">
                <table class="w-full text-sm text-left table-fixed">
                    <thead class="bg-gray-50 text-gray-500 font-medium border-b border-gray-200 sticky top-0 z-10" onclick="window.clearArticleSelection();">
                    <tr>
                        <?php if ($isHotspotArticlePicker): ?>
                        <th class="px-4 py-2.5 w-12 text-center"></th>
                        <?php else: ?>
                        <th class="px-4 py-2.5 w-12 text-center" onclick="event.stopPropagation();"><input type="checkbox" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer" onclick="toggleArticleAll(this)"></th>
                        <?php endif; ?>
                        <th class="px-4 py-2.5 w-full">名称</th>
                        <th class="px-4 py-2.5 w-24 whitespace-nowrap hidden min-[1100px]:table-cell">类型</th>
                        <th class="px-4 py-2.5 w-44 whitespace-nowrap hidden min-[1100px]:table-cell">更新时间</th>
                        <th class="px-4 py-2.5 w-20 min-[1100px]:w-[280px] text-right whitespace-nowrap">操作</th>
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
                                        <a href="<?php echo htmlspecialchars($wbBase . ($folderId !== null ? '&folder=' . rawurlencode((string)$folderId) : '') . '&sort=' . rawurlencode($sort), ENT_QUOTES, 'UTF-8'); ?>" class="truncate font-medium text-gray-700 hover:text-primary transition-colors cursor-pointer whitespace-nowrap" title="退出搜索">退出搜索</a>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-gray-400 whitespace-nowrap hidden min-[1100px]:table-cell">-</td>
                            <td class="px-4 py-2.5 text-gray-400 whitespace-nowrap hidden min-[1100px]:table-cell">-</td>
                            <td class="px-4 py-2.5 w-20 text-gray-400 text-right whitespace-nowrap">-</td>
                        </tr>
                    <?php elseif ($folderId !== null): ?>
                        <?php
                            $upUrl = $wbBase . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort);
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
                        <tr class="hover:bg-blue-50/30 transition-colors group">
                            <?php if ($isHotspotArticlePicker): ?>
                            <td class="px-4 py-2.5 text-center"></td>
                            <?php else: ?>
                            <td class="px-4 py-2.5 text-center"><input type="checkbox" name="selected_folder_ids[]" value="<?php echo (int) $folder['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($folder['parent_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer"></td>
                            <?php endif; ?>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-3 w-full">
                                    <a href="<?php echo htmlspecialchars($wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="w-10 h-10 rounded-md bg-amber-50 border border-amber-100 flex items-center justify-center flex-shrink-0">
                                        <i class="fa-solid fa-folder text-amber-400 text-xl"></i>
                                    </a>
                                    <div class="flex flex-col min-w-0 flex-1">
                                        <a href="<?php echo htmlspecialchars($wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort), ENT_QUOTES, 'UTF-8'); ?>" data-no-marquee class="truncate font-medium text-gray-800 hover:text-primary transition-colors cursor-pointer" title="<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                        <?php if ($search !== ''): ?>
                                        <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($folder['parent_id']), ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                        <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5">
                                            <div>类型: 文件夹</div>
                                            <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $folder['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell">文件夹</td>
                            <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $folder['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <?php if ($isHotspotArticlePicker): ?>
                                <div class="hidden min-[1100px]:flex items-center gap-2 flex-nowrap whitespace-nowrap justify-end">
                                    <a href="<?php echo htmlspecialchars($wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort), ENT_QUOTES, 'UTF-8'); ?>" class="text-xs px-3 py-1.5 rounded-md bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap inline-flex items-center"><i class="fa-solid fa-folder-open mr-1"></i>打开</a>
                                </div>
                                <div class="min-[1100px]:hidden">
                                    <a href="<?php echo htmlspecialchars($wbBase . '&folder=' . rawurlencode((string) $folder['id']) . '&search=' . rawurlencode($search) . '&sort=' . rawurlencode($sort), ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 cursor-pointer shadow-sm"><i class="fa-solid fa-folder-open"></i></a>
                                </div>
                                <?php else: ?>
                                <div class="action-buttons hidden min-[1100px]:flex items-center gap-2 flex-nowrap whitespace-nowrap justify-end">
                                    <button type="button" class="text-xs px-3 py-1.5 rounded-md bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick="renameArticleFolder(<?php echo (int) $folder['id']; ?>,'<?php echo htmlspecialchars((string) $folder['folder_name'], ENT_QUOTES, 'UTF-8'); ?>')"><i class="fa-solid fa-pencil mr-1"></i>改名</button>
                                    <button type="button" class="text-xs px-3 py-1.5 rounded-md bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deleteArticleFolder(<?php echo (int) $folder["id"]; ?>,<?php echo json_encode((string) ($folder["folder_name"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                </div>
                                <div class="min-[1100px]:hidden relative inline-block text-left">
                                    <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openArticleItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($articles as $article): ?>
                        <tr class="hover:bg-blue-50/30 transition-colors group">
                            <td class="px-4 py-2.5 text-center"><input type="checkbox" name="selected_ids[]" value="<?php echo (int) $article['id']; ?>" data-parent-id="<?php echo htmlspecialchars((string)($article['folder_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="rounded border-gray-300 text-primary focus:ring-primary/20 cursor-pointer"></td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-3 w-full">
                                    <div class="w-10 h-10 rounded-md bg-blue-50 border border-blue-100 flex items-center justify-center flex-shrink-0">
                                        <i class="fa-solid fa-file-lines text-blue-400 text-xl"></i>
                                    </div>
                                    <div class="flex flex-col min-w-0 flex-1">
                                        <span class="truncate font-medium text-gray-800" title="<?php echo htmlspecialchars((string) $article['article_title'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars((string) $article['article_title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                        <?php if ($search !== ''): ?>
                                        <div class="text-[11px] text-gray-400 truncate mt-0.5" title="<?php echo htmlspecialchars($getFolderPathString($article['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($getFolderPathString($article['folder_id'] ?? null), ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                        <div class="text-xs text-gray-500 min-[1100px]:hidden mt-0.5 space-y-0.5">
                                            <div>类型: 文章</div>
                                            <div class="text-[11px] opacity-80">更新: <?php echo htmlspecialchars((string) $article['updated_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell">文章</td>
                            <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap hidden min-[1100px]:table-cell"><?php echo htmlspecialchars((string) $article['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <?php if ($isHotspotArticlePicker): ?>
                                <div class="action-buttons hidden min-[1100px]:flex items-center gap-2 flex-nowrap whitespace-nowrap justify-end">
                                    <a href="<?php echo htmlspecialchars($routeUrl('/article/view', ['id' => (int) $article['id']]), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="text-xs px-3 py-1.5 rounded-md bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap inline-flex items-center"><i class="fa-solid fa-eye mr-1"></i>查看</a>
                                    <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openArticleItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                </div>
                                <div class="min-[1100px]:hidden relative inline-block text-left">
                                    <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openArticleItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                </div>
                                <?php else: ?>
                                <div class="action-buttons hidden min-[1100px]:flex items-center gap-2 flex-nowrap whitespace-nowrap justify-end">
                                    <a href="<?php echo htmlspecialchars($routeUrl('/article/view', ['id' => (int) $article['id']]), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="text-xs px-3 py-1.5 rounded-md bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap inline-flex items-center"><i class="fa-solid fa-eye mr-1"></i>查看</a>
                                    <button type="button" class="text-xs px-3 py-1.5 rounded-md bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-primary transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='openArticleEditorModal(<?php echo json_encode($article, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-pen-to-square mr-1"></i>编辑</button>
                                    <button type="button" class="text-xs px-3 py-1.5 rounded-md bg-white border border-red-100 text-red-500 hover:bg-red-50 transition-colors shadow-sm cursor-pointer whitespace-nowrap" onclick='deleteArticleSingle(<?php echo (int) $article["id"]; ?>,<?php echo json_encode((string) ($article["article_title"] ?? ""), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>)'><i class="fa-solid fa-trash mr-1"></i>删除</button>
                                </div>
                                <div class="min-[1100px]:hidden relative inline-block text-left">
                                    <button type="button" class="w-8 h-8 rounded-full bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 flex items-center justify-center cursor-pointer shadow-sm" onclick="openArticleItemContextMenu(this)"><i class="fa-solid fa-ellipsis-vertical pointer-events-none"></i></button>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($children) && empty($articles) && $search !== ''): ?>
                        <tr>
                            <td colspan="5">
                                <div class="flex flex-col items-center justify-center py-20 text-gray-400">
                                    <i class="fa-solid fa-magnifying-glass text-4xl mb-4 opacity-50"></i>
                                    <p class="text-sm">无搜索结果</p>
                                </div>
                            </td>
                        </tr>
                    <?php elseif (empty($children) && empty($articles)): ?>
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
    </form>
</div>

<?php include __DIR__ . '/article_editor.php'; ?>

<div id="tw-article-action-overlay" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 120;">
    <div id="tw-article-action-panel" class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-semibold text-gray-800" id="tw-article-action-title">操作</h3>
            <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition-colors" onclick="closeArticleActionModal()"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="px-6 py-5 text-sm text-gray-700" id="tw-article-action-body"></div>
    </div>
</div>

<div id="article-context-menu" class="hidden fixed bg-white rounded-lg shadow-xl border border-gray-100 py-1 w-fit" style="z-index: 150;">
    <div id="article-context-menu-folder" class="hidden flex flex-col">
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-folder-open fa-fw mr-2 text-gray-400"></i>打开</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-arrow-up-right-from-square fa-fw mr-2 text-gray-400"></i>打开所在目录</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>重命名</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
    </div>
    <div id="article-context-menu-file" class="hidden flex flex-col">
        <?php if ($isHotspotArticlePicker): ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="select"><i class="fa-solid fa-check fa-fw mr-2 text-gray-400"></i>选择文章</button>
        <?php endif; ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open"><i class="fa-solid fa-file-lines fa-fw mr-2 text-gray-400"></i>查看</button>
        <?php if ($isHotspotArticlePicker): ?>
        <div class="h-px bg-gray-100 my-1"></div>
        <?php endif; ?>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="open-location"><i class="fa-solid fa-arrow-up-right-from-square fa-fw mr-2 text-gray-400"></i>打开所在目录</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="rename"><i class="fa-solid fa-pencil fa-fw mr-2 text-gray-400"></i>编辑</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
    </div>
    <div id="article-context-menu-multiple" class="hidden flex flex-col">
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="copy"><i class="fa-solid fa-copy fa-fw mr-2 text-gray-400"></i>复制</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="cut"><i class="fa-solid fa-scissors fa-fw mr-2 text-gray-400"></i>剪切</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-red-50 text-red-500 text-sm cursor-pointer whitespace-nowrap" data-action="delete"><i class="fa-solid fa-trash fa-fw mr-2 text-red-400"></i>删除</button>
    </div>
    <div id="article-context-menu-empty" class="hidden flex flex-col">
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="new-folder"><i class="fa-solid fa-folder-plus fa-fw mr-2 text-gray-400"></i>新建文件夹</button>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="new-article"><i class="fa-solid fa-plus fa-fw mr-2 text-gray-400"></i>新建文章</button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center w-full text-left px-3 py-1.5 hover:bg-gray-50 text-gray-700 text-sm cursor-pointer whitespace-nowrap" data-action="paste"><i class="fa-solid fa-paste fa-fw mr-2 text-gray-400"></i>粘贴</button>
    </div>
</div>

</div>


<script>
window.toggleArticleDropdown = function(btn) {
        event.stopPropagation();
        var menu = btn.nextElementSibling;
        var isHidden = menu.classList.contains('hidden');
        
        // 1. 先关闭右键菜单
        if (typeof hideArticleContextMenu === 'function') {
            hideArticleContextMenu();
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
        
        document.querySelectorAll('.tw-article-dropdown').forEach(function(el) {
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
    if (e.target.closest('.tw-article-dropdown') || e.target.closest('.tw-article-dropdown-trigger')) return;
    document.querySelectorAll('.tw-article-dropdown').forEach(function(el) {
        if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
            el.classList.add('hidden');
        }
    });
});

window.adjustArticleActionMenuDirection = function(host) {
    if (!host) return;
    var menu = host.querySelector('[data-article-action-menu]');
    if (!menu) return;
    menu.classList.remove('top-full', 'bottom-full', 'mt-1', 'mb-1');
    var hostRect = host.getBoundingClientRect();
    var spaceBelow = window.innerHeight - hostRect.bottom;
    if (spaceBelow >= 150) {
        menu.classList.add('top-full', 'mt-1');
    } else {
        menu.classList.add('bottom-full', 'mb-1');
    }
};
window.articlePageState = {
    folder: <?php echo $folderId === null ? 'null' : (int) $folderId; ?>,
    search: <?php echo json_encode($search, JSON_UNESCAPED_UNICODE); ?>,
    sort: <?php echo json_encode($sort, JSON_UNESCAPED_UNICODE); ?>
};
var articleRootEl = document.getElementById('article-root');
var articleIsHotspotArticlePicker = articleRootEl ? articleRootEl.getAttribute('data-hotspot-article-picker') === '1' : false;
var articleFolderTreeJson = articleRootEl ? articleRootEl.getAttribute('data-folder-tree') : '[]';
var articleLevelNameJson = articleRootEl ? articleRootEl.getAttribute('data-level-name') : '{"folders":[]}';
try {
    window.articleFolderTreeData = JSON.parse(articleFolderTreeJson || '[]');
} catch (e) {
    window.articleFolderTreeData = [];
}
try {
    window.articleLevelNameData = JSON.parse(articleLevelNameJson || '{"folders":[]}');
} catch (e) {
    window.articleLevelNameData = { folders: [] };
}
window.articlePendingAction = null;
window.articleNormalizeName = function(name) {
    return String(name || '').trim();
};
window.articleHasFolderName = function(name, excludeName) {
    var n = window.articleNormalizeName(name);
    if (!n) return false;
    var ex = window.articleNormalizeName(excludeName);
    var list = window.articleLevelNameData && Array.isArray(window.articleLevelNameData.folders) ? window.articleLevelNameData.folders : [];
    for (var i = 0; i < list.length; i++) {
        var cur = window.articleNormalizeName(list[i]);
        if (!cur) continue;
        if (cur === n && (ex === '' || cur !== ex)) return true;
    }
    return false;
};
window.articleShowHint = function(message) {
    if (window.showTwModal) window.showTwModal({ type: 'error', title: '提示', message: message || '操作失败' });
};
window.getSelectedHotspotArticle = function() {
    var form = document.getElementById('article-batch-form');
    if (!form) return null;
    var checked = form.querySelector('input[name="selected_ids[]"]:checked');
    if (!checked) return null;
    var row = checked.closest('tr');
    var titleEl = row ? row.querySelector('span.truncate') : null;
    return {
        id: String(checked.value || '').trim(),
        title: titleEl ? String(titleEl.textContent || '').trim() : ''
    };
};
window.syncArticlePickerConfirmButton = function() {
    var btn = document.getElementById('article-picker-confirm-btn');
    if (!btn) return;
    btn.disabled = !window.getSelectedHotspotArticle();
};
window.insertSelectedHotspotArticle = function() {
    var selected = window.getSelectedHotspotArticle();
    if (!selected || !selected.id) {
        window.articleShowHint('请选择文章');
        return;
    }
    if (window.parent && window.parent.ArticleEditor && typeof window.parent.ArticleEditor.insertHotspotArticle === 'function') {
        window.parent.ArticleEditor.insertHotspotArticle(selected.id, selected.title);
        if (typeof window.parent.closeArticleAssetPicker === 'function') {
            window.parent.closeArticleAssetPicker();
        }
    }
};
window.selectHotspotArticle = function(articleId, articleTitle) {
    if (!articleIsHotspotArticlePicker) return;
    var form = document.getElementById('article-batch-form');
    if (!form) return;
    var targetId = String(articleId || '').trim();
    if (targetId) {
        form.querySelectorAll('input[name="selected_ids[]"]').forEach(function(cb) {
            var shouldCheck = String(cb.value || '').trim() === targetId;
            if (cb.checked !== shouldCheck) {
                cb.checked = shouldCheck;
                cb.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }
    if (window.parent && window.parent.ArticleEditor && typeof window.parent.ArticleEditor.insertHotspotArticle === 'function') {
        window.parent.ArticleEditor.insertHotspotArticle(targetId, String(articleTitle || '').trim());
        if (typeof window.parent.closeArticleAssetPicker === 'function') {
            window.parent.closeArticleAssetPicker();
        }
    }
};

window.articleIsFolderDescendant = function(childFolderId, parentFolderId) {
    if (!childFolderId || !parentFolderId) return false;
    
    var folderTree = window.articleFolderTreeData || [];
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
window.initArticlePage = function() {
    var root = document.getElementById('article-root');
    var folderTreeRaw = root ? root.getAttribute('data-folder-tree') : '';
    if (folderTreeRaw) {
        try {
            window.articleFolderTreeData = JSON.parse(folderTreeRaw);
        } catch (e) {}
    }
    var form = document.getElementById('article-search-form');
    if (form && !form.dataset.bound) {
        form.dataset.bound = '1';
        form.addEventListener('submit', function(e){
            e.preventDefault();
            var input = document.getElementById('article-search-input');
            window.articlePageState.search = input ? input.value.trim() : '';
            refreshArticleRoot(true);
        });
    }
    var batchForm = document.getElementById('article-batch-form');
    if (batchForm && typeof window.syncArticleAllChecker === 'function') window.syncArticleAllChecker(batchForm);
    if (typeof window.syncArticleBatchButtons === 'function') window.syncArticleBatchButtons();
    if (typeof window.syncArticlePickerConfirmButton === 'function') window.syncArticlePickerConfirmButton();
    if (typeof window.syncArticleClipboardUI === 'function') window.syncArticleClipboardUI();
    
    // 初始化编辑器提交事件
    var articleForm = document.getElementById('tw-article-form');
    if (articleForm && !articleForm.dataset.bound) {
        articleForm.dataset.bound = '1';
        articleForm.addEventListener('submit', function(e){
            e.preventDefault();
            var title = articleForm.querySelector('input[name="article_title"]').value.trim();
            if (!title) return;
            var content = document.getElementById('tw-article-editor').innerHTML;
            var fd = new FormData();
            fd.append('action', 'save_article');
            fd.append('article_id', String(window.articleEditingId || 0));
            if (window.articlePageState.folder !== null) fd.append('folder_id', String(window.articlePageState.folder));
            fd.append('article_title', title);
            fd.append('article_content', content);
            articleAjax(fd).then(function(data){
                if (data.success) {
                    if (window.ArticleEditor) window.ArticleEditor.setSaveStatus(true);
                    closeArticleEditorModal();
                    if (window.showTwToast) {
                        window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
                    }
                    refreshArticleRoot(false);
                } else if (window.showTwModal) {
                    window.showTwModal({ type: 'error', title: '错误', message: data.message || '保存失败' });
                }
            });
        });
    }

    if (typeof window.tryOpenArticleEditorFromUrl === 'function') {
        window.tryOpenArticleEditorFromUrl();
    }
};

window.tryOpenArticleEditorFromUrl = function() {
    if (window.__articleUrlEditorHandled) return;
    var url;
    try {
        url = new URL(window.location.href);
    } catch (e) {
        return;
    }
    var articleId = Number(url.searchParams.get('article_id') || 0);
    if (!articleId) return;
    window.__articleUrlEditorHandled = true;
    if (typeof window.openArticleEditorModal === 'function') {
        window.openArticleEditorModal({ id: articleId });
    }
    url.searchParams.delete('article_id');
    try {
        window.history.replaceState({}, '', url.toString());
    } catch (e) {}
};
window.articleUrl = function() {
    var state = window.articlePageState;
    var url = new URL(window.location.href);
    url.searchParams.set('route', 'workbench');
    url.searchParams.set('wb', 'article');
    if (state.folder === null || state.folder === '' || typeof state.folder === 'undefined') url.searchParams.delete('folder'); else url.searchParams.set('folder', String(state.folder));
    if (state.search) url.searchParams.set('search', state.search); else url.searchParams.delete('search');
    if (state.sort) url.searchParams.set('sort', state.sort); else url.searchParams.delete('sort');
    return url;
};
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
window.refreshArticleRoot = function(pushState) {
    var url = window.articleUrl();
    fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function(r){ return r.text(); }).then(function(html){
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var next = doc.getElementById('article-root');
        var cur = document.getElementById('article-root');
        if (next && cur) cur.outerHTML = next.outerHTML;
        if (typeof window.syncWorkbenchStorageUsageFromDoc === 'function') {
            window.syncWorkbenchStorageUsageFromDoc(doc);
        }
        if (pushState) window.history.replaceState({}, '', url.toString());
        initArticlePage();
    });
};
window.articleAjax = function(fd) {
    var url = window.articleUrl();
    return fetch(url.toString(), {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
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
window.applyArticleSort = function(v) {
    window.articlePageState.sort = v || 'updated_desc';
    refreshArticleRoot(true);
};
window.syncArticleAllChecker = function(form) {
    if (!form) return;
    var checker = form.querySelector('thead input[type="checkbox"]');
    if (!checker) return;
    var items = form.querySelectorAll('input[type="checkbox"][name^="selected_"]');
    var checked = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
    var total = items.length;
    var checkedCount = checked.length;
    var allSelected = total > 0 && checkedCount === total;
    checker.indeterminate = checkedCount > 0 && checkedCount < total;
    checker.checked = allSelected;
    if (window.updateArticleSelectAllButton) window.updateArticleSelectAllButton(allSelected);
};
window.updateArticleSelectAllButton = function(allSelected) {
    var text = document.getElementById('article-select-all-text');
    var icon = document.getElementById('article-select-all-icon');
    if (text) text.textContent = allSelected ? '取消全选' : '全选';
    if (icon) {
        icon.classList.remove('fa-square-check', 'fa-square-minus');
        icon.classList.add(allSelected ? 'fa-square-minus' : 'fa-square-check');
    }
};
window.syncArticleBatchButtons = function() {
    var form = document.getElementById('article-batch-form');
    var delBtn = document.getElementById('article-batch-delete-btn');
    var copyBtn = document.getElementById('article-copy-btn');
    var cutBtn = document.getElementById('article-cut-btn');
    if (!form) return;
    if (articleIsHotspotArticlePicker) {
        if (typeof window.syncArticlePickerConfirmButton === 'function') window.syncArticlePickerConfirmButton();
        return;
    }
    var checkedCount = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').length;
    var disabled = checkedCount < 1;
    if (delBtn) delBtn.disabled = disabled;
    if (copyBtn) copyBtn.disabled = disabled;
    if (cutBtn) cutBtn.disabled = disabled;
};
window.toggleArticleAll = function(checker) {
    var form = document.getElementById('article-batch-form');
    if (!form) return;
    var targetChecked = !!checker.checked;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(el){ 
        if (el.checked !== targetChecked) {
            el.checked = targetChecked;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    checker.indeterminate = false;
    if (window.syncArticleAllChecker) window.syncArticleAllChecker(form);
    if (window.syncArticleBatchButtons) window.syncArticleBatchButtons();
};
window.selectAllArticleList = function() {
    var form = document.getElementById('article-batch-form');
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
    if (window.syncArticleAllChecker) window.syncArticleAllChecker(form);
    if (window.syncArticleBatchButtons) window.syncArticleBatchButtons();
};
window.invertArticleList = function() {
    var form = document.getElementById('article-batch-form');
    if (!form) return;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]').forEach(function(el){
        el.checked = !el.checked;
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
    if (window.syncArticleAllChecker) window.syncArticleAllChecker(form);
    if (window.syncArticleBatchButtons) window.syncArticleBatchButtons();
};
window.articleEscapeHtml = function(value) {
    return String(value === null || value === undefined ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};
window.resolveArticleUsageAssetUrl = function(path) {
    var raw = String(path || '').trim();
    if (!raw) return '';
    if (/^https?:\/\//i.test(raw)) return raw;
    return window.location.origin + (raw.charAt(0) === '/' ? raw : ('/' + raw));
};
window.buildPanoramaProjectEditUrlFromArticle = function(projectId) {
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
};
var articleAssetInUseMaximized = false;
var articleAssetInUseMaxStateKey = 'article_asset_in_use_maximized';

function readArticleAssetInUseMaxState() {
    try {
        return window.localStorage && window.localStorage.getItem(articleAssetInUseMaxStateKey) === '1';
    } catch (e) {
        return false;
    }
}

function persistArticleAssetInUseMaxState(maximized) {
    try {
        if (!window.localStorage) return;
        window.localStorage.setItem(articleAssetInUseMaxStateKey, maximized ? '1' : '0');
    } catch (e) {}
}

function applyArticleAssetInUseMaximized(maximized, persistState) {
    articleAssetInUseMaximized = !!maximized;
    if (persistState !== false) persistArticleAssetInUseMaxState(articleAssetInUseMaximized);
    var panel = document.getElementById('article-asset-in-use-panel');
    if (panel) {
        panel.classList.toggle('w-[860px]', !articleAssetInUseMaximized);
        panel.classList.toggle('h-[560px]', !articleAssetInUseMaximized);
        panel.classList.toggle('max-w-[95vw]', !articleAssetInUseMaximized);
        panel.classList.toggle('max-h-[90vh]', !articleAssetInUseMaximized);
        panel.classList.toggle('mx-4', !articleAssetInUseMaximized);
        panel.classList.toggle('rounded-xl', !articleAssetInUseMaximized);
        panel.classList.toggle('w-screen', articleAssetInUseMaximized);
        panel.classList.toggle('h-screen', articleAssetInUseMaximized);
        panel.classList.toggle('max-w-none', articleAssetInUseMaximized);
        panel.classList.toggle('max-h-none', articleAssetInUseMaximized);
        panel.classList.toggle('mx-0', articleAssetInUseMaximized);
        panel.classList.toggle('rounded-none', articleAssetInUseMaximized);
    }
    var icon = document.getElementById('article-asset-in-use-max-icon');
    if (icon) {
        icon.classList.toggle('fa-expand', !articleAssetInUseMaximized);
        icon.classList.toggle('fa-compress', articleAssetInUseMaximized);
    }
    var btn = document.getElementById('article-asset-in-use-max-btn');
    if (btn) {
        var label = articleAssetInUseMaximized ? '还原' : '最大化';
        btn.setAttribute('title', label);
        btn.setAttribute('aria-label', label);
    }
}

window.toggleArticleAssetInUseMaximize = function() {
    applyArticleAssetInUseMaximized(!articleAssetInUseMaximized, true);
};

window.renderArticleAssetUsageDetail = function(articleId) {
    var state = window.articleAssetUsageState || { list: [], selectedArticleId: 0 };
    var targetId = Number(articleId) || 0;
    var selected = null;
    state.list.forEach(function(item) {
        if (Number(item && item.article_id || 0) === targetId) selected = item;
    });
    if (!selected && state.list.length) selected = state.list[0];
    if (!selected) return;
    window.articleAssetUsageState.selectedArticleId = Number(selected.article_id || 0);

    var listEl = document.getElementById('article-asset-usage-list');
    if (listEl) {
        listEl.innerHTML = state.list.map(function(item) {
            var aId = Number(item && item.article_id || 0);
            var title = window.articleEscapeHtml(String(item && item.article_title || ('文章#' + aId)));
            var isSelected = aId === window.articleAssetUsageState.selectedArticleId;
            return isSelected
                ? ''
                    + '<button type="button" class="w-full text-left px-4 py-3 text-sm transition-colors bg-[#3b82f6] text-white flex items-center justify-between cursor-pointer">'
                    + '  <span class="truncate font-medium">文章: ' + title + '</span>'
                    + '  <i class="fa-solid fa-angle-right shrink-0 ml-2"></i>'
                    + '</button>'
                : ''
                    + '<button type="button" class="w-full text-left px-4 py-3 text-sm transition-colors truncate bg-white text-gray-600 hover:bg-gray-50 border-b border-gray-100 cursor-pointer" onclick="renderArticleAssetUsageDetail(' + aId + ')">'
                    + '  文章: ' + title
                    + '</button>';
        }).join('');
    }

    var detailEl = document.getElementById('article-asset-usage-detail');
    if (!detailEl) return;
    var projects = Array.isArray(selected.projects) ? selected.projects : [];
    var projectCards = projects.map(function(project) {
        var projectName = window.articleEscapeHtml(String(project && project.project_name || '未命名项目'));
        var editUrl = window.buildPanoramaProjectEditUrlFromArticle(project && project.project_id);
        var coverUrl = window.resolveArticleUsageAssetUrl(project && project.project_cover_thumb);
        var coverHtml = coverUrl
            ? ('<img src="' + window.articleEscapeHtml(coverUrl) + '" alt="' + projectName + '" class="w-full h-full object-cover select-none" draggable="false">')
            : '<div class="w-full h-full bg-gray-100 text-gray-400 text-xs flex items-center justify-center">无封面</div>';
        return ''
            + '<div class="min-w-0 space-y-1.5 select-none">'
            + '  <div class="w-full aspect-square rounded overflow-hidden bg-gray-50">' + coverHtml + '</div>'
            + '  <div class="pt-1 flex items-center justify-between gap-3">'
            + '    <div class="min-w-0 text-sm text-gray-800 leading-5 truncate text-left" title="' + projectName + '">' + projectName + '</div>'
            + '    <a href="' + window.articleEscapeHtml(editUrl) + '" class="shrink-0 text-[#3b82f6] hover:text-blue-600 hover:underline text-[13px] text-right cursor-pointer" target="_blank" rel="noopener noreferrer">编辑作品</a>'
            + '  </div>'
            + '</div>';
    }).join('');
    detailEl.innerHTML = projects.length
        ? ''
            + '<div class="space-y-4">'
            + '  <div class="flex items-baseline gap-2">'
            + '    <h4 class="text-base font-bold text-gray-900">被如下全景项目占用</h4>'
            + '    <span class="text-[13px] text-gray-500">需要先取消关联后才能删除</span>'
            + '  </div>'
            + '  <div class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-4">' + projectCards + '</div>'
            + '</div>'
        : '<div class="text-sm text-gray-500">暂无占用信息</div>';
};

window.openArticleAssetInUseDialog = function(blockedArticles) {
    var list = Array.isArray(blockedArticles) ? blockedArticles : [];
    if (!list.length) {
        window.showTwToast({ type: 'error', title: '错误', message: '文章正在被项目占用，无法删除' });
        return;
    }
    window.articleAssetUsageState = {
        list: list,
        selectedArticleId: Number(list[0] && list[0].article_id || 0)
    };

    var overlay = document.getElementById('article-asset-in-use-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'article-asset-in-use-overlay';
        overlay.className = 'hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300 z-[250]';
        overlay.innerHTML = ''
            + '<div id="article-asset-in-use-panel" class="bg-white rounded-xl shadow-2xl w-[860px] max-w-[95vw] mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden flex flex-col h-[560px] max-h-[90vh]">'
            + '  <div class="px-6 py-4 flex items-center justify-between shrink-0">'
            + '    <h3 class="text-base font-bold text-gray-900">文章正在被项目使用中，无法删除</h3>'
            + '    <div class="flex items-center gap-1.5">'
            + '      <button id="article-asset-in-use-max-btn" type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors flex items-center justify-center cursor-pointer" title="最大化" aria-label="最大化" onclick="toggleArticleAssetInUseMaximize()"><i id="article-asset-in-use-max-icon" class="fa-solid fa-expand"></i></button>'
            + '      <button type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors flex items-center justify-center cursor-pointer" onclick="closeArticleAssetInUseDialog()"><i class="fa-solid fa-xmark text-lg"></i></button>'
            + '    </div>'
            + '  </div>'
            + '  <div class="border-t border-gray-100 flex flex-1 min-h-0">'
            + '    <div class="w-[220px] border-r border-gray-100 overflow-y-auto bg-white shrink-0" id="article-asset-usage-list"></div>'
            + '    <div class="flex-1 p-6 overflow-y-auto bg-white" id="article-asset-usage-detail"></div>'
            + '  </div>'
            + '  <div class="p-4 flex justify-end shrink-0 border-t border-gray-100">'
            + '    <button type="button" class="px-5 py-2 bg-white border border-gray-300 text-gray-700 rounded hover:bg-gray-50 transition-colors shadow-sm text-sm cursor-pointer" onclick="closeArticleAssetInUseDialog()">我知道了</button>'
            + '  </div>'
            + '</div>';
        document.body.appendChild(overlay);
    }

    if (window.__articleAssetInUseCloseTimer) {
        clearTimeout(window.__articleAssetInUseCloseTimer);
        window.__articleAssetInUseCloseTimer = null;
    }
    applyArticleAssetInUseMaximized(readArticleAssetInUseMaxState(), false);
    window.renderArticleAssetUsageDetail(window.articleAssetUsageState.selectedArticleId);
    overlay.classList.remove('hidden');
    overlay.style.display = 'flex';
    void overlay.offsetWidth;
    overlay.classList.remove('opacity-0');
    document.getElementById('article-asset-in-use-panel').classList.remove('scale-95', 'opacity-0');
};

window.closeArticleAssetInUseDialog = function() {
    var overlay = document.getElementById('article-asset-in-use-overlay');
    if (!overlay) return;
    var panel = document.getElementById('article-asset-in-use-panel');
    if (window.__articleAssetInUseCloseTimer) {
        clearTimeout(window.__articleAssetInUseCloseTimer);
        window.__articleAssetInUseCloseTimer = null;
    }
    overlay.classList.add('opacity-0');
    if (panel) panel.classList.add('scale-95', 'opacity-0');
    window.__articleAssetInUseCloseTimer = setTimeout(function() {
        overlay.style.display = 'none';
        overlay.classList.add('hidden');
        window.__articleAssetInUseCloseTimer = null;
    }, 300);
};
window.articleFormatDeleteCount = function(fileCount, folderCount) {
    var a = [];
    if (fileCount) a.push(fileCount + ' 个文章');
    if (folderCount) a.push(folderCount + ' 个文件夹及其子目录和内部文章');
    return a.join('、');
};
window.runArticleBatchDelete = function() {
    window.deleteArticleItems(true);
};
window.deleteArticleSingle = function(id, title) {
    window.deleteArticleItems(false, id, 'file', title);
};
window.renameArticleFolder = function(id, oldName) {
    window.articlePendingAction = { kind: 'rename_folder', id: id, oldName: oldName || '' };
    var safe = String(oldName || '').replace(/"/g, '&quot;');
    var html = '<div class="space-y-5"><input id="tw-article-rename-folder-name" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" value="' + safe + '" placeholder="请输入新文件夹名称"><div class="flex justify-end gap-3"><button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium" onclick="closeArticleActionModal()">取消</button><button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium" onclick="submitArticleFolderRename()">确认重命名</button></div></div>';
    openArticleActionModal('重命名文件夹', html);
};
window.submitArticleFolderRename = function() {
    var pending = window.articlePendingAction || {};
    if (pending.kind !== 'rename_folder' || !pending.id) return;
    var input = document.getElementById('tw-article-rename-folder-name');
    if (!input || !input.value.trim()) return;
    var newName = input.value.trim();
    var oldName = window.articleNormalizeName(pending.oldName || '');
    if (window.articleHasFolderName(newName, oldName)) {
        window.articleShowHint('同一层级下文件夹名称不可重复');
        return;
    }
    var fd = new FormData();
    fd.append('action', 'rename_folder');
    fd.append('folder_id', String(pending.id));
    fd.append('new_name', newName);
    articleAjax(fd).then(function(data){
        if (data.success) {
            closeArticleActionModal();
            window.articlePendingAction = null;
            if (window.clearArticleClipboard) window.clearArticleClipboard();
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
            refreshArticleRoot(false);
        } else if (window.showTwModal) {
            window.showTwModal({ type: 'error', title: '错误', message: data.message || '操作失败' });
        }
    }).catch(function(err){
        console.error('articleAjax error:', err);
        if (window.showTwModal) window.showTwModal({ type: 'error', title: '请求错误', message: String(err) });
    });
};
window.deleteArticleFolder = function(id, folderName) {
    window.deleteArticleItems(false, id, 'folder', folderName);
};

window.deleteArticleItems = function(isBatch, singleId, singleType, singleName) {
    var ids = [];
    var folderIds = [];
    var summaryHtml = '';

    if (!isBatch) {
        if (singleType === 'file') ids.push(singleId);
        else folderIds.push(singleId);
        
        var name = window.articleEscapeHtml(singleName || '');
        var desc = singleType === 'file' ? '确定删除该文件吗？此操作不可恢复。' : '确定删除该文件夹吗？将同时删除其子目录及内部文章。';
        var label = singleType === 'file' ? '文件名' : '文件夹名';
        
        summaryHtml = '<div class="text-base">' + desc + '</div>' +
                      '<div class="text-sm text-gray-600">' + label + '：<span class="font-semibold text-gray-900 break-all">' + name + '</span></div>';
    } else {
        var form = document.getElementById('article-batch-form');
        if (!form) return;
        form.querySelectorAll('input[name="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
        form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
        if (!ids.length && !folderIds.length) return;

        var summary = window.articleFormatDeleteCount(ids.length, folderIds.length);
        summaryHtml = '<div class="text-base">确定删除选中项吗？此操作不可恢复。</div>' +
                      '<div class="text-sm text-gray-600">将删除 <span class="font-semibold text-gray-900">' + window.articleEscapeHtml(summary) + '</span></div>';
    }

    window.articlePendingAction = { kind: 'batch_delete', ids: ids, folderIds: folderIds };

    var html = '<div class="space-y-5"><div class="text-gray-700 flex items-start gap-3"><i class="fa-solid fa-exclamation-triangle text-amber-500 text-xl mt-0.5"></i><div class="space-y-1">' + summaryHtml + '</div></div><div class="flex justify-end gap-3"><button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium" onclick="closeArticleActionModal()">取消</button><button type="button" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors shadow-sm font-medium" onclick="submitArticleDeleteItems()">确认删除</button></div></div>';
    openArticleActionModal(isBatch ? '批量删除确认' : '删除确认', html);
};

window.submitArticleDeleteItems = function() {
    var pending = window.articlePendingAction || {};
    if ((!pending.ids || !pending.ids.length) && (!pending.folderIds || !pending.folderIds.length)) return;
    var fd = new FormData();
    fd.append('action', 'batch_delete');
    if (pending.ids) pending.ids.forEach(function(id){ fd.append('selected_ids[]', id); });
    if (pending.folderIds) pending.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
    articleAjax(fd).then(function(data){
        var blockedArticles = [];
        if (Array.isArray(data && data.blocked_articles)) blockedArticles = data.blocked_articles;
        if (!blockedArticles.length && Array.isArray(data && data.data && data.data.blocked_articles)) blockedArticles = data.data.blocked_articles;
        if (data.success) {
            closeArticleActionModal();
            window.articlePendingAction = null;
            if (window.clearArticleClipboard) window.clearArticleClipboard();
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
            refreshArticleRoot(false);
        } else if (String(data && data.code || '') === 'ASSET_IN_USE' || blockedArticles.length) {
            closeArticleActionModal();
            setTimeout(function() {
                window.openArticleAssetInUseDialog(blockedArticles);
            }, 120);
        } else if (window.showTwModal) {
            window.showTwModal({ type: 'error', title: '错误', message: data.message || '操作失败' });
        }
    }).catch(function(err){
        console.error('articleAjax error:', err);
        if (window.showTwModal) window.showTwModal({ type: 'error', title: '请求错误', message: String(err) });
    });
};
window.copyArticleItems = function() {
    var form = document.getElementById('article-batch-form');
    if (!form) return;
    var ids = [];
    var folderIds = [];
    form.querySelectorAll('input[type="checkbox"][name^="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
    form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
    if (!ids.length && !folderIds.length) return;
    sessionStorage.setItem('tw_clipboard', JSON.stringify({
        action: 'copy',
        module: 'article',
        mediaType: 'article',
        sourceFolderId: window.articlePageState.folder,
        fileIds: ids,
        folderIds: folderIds
    }));
    window.syncArticleClipboardUI();
};

window.cutArticleItems = function() {
    var form = document.getElementById('article-batch-form');
    if (!form) return;
    var ids = [];
    var folderIds = [];
    form.querySelectorAll('input[type="checkbox"][name^="selected_ids[]"]:checked').forEach(function(el){ ids.push(el.value); });
    form.querySelectorAll('input[name="selected_folder_ids[]"]:checked').forEach(function(el){ folderIds.push(el.value); });
    if (!ids.length && !folderIds.length) return;
    sessionStorage.setItem('tw_clipboard', JSON.stringify({
        action: 'cut',
        module: 'article',
        mediaType: 'article',
        sourceFolderId: window.articlePageState.folder,
        fileIds: ids,
        folderIds: folderIds
    }));
    window.syncArticleClipboardUI();
};

window.clearArticleClipboard = function() {
    sessionStorage.removeItem('tw_clipboard');
    window.syncArticleClipboardUI();
};

window.syncArticleClipboardUI = function() {
    var clipStr = sessionStorage.getItem('tw_clipboard');
    var clip = clipStr ? JSON.parse(clipStr) : null;
    var pasteBtn = document.getElementById('article-paste-btn');
    var dot = document.getElementById('article-paste-dot');
    var clearBtn = document.getElementById('article-clear-clipboard-btn');
    if (!pasteBtn) return;
    
    if (clip && clip.module === 'article') {
        var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(window.articlePageState.folder));
        var isSelfOrDescendant = false;
        
        // 检查是否尝试将文件夹复制到自身或其子文件夹
        if (clip.folderIds && clip.folderIds.length > 0 && window.articlePageState.folder !== null) {
            for (var i = 0; i < clip.folderIds.length; i++) {
                var folderId = parseInt(clip.folderIds[i]);
                // 检查是否是同一文件夹
                if (folderId === window.articlePageState.folder) {
                    isSelfOrDescendant = true;
                    break;
                }
                // 检查目标文件夹是否是源文件夹的子文件夹
                if (window.articleIsFolderDescendant(window.articlePageState.folder, folderId)) {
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
        if (dot) dot.classList.remove('hidden');
        if (clearBtn) clearBtn.classList.remove('hidden');
    } else {
        pasteBtn.disabled = true;
        if (dot) dot.classList.add('hidden');
        if (clearBtn) clearBtn.classList.add('hidden');
    }
};

window.pasteArticleItems = function(resolution, newName) {
    var clipStr = sessionStorage.getItem('tw_clipboard');
    if (!clipStr) return;
    var clip = JSON.parse(clipStr);
    if (clip.module !== 'article') return;
    
    var fd = new FormData();
    fd.append('action', 'paste_items');
    fd.append('clipboard_action', clip.action);
    if (window.articlePageState.folder !== null) fd.append('target_folder_id', window.articlePageState.folder);
    clip.fileIds.forEach(function(id){ fd.append('selected_ids[]', id); });
    clip.folderIds.forEach(function(id){ fd.append('selected_folder_ids[]', id); });
    fd.append('resolution', resolution || 'none');
    if (newName) fd.append('rename_to', newName);

    articleAjax(fd).then(function(data){
        if (data.need_resolution) {
            var html = '<div class="tw-conflict-dialog space-y-4 text-gray-700">';
            if (data.is_single) {
                html += '<div class="text-base font-medium">目标目录存在同名对象：<span class="text-red-500">' + window.articleEscapeHtml(data.single_name) + '</span></div>';
                html += '<div class="text-sm">请选择处理方式：</div>';
                html += '<input id="tw-article-paste-rename" type="text" class="w-full px-4 py-2 border border-gray-300 rounded focus:border-primary outline-none" value="' + window.articleEscapeHtml(data.single_name) + '" placeholder="输入新名称">';
                html += '<div class="flex justify-end gap-3 mt-4">';
                html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearArticleClipboard(); closeArticleActionModal()">取消操作</button>';
                html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pasteArticleItems(\'skip\')">跳过</button>';
                html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pasteArticleItems(\'overwrite\')">合并/覆盖</button>';
                html += '<button class="px-4 py-2 bg-primary text-white rounded hover:bg-primary/90" onclick="var n=document.getElementById(\'tw-article-paste-rename\').value; window.pasteArticleItems(\'rename\', n)">更改名称</button>';
                html += '</div>';
            } else {
                html += '<div class="text-base font-medium">目标目录存在同名文件夹或文件</div>';
                html += '<div class="text-sm">冲突列表：</div>';
                html += '<div class="max-h-32 overflow-y-auto text-sm text-gray-600 space-y-1 bg-gray-50 p-2 rounded">';
                data.conflicts.forEach(function(c){
                    html += '<div>' + window.articleEscapeHtml(c.name) + ' (' + (c.type==='file' ? '文件' : '文件夹') + ')</div>';
                });
                html += '</div>';
                html += '<div class="flex justify-end gap-3 mt-4">';
                html += '<button class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200" onclick="clearArticleClipboard(); closeArticleActionModal()">取消操作</button>';
                html += '<button class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600" onclick="window.pasteArticleItems(\'skip\')">跳过同名</button>';
                html += '<button class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600" onclick="window.pasteArticleItems(\'overwrite\')">合并/全部覆盖</button>';
                html += '</div>';
            }
            html += '</div>';
            openArticleActionModal('冲突处理', html);
        } else if (data.success) {
            if (window.closeArticleActionModal) closeArticleActionModal();
            window.clearArticleClipboard();
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
            refreshArticleRoot(false);
        } else if (window.showTwModal) {
            window.showTwModal({ type: 'error', title: '错误', message: data.message || '操作失败' });
        }
    }).catch(function(err){
        if (window.showTwModal) {
            window.showTwModal({ type: 'error', title: '提示', message: err.message || '操作失败' });
        } else if (window.showTwToast) {
            window.showTwToast({ type: 'error', title: '错误', message: err.message || '操作失败' });
        }
    });
};

window.clearArticleSelection = function() {
    var form = document.getElementById('article-batch-form');
    if (!form) return;
    form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(el){
        el.checked = false;
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
    if (window.syncArticleAllChecker) window.syncArticleAllChecker(form);
    if (window.syncArticleBatchButtons) window.syncArticleBatchButtons();
};

window.openArticleActionModal = function(title, bodyHtml, options) {
    var overlay = document.getElementById('tw-article-action-overlay');
    var panel = document.getElementById('tw-article-action-panel');
    var titleEl = document.getElementById('tw-article-action-title');
    var body = document.getElementById('tw-article-action-body');
    if (window.__articleActionModalCloseTimer) {
        clearTimeout(window.__articleActionModalCloseTimer);
        window.__articleActionModalCloseTimer = null;
    }
    panel.classList.remove('max-w-md', 'max-w-5xl');
    panel.classList.add(options && options.wide ? 'max-w-5xl' : 'max-w-md');
    titleEl.textContent = title;
    body.innerHTML = bodyHtml;
    overlay.classList.remove('hidden');
    void overlay.offsetWidth;
    overlay.classList.remove('opacity-0');
    panel.classList.remove('scale-95', 'opacity-0');
    panel.classList.add('scale-100', 'opacity-100');
};
window.closeArticleActionModal = function() {
    var overlay = document.getElementById('tw-article-action-overlay');
    var panel = document.getElementById('tw-article-action-panel');
    if (window.__articleActionModalCloseTimer) {
        clearTimeout(window.__articleActionModalCloseTimer);
        window.__articleActionModalCloseTimer = null;
    }
    overlay.classList.add('opacity-0');
    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');
    window.__articleActionModalCloseTimer = setTimeout(function(){
        overlay.classList.add('hidden');
        panel.classList.remove('max-w-5xl');
        panel.classList.add('max-w-md');
        window.__articleActionModalCloseTimer = null;
    }, 200);
};
window.openArticleFolderModal = function() {
    var html = '<div class="space-y-5"><input id="tw-article-folder-name" type="text" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all shadow-sm" placeholder="请输入文件夹名称"><div class="flex justify-end gap-3"><button type="button" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm font-medium" onclick="closeArticleActionModal()">取消</button><button type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors shadow-sm font-medium" onclick="submitArticleCreateFolder()">确认</button></div></div>';
    openArticleActionModal('新建文件夹', html);
    setTimeout(function() {
        var input = document.getElementById('tw-article-folder-name');
        if (input) input.focus();
    }, 50);
};
window.importMarkdownArticle = function() {
    document.getElementById('article-markdown-import').click();
};
window.handleMarkdownImport = function(event) {
    var file = event.target.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function(e) {
        var content = e.target.result;
        var title = file.name.replace(/\.[^/.]+$/, "");
        if (window.openArticleEditorModal) {
            window.openArticleEditorModal({
                article_title: title,
                article_content: content,
                is_markdown: true
            });
        }
        event.target.value = '';
    };
    reader.readAsText(file);
};
window.submitArticleCreateFolder = function() {
    var input = document.getElementById('tw-article-folder-name');
    if (!input || !input.value.trim()) return;
    var folderName = input.value.trim();
    if (window.articleHasFolderName(folderName, '')) {
        window.articleShowHint('同一层级下文件夹名称不可重复');
        return;
    }
    var fd = new FormData();
    fd.append('action', 'create_folder');
    fd.append('folder_name', folderName);
    if (window.articlePageState.folder !== null) fd.append('folder_id', String(window.articlePageState.folder));
    articleAjax(fd).then(function(data){
        if (data.success) {
            closeArticleActionModal();
            if (window.showTwToast) {
                window.showTwToast({ type: 'success', title: '成功', message: data.message || '操作成功' });
            }
            refreshArticleRoot(false);
        } else if (window.showTwModal) {
            window.showTwModal({ type: 'error', title: '错误', message: data.message || '操作失败' });
        }
    }).catch(function(err){
        console.error('articleAjax error:', err);
        if (window.showTwModal) window.showTwModal({ type: 'error', title: '请求错误', message: String(err) });
    });
};

window.initArticlePage();

if (!window.articleContextMenuInitialized) {
    window.articleContextMenuInitialized = true;
    
    var articleContextMenu = document.getElementById('article-context-menu');
    var articleContextMenuFolder = document.getElementById('article-context-menu-folder');
    var articleContextMenuFile = document.getElementById('article-context-menu-file');
    var articleContextMenuMultiple = document.getElementById('article-context-menu-multiple');
    var articleContextMenuEmpty = document.getElementById('article-context-menu-empty');
    
    var articleCurrentItem = null;
    var articleCurrentTriggerBtn = null;
    
    function showArticleContextMenu(e, type, item) {
        e.preventDefault();
        e.stopPropagation();
        
        // 1. 关闭全局下拉菜单
        document.querySelectorAll('.tw-article-dropdown').forEach(function(el) {
            if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
                el.classList.add('hidden');
            }
        });
        
        // 隐藏所有菜单
        articleContextMenuFolder.classList.add('hidden');
        articleContextMenuFile.classList.add('hidden');
        articleContextMenuMultiple.classList.add('hidden');
        articleContextMenuEmpty.classList.add('hidden');
        
        // 显示对应菜单
        if (type === 'single') {
            var isSearch = window.articlePageState.search !== '';
            // 检查是文件夹还是文件
            var folderCheckbox = item.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
            if (folderCheckbox) {
                // 文件夹
                articleContextMenuFolder.classList.remove('hidden');
                var locBtn = articleContextMenuFolder.querySelector('button[data-action="open-location"]');
                if (locBtn) locBtn.style.display = isSearch ? 'block' : 'none';
            } else {
                // 文件
                articleContextMenuFile.classList.remove('hidden');
                var locBtn = articleContextMenuFile.querySelector('button[data-action="open-location"]');
                if (locBtn) locBtn.style.display = isSearch ? 'block' : 'none';
            }
            articleCurrentItem = item;
        } else if (type === 'multiple') {
            articleContextMenuMultiple.classList.remove('hidden');
            articleCurrentItem = null;
        } else if (type === 'empty') {
            articleContextMenuEmpty.classList.remove('hidden');
            articleCurrentItem = null;
        }
        
        // 控制粘贴选项的显示
        var pasteButton = articleContextMenuEmpty.querySelector('button[data-action="paste"]');
        var pasteDivider = pasteButton ? pasteButton.previousElementSibling : null;
        if (pasteButton && pasteDivider) {
            if (canArticlePaste()) {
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
        
        articleContextMenu.classList.remove('hidden');
        articleContextMenu.style.visibility = 'hidden';
        articleContextMenu.style.left = '0px';
        articleContextMenu.style.top = '0px';
        var menuRect = articleContextMenu.getBoundingClientRect();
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
        
        articleContextMenu.style.left = x + 'px';
        articleContextMenu.style.top = y + 'px';
        articleContextMenu.style.visibility = '';
    }
    
    function hideArticleContextMenu() {
        articleContextMenu.classList.add('hidden');
        articleCurrentItem = null;
        articleCurrentTriggerBtn = null;
    }
    
    window.openArticleItemContextMenu = function(btn) {
        if (!btn) return;
        if (!articleContextMenu.classList.contains('hidden') && articleCurrentTriggerBtn === btn) {
            hideArticleContextMenu();
            return;
        }
        var item = btn.closest('tr, .group');
        if (!item) return;
        var form = document.getElementById('article-batch-form');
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
        showArticleContextMenu(fakeEvent, menuType, menuType === 'single' ? item : null);
        articleCurrentTriggerBtn = btn;
    };
    
    // 监听鼠标按下事件以隐藏菜单
    document.addEventListener('mousedown', function(e) {
        // 检查是否点击了右键菜单本身
        if (e.target.closest('#article-context-menu')) {
            return;
        }
        // 点击项目“更多操作”按钮时不提前关闭，交给按钮点击逻辑处理开启
        if (e.target.closest('button[onclick*="openArticleItemContextMenu"]')) {
            return;
        }
        // 其他任何位置点击都关闭右键菜单
        hideArticleContextMenu();
    }, true); // 使用捕获阶段以确保事件被正确捕获
    
    // 监听滚动和触摸移动，关闭所有弹出菜单
    (function() {
        var hideAll = function() {
            hideArticleContextMenu();
            document.querySelectorAll('.tw-article-dropdown').forEach(function(el) {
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
    
    // 额外添加一个针对表格行的鼠标按下事件监听器
    document.addEventListener('mousedown', function(e) {
        if (e.target.closest('button[onclick*="openArticleItemContextMenu"]')) {
            return;
        }
        if (e.target.closest('tr') || e.target.closest('.group')) {
            hideArticleContextMenu();
        }
    }, true);
    document.addEventListener('contextmenu', function(e) {
        // 阻止默认右键菜单
        if (e.target.closest('#article-root')) {
            e.preventDefault();
        }
    });
    
    // 监听文章页面的右键点击
    document.addEventListener('contextmenu', function(e) {
        var articleRoot = e.target.closest('#article-root');
        if (!articleRoot) return;
        
        // 检查是否点击了交互式元素
        var interactiveSelectors = ['button', 'input', 'select', 'textarea', '.fa-ellipsis-vertical', 'label'];
        for (var i = 0; i < interactiveSelectors.length; i++) {
            if (e.target.closest(interactiveSelectors[i])) {
                return;
            }
        }
        
        var form = document.getElementById('article-batch-form');
        var checkedItems = form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked');
        
        // 检查是否点击了单个项目（包括文件夹和文章）
        var item = e.target.closest('tr');
        if (item) {
            // 确保项目包含复选框
            var checkbox = item.querySelector('input[type="checkbox"][name^="selected_"]');
            if (checkbox) {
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
                    showArticleContextMenu(e, 'single', item);
                } else {
                    // 如果当前对象已被选中，检查是否有其他选中项
                    if (checkedItems.length === 1) {
                        showArticleContextMenu(e, 'single', item);
                    } else {
                        showArticleContextMenu(e, 'multiple');
                    }
                }
            } else {
                // 空白处右键
                hideArticleContextMenu();
                showArticleContextMenu(e, 'empty');
            }
        } else {
            // 空白处右键，清除所有选中
            form.querySelectorAll('input[type="checkbox"][name^="selected_"]:checked').forEach(function(cb) {
                cb.checked = false;
                cb.dispatchEvent(new Event('change', { bubbles: true }));
            });
            hideArticleContextMenu();
            showArticleContextMenu(e, 'empty');
        }
    });
    
    // 检查是否可以粘贴
    function canArticlePaste() {
        var clipStr = sessionStorage.getItem('tw_clipboard');
        var clip = clipStr ? JSON.parse(clipStr) : null;
        if (!clip || clip.module !== 'article') return false;
        var isCutSameDir = (clip.action === 'cut' && String(clip.sourceFolderId) === String(window.articlePageState.folder));
        
        // 检查是否尝试将文件夹复制到自身或其子文件夹
        var isSelfOrDescendant = false;
        if (clip.folderIds && clip.folderIds.length > 0 && window.articlePageState.folder !== null) {
            for (var i = 0; i < clip.folderIds.length; i++) {
                var folderId = parseInt(clip.folderIds[i]);
                // 检查是否是同一文件夹
                if (folderId === window.articlePageState.folder) {
                    isSelfOrDescendant = true;
                    break;
                }
                // 检查目标文件夹是否是源文件夹的子文件夹
                if (window.articleIsFolderDescendant(window.articlePageState.folder, folderId)) {
                    isSelfOrDescendant = true;
                    break;
                }
            }
        }
        
        return !isCutSameDir && !isSelfOrDescendant;
    }
    
    // 处理菜单操作
    articleContextMenu.addEventListener('click', function(e) {
        var action = e.target.closest('button').dataset.action;
        
        if (action === 'open') {
            // 打开文件夹或文章
            var link = articleCurrentItem.querySelector('a');
            if (link) {
                link.click();
            }
        } else if (action === 'select') {
            var articleCheckboxForSelect = articleCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
            if (articleCheckboxForSelect) {
                var articleTitleForSelect = articleCurrentItem.querySelector('span.truncate');
                selectHotspotArticle(
                    parseInt(articleCheckboxForSelect.value, 10),
                    articleTitleForSelect ? articleTitleForSelect.textContent.trim() : ''
                );
            }
        } else if (action === 'open-location') {
            var checkbox = articleCurrentItem.querySelector('input[type="checkbox"][name^="selected_"]');
            if (checkbox && checkbox.dataset.parentId !== undefined) {
                var pid = checkbox.dataset.parentId;
                var url = new URL(window.location.href);
                url.searchParams.set('folder', pid);
                url.searchParams.delete('search');
                window.location.href = url.toString();
            }
        } else if (action === 'rename') {
            // 重命名
            var checkbox = articleCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
            if (checkbox) {
                // 文件夹
                var folderName = articleCurrentItem.querySelector('a').textContent.trim();
                renameArticleFolder(parseInt(checkbox.value), folderName);
            } else {
                // 文章
                var articleCheckbox = articleCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                if (articleCheckbox) {
                    var articleTitle = articleCurrentItem.querySelector('span.truncate').textContent.trim();
                    var articleData = null;
                    try {
                        // 尝试从编辑按钮获取完整数据
                        var editBtn = articleCurrentItem.querySelector('button[onclick^="openArticleEditorModal("]');
                        if (editBtn) {
                            var match = editBtn.getAttribute('onclick').match(/openArticleEditorModal\((.*)\)/);
                            if (match && match[1]) {
                                articleData = JSON.parse(match[1]);
                            }
                        }
                    } catch(e) {}
                    
                    if (articleData) {
                        openArticleEditorModal(articleData);
                    } else {
                        openArticleEditorModal({ id: parseInt(articleCheckbox.value), article_title: articleTitle });
                    }
                }
            }
        } else if (action === 'copy') {
            // 复制
            copyArticleItems();
        } else if (action === 'cut') {
            // 剪切
            cutArticleItems();
        } else if (action === 'delete') {
            // 删除
            if (articleCurrentItem) {
                var checkbox = articleCurrentItem.querySelector('input[type="checkbox"][name="selected_folder_ids[]"]');
                if (checkbox) {
                    // 文件夹
                    var folderLinks = articleCurrentItem.querySelectorAll('a');
                    var folderName = folderLinks.length > 1 ? folderLinks[1].textContent.trim() : '';
                    deleteArticleFolder(parseInt(checkbox.value), folderName);
                } else {
                    // 文章
                    var articleCheckbox = articleCurrentItem.querySelector('input[type="checkbox"][name="selected_ids[]"]');
                    if (articleCheckbox) {
                        var articleTitle = articleCurrentItem.querySelector('span.truncate').textContent.trim();
                        deleteArticleSingle(parseInt(articleCheckbox.value), articleTitle);
                    }
                }
            } else {
                // 批量删除
                runArticleBatchDelete();
            }
        } else if (action === 'new-folder') {
            // 新建文件夹
            openArticleFolderModal();
        } else if (action === 'new-article') {
            // 新建文章
            openArticleEditorModal();
        } else if (action === 'paste') {
            // 粘贴
            pasteArticleItems();
            // 粘贴后更新粘贴按钮状态
            setTimeout(updateArticlePasteButton, 100);
        }
        
        hideArticleContextMenu();
    });
    
    // 监听剪贴板变化，更新粘贴按钮和分割线显示
    function updateArticlePasteButton() {
        var pasteButton = articleContextMenuEmpty.querySelector('button[data-action="paste"]');
        var divider = articleContextMenuEmpty.querySelector('.h-px');
        if (pasteButton && divider) {
            if (canArticlePaste()) {
                pasteButton.classList.remove('hidden');
                divider.classList.remove('hidden');
            } else {
                pasteButton.classList.add('hidden');
                divider.classList.add('hidden');
            }
        }
    }
    
    // 初始化时更新粘贴按钮状态
    updateArticlePasteButton();
    
    // 监听剪贴板变化
    window.addEventListener('storage', updateArticlePasteButton);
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
        var interactiveSelectors = ['a', 'button', 'input', 'select', 'textarea', '.fa-ellipsis-vertical', 'label', '[data-no-marquee]'];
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
            if (articleIsHotspotArticlePicker && e.target.name === 'selected_ids[]' && e.target.checked) {
                var form = e.target.closest('#article-batch-form');
                if (form) {
                    form.querySelectorAll('input[name="selected_ids[]"]:checked').forEach(function(cb) {
                        if (cb !== e.target) {
                            cb.checked = false;
                            cb.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }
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
                    card.classList.add('border-primary', 'ring-1', 'ring-primary');
                    card.classList.remove('border-gray-200');
                } else {
                    card.classList.remove('border-primary', 'ring-1', 'ring-primary');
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
            var form = e.target.closest('#article-batch-form');
            if (form && window.syncArticleAllChecker) {
                window.syncArticleAllChecker(form);
            }
            if (form && window.syncArticleBatchButtons) {
                window.syncArticleBatchButtons();
            }
            if (form && window.syncArticlePickerConfirmButton) {
                window.syncArticlePickerConfirmButton();
            }
        }
        if (window.syncArticleClipboardUI) {
            window.syncArticleClipboardUI();
        }
    });
}
</script>
