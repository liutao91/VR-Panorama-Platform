<?php
$currentCategoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$keyword = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$searchType = isset($_GET['type']) && $_GET['type'] === 'creator' ? 'creator' : 'project';
$currentSort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : 'updated';
if (!in_array($currentSort, ['updated', 'newest', 'views'], true)) {
    $currentSort = 'updated';
}
$communityPageSize = 16;

// 获取分类
$stmt = $database->pdo()->query('SELECT * FROM panorama_categories ORDER BY sort_order DESC, id DESC');
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

function buildCategoryParentMap(array $categories): array {
    $map = [];
    foreach ($categories as $c) {
        $id = (int) ($c['id'] ?? 0);
        if ($id <= 0) continue;
        $map[$id] = (int) ($c['parent_id'] ?? 0);
    }
    return $map;
}

function buildCategoryExpandedIds(array $parentMap, int $currentCategoryId): array {
    if ($currentCategoryId <= 0) return [];
    $expanded = [];
    $seen = [];
    $id = $currentCategoryId;
    while ($id > 0 && !isset($seen[$id])) {
        $seen[$id] = true;
        $expanded[$id] = true;
        $id = (int) ($parentMap[$id] ?? 0);
    }
    return $expanded;
}

function buildCategoryTree(array $categories): array {
    $byId = [];
    foreach ($categories as $c) {
        $id = (int) ($c['id'] ?? 0);
        if ($id <= 0) continue;
        $c['children'] = [];
        $byId[$id] = $c;
    }
    $tree = [];
    foreach ($categories as $c) {
        $id = (int) ($c['id'] ?? 0);
        if ($id <= 0 || !isset($byId[$id])) continue;
        $parentId = (int) ($c['parent_id'] ?? 0);
        if ($parentId > 0 && isset($byId[$parentId])) {
            $byId[$parentId]['children'][] = &$byId[$id];
        } else {
            $tree[] = &$byId[$id];
        }
    }
    unset($n);
    return $tree;
}

function renderCategoryChildrenRows(array $nodes, array $expandedIds, int $level = 0): void {
    foreach ($nodes as $node) {
        $children = $node['children'] ?? [];
        if (empty($children)) continue;
        $nodeId = (int) ($node['id'] ?? 0);
        $isExpanded = $nodeId > 0 && isset($expandedIds[$nodeId]);
        echo '<div class="mt-3 '.($isExpanded ? '' : 'hidden').'" data-category-children-of="'.$nodeId.'">';
        echo '<div class="flex flex-wrap items-center gap-3">';
        if ($nodeId > 0 && count($children) > 0) {
            $isActiveAll = ((int) ($GLOBALS['currentCategoryId'] ?? 0) === $nodeId);
            $btnClassAll = $isActiveAll ? 'bg-gray-900 text-white shadow-md border border-transparent' : 'bg-white border border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900';
            echo '<button type="button" data-category-id="'.$nodeId.'" data-category-all="1" class="cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 '.$btnClassAll.'"><i class="fa-solid fa-list-ul mr-1.5 text-xs"></i>全部子分类</button>';
        }
        foreach ($children as $child) {
            $childId = (int) ($child['id'] ?? 0);
            $isActive = isset($GLOBALS['categoryActiveChainIds'][$childId]);
            $btnClass = $isActive ? 'bg-gray-900 text-white shadow-md border border-transparent' : 'bg-white border border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900';
            echo '<button type="button" data-category-id="'.$childId.'" class="cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 '.$btnClass.'">'.htmlspecialchars((string) ($child['name'] ?? ''), ENT_QUOTES, 'UTF-8').'</button>';
        }
        echo '</div>';
        renderCategoryChildrenRows($children, $expandedIds, $level + 1);
        echo '</div>';
    }
}

function buildHomeProjectOrderBy(string $sort): string {
    if ($sort === 'newest') {
        return 'mf.created_at DESC, pp.id DESC';
    }
    if ($sort === 'views') {
        return 'pp.view_count DESC, pp.updated_at DESC, pp.id DESC';
    }
    return 'pp.updated_at DESC, pp.id DESC';
}

$categoryParentMap = buildCategoryParentMap($categories);
$categoryExpandedIds = buildCategoryExpandedIds($categoryParentMap, $currentCategoryId);
$categoryActiveChainIds = $categoryExpandedIds;
$categoryTree = buildCategoryTree($categories);

$catProjStmt = $database->pdo()->query("
    SELECT pp.category_id
    FROM panorama_projects pp
    JOIN media_files mf ON pp.file_id = mf.id
    WHERE pp.community_visible = 1
      AND COALESCE(pp.share_access_mode, 'allow') = 'allow'
      AND mf.deleted_at IS NULL
      AND pp.category_id IS NOT NULL
      AND pp.category_id > 0
    GROUP BY pp.category_id
");
$categoriesWithProjects = [];
while ($row = $catProjStmt->fetch(PDO::FETCH_ASSOC)) {
    $categoriesWithProjects[(int)$row['category_id']] = true;
}

$pruneCategoryTree = function(array $nodes) use (&$pruneCategoryTree, $categoriesWithProjects) {
    $result = [];
    foreach ($nodes as $node) {
        $node['children'] = !empty($node['children']) ? $pruneCategoryTree($node['children']) : [];
        $hasDirectProjects = isset($categoriesWithProjects[(int)$node['id']]);
        $hasChildProjects = !empty($node['children']);
        if ($hasDirectProjects || $hasChildProjects) {
            $result[] = $node;
        }
    }
    return $result;
};
$categoryTree = $pruneCategoryTree($categoryTree);

// 确保表和字段已经创建，特别是新增的 view_count
$contentService->ensureTables();

// 获取开启社区展示的项目
$query = "
    SELECT pp.id, pp.file_id AS project_id, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb, 
           pp.user_id, u.username, u.avatar, pp.community_visible, pp.view_count, mf.created_at, pp.updated_at, pp.public_token
    FROM panorama_projects pp
    JOIN media_files mf ON pp.file_id = mf.id
    JOIN users u ON pp.user_id = u.id
    WHERE pp.community_visible = 1
      AND COALESCE(pp.share_access_mode, 'allow') = 'allow'
      AND mf.deleted_at IS NULL
";
$params = [];
if ($currentCategoryId > 0) {
    $query .= " AND pp.category_id = ?";
    $params[] = $currentCategoryId;
}
if ($keyword !== '') {
    if ($searchType === 'creator') {
        $query .= " AND u.username LIKE ?";
    } else {
        $query .= " AND mf.file_name LIKE ?";
    }
    $params[] = '%' . $keyword . '%';
}
$query .= " ORDER BY " . buildHomeProjectOrderBy($currentSort) . " LIMIT " . ($communityPageSize + 1);

$stmt = $database->pdo()->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
$hasMoreProjects = count($projects) > $communityPageSize;
if ($hasMoreProjects) {
    $projects = array_slice($projects, 0, $communityPageSize);
}
?>

<div class="w-full bg-white">
    <!-- 社区专属 Banner -->
    <div class="w-full relative bg-[#0F172A] text-white overflow-hidden mb-10 shadow-xl" style="min-height: 220px;">
        <div class="absolute inset-0 bg-[#0F172A] isolate">
            <!-- 渐变底色 -->
            <div class="absolute inset-0 bg-gradient-to-r from-blue-600/20 via-[#0F172A] to-purple-600/20"></div>
            <!-- 高级纹理背景 -->
            <div class="absolute inset-0 bg-[url('/assets/images/banner_community.jpg')] bg-cover bg-center opacity-30 mix-blend-overlay"></div>
            <!-- 底部渐变过渡 -->
            <div class="absolute inset-0 bg-gradient-to-t from-white via-white/5 to-transparent opacity-10"></div>
            <!-- 装饰性光晕 -->
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary/30 rounded-full blur-3xl opacity-60 pointer-events-none transform-gpu"></div>
            <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-purple-500/20 rounded-full blur-3xl opacity-60 pointer-events-none transform-gpu"></div>
        </div>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full flex flex-col justify-center min-h-[220px] py-10 z-10">
            <div class="max-w-4xl">
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white drop-shadow-sm leading-tight mb-4">
                    探索令人惊叹的<span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 to-purple-400 ml-2">沉浸式视界</span>
                </h1>
                <p class="text-gray-300 text-sm sm:text-base font-light tracking-wide max-w-4xl leading-relaxed">
                    在这里汇聚了众多优质的全景漫游作品。漫步于虚拟的现实之间，发现每一个独特视角的精彩故事。
                </p>
            </div>
        </div>
    </div>

    <div id="projects-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-[40px] pt-8">
        <div id="home-category-section" class="scroll-mt-6"></div>

        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between border-b border-gray-100 pb-4">
            <div>
                <div class="text-[10px] font-bold tracking-[0.2em] text-primary uppercase mb-2">Explore</div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">探索作品</h2>
                <p class="mt-2 text-sm text-gray-500 font-medium" id="home-list-summary">按当前筛选展示社区中可公开访问的精选作品。</p>
            </div>
            <div class="inline-flex items-center gap-2 flex-wrap" id="home-sort-nav">
                <?php
                $sortOptions = [
                    'updated' => '最近更新',
                    'newest' => '最新发布',
                    'views' => '最多浏览',
                ];
                foreach ($sortOptions as $sortKey => $sortLabel):
                    $sortActive = $currentSort === $sortKey;
                ?>
                <button
                    type="button"
                    data-sort="<?php echo htmlspecialchars($sortKey, ENT_QUOTES, 'UTF-8'); ?>"
                    aria-pressed="<?php echo $sortActive ? 'true' : 'false'; ?>"
                    class="cursor-pointer inline-flex h-10 items-center justify-center rounded-full border px-5 text-sm font-semibold transition-all duration-300 <?php echo $sortActive ? 'border-gray-900 bg-gray-900 text-white shadow-md' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900'; ?>"
                >
                    <?php echo htmlspecialchars($sortLabel, ENT_QUOTES, 'UTF-8'); ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($categories)): ?>
        <!-- 分类导航 -->
        <div class="mb-10 relative" id="home-category-nav">
            <div id="home-category-section" class="absolute -top-[95px]"></div>
            <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" data-category-id="0" 
               class="cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 <?php echo $currentCategoryId === 0 ? 'bg-gray-900 text-white shadow-md border border-transparent' : 'bg-white border border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900'; ?>">
                <i class="fa-solid fa-layer-group mr-1.5 text-xs"></i>全部分类
            </button>
            <?php foreach ($categoryTree as $category): ?>
                <button type="button" data-category-id="<?php echo (int)$category['id']; ?>" 
                   class="cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 <?php echo isset($categoryActiveChainIds[(int) $category['id']]) ? 'bg-gray-900 text-white shadow-md border border-transparent' : 'bg-white border border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900'; ?>">
                    <?php echo htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>
            </div>
            <?php renderCategoryChildrenRows($categoryTree, $categoryExpandedIds, 0); ?>
        </div>
        <?php endif; ?>

        <!-- 全景项目网格 -->
        <div id="home-projects-container">
            <?php if (empty($projects)): ?>
                <div class="text-center py-24 bg-gray-50/50 rounded-3xl border border-gray-100 border-dashed" id="home-empty-state">
                    <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-5 shadow-sm border border-gray-100 text-gray-400">
                        <i class="fa-solid fa-box-open text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">暂无相关作品</h3>
                    <p class="mt-2 text-sm text-gray-500 font-medium">没有找到匹配当前条件的作品</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4" id="home-projects-grid">
                    <?php foreach ($projects as $project): ?>
                        <?php 
                        // 生成查看链接
                        $viewUrl = isset($buildPanoramaPermalink) && is_callable($buildPanoramaPermalink)
                            ? $buildPanoramaPermalink((int) $project['project_id'])
                            : ($routeUrl('/workbench') . (strpos($routeUrl('/workbench'), '?') === false ? '?' : '&') . 'wb=panorama-view&project_id=' . (int)$project['project_id']);
                    ?>
                        <a href="<?php echo htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="group flex flex-col bg-white rounded-3xl shadow-[0_2px_10px_-3px_rgba(6,81,237,0.05)] border border-gray-100 overflow-hidden hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition-all duration-300 hover:-translate-y-1">
                            <!-- 缩略图区域 -->
                            <div class="relative w-full aspect-[4/3] overflow-hidden bg-gray-100">
                                <?php if (!empty($project['project_cover_thumb'])): ?>
                                    <img src="<?php echo htmlspecialchars($project['project_cover_thumb'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($project['project_name'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-300 group-hover:scale-105 transition-transform duration-500">
                                        <i class="fa-solid fa-image text-4xl"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- 遮罩层，用于显示播放图标 -->
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors duration-300"></div>
                                    <div class="relative w-12 h-12 bg-white/30 backdrop-blur-md rounded-full flex items-center justify-center text-white shadow-lg transform scale-0 group-hover:scale-100 transition-transform duration-300 origin-center">
                                        <i class="fa-solid fa-play text-xl ml-1"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 底部信息区域 -->
                            <div class="p-2.5 sm:p-3 flex flex-col flex-1">
                                <h3 class="text-sm font-bold text-gray-900 line-clamp-2 mb-2 group-hover:text-primary transition-colors leading-snug">
                                    <?php echo htmlspecialchars($project['project_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                
                                <div class="flex items-center justify-between mt-auto">
                                    <!-- 用户信息 -->
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div class="w-6 h-6 rounded-full overflow-hidden bg-gray-100 flex-shrink-0 border border-gray-200">
                                            <?php if (!empty($project['avatar'])): ?>
                                                <img src="<?php echo htmlspecialchars($project['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="avatar" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center bg-primary text-white text-[10px]">
                                                    <i class="fa-solid fa-user"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-xs font-medium text-gray-600 truncate">
                                            <?php echo htmlspecialchars($project['username'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                    
                                    <!-- 浏览量 -->
                                    <div class="flex items-center gap-1.5 text-xs text-gray-400 flex-shrink-0">
                                        <i class="fa-regular fa-eye"></i>
                                        <span><?php echo number_format((int)$project['view_count']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const categoryNav = document.getElementById('home-category-nav');
    const sortNav = document.getElementById('home-sort-nav');
    const projectsContainer = document.getElementById('home-projects-container');
    const searchCategoryInput = document.getElementById('search-category-input');
    const searchKeywordInput = document.getElementById('search-keyword-input');
    const searchTypeNav = document.getElementById('search-type-nav');
    const searchTypeInput = document.getElementById('search-type-input');
    const searchHistorySection = document.getElementById('search-history-section');
    const searchHistoryList = document.getElementById('search-history-list');
    const searchHistoryClear = document.getElementById('search-history-clear');
    const searchHistoryKey = 'vr_search_history_v1';
    
    const buttons = categoryNav ? categoryNav.querySelectorAll('button[data-category-id]') : [];
    const sortButtons = sortNav ? sortNav.querySelectorAll('button[data-sort]') : [];
    const categoryParentMap = <?php echo json_encode($categoryParentMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const homeRouteUrl = <?php echo json_encode($routeUrl('/community'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const panoramaPermalinkMode = <?php echo json_encode($panoramaPermalinkMode ?? 'query', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const panoramaPermalinkBaseScript = <?php echo json_encode($baseScript ?? '/index.php', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const panoramaPermalinkBaseDir = <?php echo json_encode($panoramaBaseDir ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const panoramaPermalinkRewritePrefix = '/vr';
    function buildPanoramaRewriteBasePath() {
        const baseDir = panoramaPermalinkBaseDir ? String(panoramaPermalinkBaseDir).replace(/\/$/, '') : '';
        const rewritePrefix = String(panoramaPermalinkRewritePrefix).replace(/\/$/, '');
        if (baseDir && baseDir === rewritePrefix) {
            return baseDir || rewritePrefix;
        }
        return (baseDir || '') + rewritePrefix;
    }
    const pageSize = <?php echo (int) $communityPageSize; ?>;
    const state = {
        categoryId: <?php echo (int) $currentCategoryId; ?>,
        sort: <?php echo json_encode($currentSort, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        page: 1,
        hasMore: <?php echo isset($hasMoreProjects) && $hasMoreProjects ? 'true' : 'false'; ?>,
        loading: false
    };

    function updateCategoryTreeExpansion(activeId) {
        if (!categoryNav) return;
        const allRows = categoryNav.querySelectorAll('[data-category-children-of]');
        const id = parseInt(activeId, 10);
        
        const rowsToShow = new Set();
        if (id > 0) {
            const seen = new Set();
            let cur = id;
            while (cur > 0 && !seen.has(cur)) {
                seen.add(cur);
                rowsToShow.add(cur);
                cur = parseInt(categoryParentMap[cur] || 0, 10);
            }
        }
        
        allRows.forEach(row => {
            const rowId = parseInt(row.getAttribute('data-category-children-of') || '0', 10);
            if (rowsToShow.has(rowId)) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });
    }
 
    updateCategoryTreeExpansion(String(state.categoryId));
    
    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
             .replace(/&/g, "&amp;")
             .replace(/</g, "&lt;")
             .replace(/>/g, "&gt;")
             .replace(/"/g, "&quot;")
             .replace(/'/g, "&#039;");
    }
    
    function formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
    function buildPanoramaViewUrl(projectId, publicToken) {
        const numericProjectId = parseInt(projectId, 10) || 0;
        const token = String(publicToken || '').trim();
        if (!token) return panoramaPermalinkBaseScript + '?project_id=' + encodeURIComponent(String(numericProjectId));
        if (panoramaPermalinkMode === 'rewrite') {
            const prefix = buildPanoramaRewriteBasePath();
            return prefix + '/' + encodeURIComponent(token);
        }
        return panoramaPermalinkBaseScript + '?id=' + encodeURIComponent(token);
    }

    function getSortLabel(sortKey) {
        if (sortKey === 'newest') return '最新发布';
        if (sortKey === 'views') return '最多浏览';
        return '最近更新';
    }

    function updateListSummary(count) {
        const summaryEl = document.getElementById('home-list-summary');
        if (!summaryEl) return;
        const loadedCount = Number.isFinite(Number(count)) ? Number(count) : 0;
        let txt = '当前按「' + getSortLabel(state.sort) + '」排序，已展示 ' + formatNumber(loadedCount) + ' 个作品。';
        if (searchKeywordInput && searchKeywordInput.value.trim() !== '') {
            txt = '正在搜索“' + escapeHtml(searchKeywordInput.value.trim()) + '”的' + (searchTypeInput && searchTypeInput.value === 'creator' ? '创作者' : '作品') + '，' + txt;
        }
        summaryEl.textContent = txt;
    }

    function renderSkeletonGrid() {
        if (!projectsContainer) return;
        let html = '<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4" id="home-projects-grid">';
        for (let i = 0; i < pageSize; i++) {
            html += `
                <div class="bg-white rounded-3xl shadow-[0_2px_10px_-3px_rgba(6,81,237,0.05)] border border-gray-100 overflow-hidden animate-pulse">
                    <div class="aspect-[4/3] bg-gray-200"></div>
                    <div class="p-2.5 sm:p-3">
                        <div class="h-4 rounded bg-gray-200 mb-2"></div>
                        <div class="flex items-center justify-between mt-auto">
                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                <div class="w-6 h-6 rounded-full bg-gray-200"></div>
                                <div class="h-3 rounded bg-gray-200 flex-1"></div>
                            </div>
                            <div class="w-10 h-3 rounded bg-gray-200"></div>
                        </div>
                    </div>
                </div>
            `;
        }
        html += '</div>';
        projectsContainer.innerHTML = html;
    }

    function getGridElement() {
        return document.getElementById('home-projects-grid');
    }

    function getLoadMoreWrap() {
        return document.getElementById('home-load-more-wrap');
    }

    function getLoadMoreBtn() {
        return document.getElementById('home-load-more-btn');
    }

    function updateLoadMoreVisibility() {
        const loadMoreWrap = getLoadMoreWrap();
        const loadMoreBtn = getLoadMoreBtn();
        if (!loadMoreWrap) return;
        loadMoreWrap.classList.toggle('hidden', !state.hasMore);
        if (loadMoreBtn) {
            loadMoreBtn.disabled = state.loading;
            loadMoreBtn.classList.toggle('opacity-60', state.loading);
            loadMoreBtn.classList.toggle('cursor-not-allowed', state.loading);
        }
    }

    function buildProjectCard(project) {
        const viewUrl = buildPanoramaViewUrl(project.project_id, project.public_token);
        const thumbHtml = project.project_cover_thumb
            ? `<img src="${escapeHtml(project.project_cover_thumb)}" alt="${escapeHtml(project.project_name)}" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">`
            : `<div class="w-full h-full flex items-center justify-center text-gray-300 group-hover:scale-105 transition-transform duration-500"><i class="fa-solid fa-image text-4xl"></i></div>`;
        const avatarHtml = project.avatar
            ? `<img src="${escapeHtml(project.avatar)}" alt="avatar" loading="lazy" decoding="async" class="w-full h-full object-cover">`
            : `<div class="w-full h-full flex items-center justify-center bg-primary text-white text-[10px]"><i class="fa-solid fa-user"></i></div>`;
        return `
            <a href="${escapeHtml(viewUrl)}" target="_blank" rel="noopener noreferrer" title="${escapeHtml(project.project_name)}" class="group flex flex-col bg-white rounded-3xl shadow-[0_2px_10px_-3px_rgba(6,81,237,0.05)] border border-gray-100 overflow-hidden hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition-all duration-300 hover:-translate-y-1">
                <div class="relative w-full aspect-[4/3] overflow-hidden bg-gray-100">
                    ${thumbHtml}
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors duration-300"></div>
                        <div class="relative w-12 h-12 bg-white/30 backdrop-blur-md rounded-full flex items-center justify-center text-white shadow-lg transform scale-0 group-hover:scale-100 transition-transform duration-300 origin-center">
                            <i class="fa-solid fa-play text-xl ml-1"></i>
                        </div>
                    </div>
                </div>
                <div class="p-2.5 sm:p-3 flex flex-col flex-1">
                    <h3 class="text-sm font-bold text-gray-900 line-clamp-2 mb-2 group-hover:text-primary transition-colors leading-snug">
                        ${escapeHtml(project.project_name)}
                    </h3>
                    <div class="flex items-center justify-between mt-auto">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-full overflow-hidden bg-gray-100 flex-shrink-0 border border-gray-200">
                                ${avatarHtml}
                            </div>
                            <span class="text-xs font-medium text-gray-600 truncate">
                                ${escapeHtml(project.username)}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs text-gray-400 flex-shrink-0">
                            <i class="fa-regular fa-eye"></i>
                            <span>${formatNumber(project.view_count)}</span>
                        </div>
                    </div>
                </div>
            </a>
        `;
    }

    function renderProjects(projects, append) {
        if (!projectsContainer) return;
        if (!projects.length && !append) {
            updateListSummary(0);
            projectsContainer.innerHTML = `
                <div class="text-center py-24 bg-gray-50/50 rounded-3xl border border-gray-100 border-dashed" id="home-empty-state">
                    <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-5 shadow-sm border border-gray-100 text-gray-400">
                        <i class="fa-solid fa-box-open text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">无匹配作品</h3>
                    <p class="mt-2 text-sm text-gray-500 font-medium">没有找到匹配当前条件的作品</p>
                </div>
            `;
            const loadMoreWrap = getLoadMoreWrap();
            if (loadMoreWrap) loadMoreWrap.classList.add('hidden');
            return;
        }

        let grid = getGridElement();
        if (!append || !grid) {
            projectsContainer.innerHTML = `
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4 transition-opacity duration-300 opacity-0" id="home-projects-grid"></div>
                <div class="mt-10 flex justify-center" id="home-load-more-wrap">
                    <button type="button" id="home-load-more-btn" class="cursor-pointer inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-white border border-gray-200 text-gray-700 font-medium hover:border-gray-300 hover:bg-gray-50 transition-all shadow-sm">
                        <span>查看更多</span>
                        <i class="fa-solid fa-arrow-down text-sm"></i>
                    </button>
                </div>
            `;
            grid = getGridElement();
            bindLoadMoreButton();
        }
        grid.insertAdjacentHTML('beforeend', projects.map(buildProjectCard).join(''));
        
        // 如果是新加载的网格，执行淡入动画
        if (!append) {
            // 确保 DOM 已经渲染，再移除 opacity-0
            setTimeout(() => {
                if (grid) {
                    grid.classList.remove('opacity-0');
                    grid.classList.add('opacity-100');
                }
            }, 10);
        }
        
        const currentCount = (state.page - 1) * pageSize + projects.length;
        updateListSummary(currentCount);
        
        updateLoadMoreVisibility();
    }

    function updateCategoryButtons() {
        const activeIds = new Set();
        const id = parseInt(state.categoryId || 0, 10);
        if (id > 0) {
            const seen = new Set();
            let cur = id;
            while (cur > 0 && !seen.has(cur)) {
                seen.add(cur);
                activeIds.add(cur);
                cur = parseInt(categoryParentMap[cur] || 0, 10);
            }
        }
        buttons.forEach(btn => {
            const btnId = parseInt(btn.getAttribute('data-category-id') || '0', 10);
            const isAllBtn = btn.getAttribute('data-category-all') === '1';
            const isActive = btnId === 0
                ? id === 0
                : (isAllBtn ? (btnId === id) : activeIds.has(btnId));
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            btn.className = isActive
                ? 'cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 bg-gray-900 text-white shadow-md border border-transparent'
                : 'cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 bg-white border border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900';
        });
        updateCategoryTreeExpansion(String(id));
    }

    function updateSortButtons() {
        sortButtons.forEach(btn => {
            const isActive = btn.getAttribute('data-sort') === state.sort;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            btn.className = isActive
                ? 'cursor-pointer inline-flex h-10 items-center justify-center rounded-full border px-5 text-sm font-semibold transition-all duration-300 border-gray-900 bg-gray-900 text-white shadow-md'
                : 'cursor-pointer inline-flex h-10 items-center justify-center rounded-full border px-5 text-sm font-semibold transition-all duration-300 border-gray-200 bg-white text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900';
        });
    }

    function updatePageUrl() {
        const newUrl = new URL(window.location.href);
        if (state.categoryId > 0) {
            newUrl.searchParams.set('category', String(state.categoryId));
        } else {
            newUrl.searchParams.delete('category');
        }
        if (state.sort !== 'updated') {
            newUrl.searchParams.set('sort', state.sort);
        } else {
            newUrl.searchParams.delete('sort');
        }
        
        const keyword = searchKeywordInput ? searchKeywordInput.value.trim() : '';
        const searchType = searchTypeInput ? searchTypeInput.value : 'project';
        
        if (keyword) {
            newUrl.searchParams.set('q', keyword);
        } else {
            newUrl.searchParams.delete('q');
        }
        if (searchType !== 'project') {
            newUrl.searchParams.set('type', searchType);
        } else {
            newUrl.searchParams.delete('type');
        }

        window.history.replaceState({}, '', newUrl.toString());
    }

    function fetchProjects(options) {
        const opts = options || {};
        if (state.loading) return;
        
        // 立即更新 UI 状态，避免延迟造成的抽动感
        if (!opts.append) {
            updateCategoryButtons();
            updateSortButtons();
            updatePageUrl();
        }
        
        state.loading = true;
        const loadMoreBtn = getLoadMoreBtn();
        if (loadMoreBtn && opts.append) {
            loadMoreBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>加载中...</span>';
        } else {
            const summaryEl = document.getElementById('home-list-summary');
            if (summaryEl) {
                summaryEl.textContent = '正在努力加载...';
            }
            // 切换分类时不直接清空并渲染 Skeleton（防止闪现空白骨架屏），而是让当前网格进入半透明加载态
            const grid = getGridElement();
            if (grid) {
                // 强制应用半透明过渡
                grid.style.transition = 'opacity 0.2s ease-out';
                grid.style.opacity = '0.3';
                grid.style.pointerEvents = 'none';
            }
        }
        updateLoadMoreVisibility();

        const sep = homeRouteUrl.indexOf('?') === -1 ? '?' : '&';
        const keyword = searchKeywordInput ? searchKeywordInput.value.trim() : '';
        const searchType = searchTypeInput ? searchTypeInput.value : 'project';
        
        const url = homeRouteUrl + sep + 'action=fetch_projects&category=' + encodeURIComponent(String(state.categoryId)) + '&sort=' + encodeURIComponent(state.sort) + '&page=' + encodeURIComponent(String(state.page)) + '&page_size=' + encodeURIComponent(String(pageSize)) + '&q=' + encodeURIComponent(keyword) + '&type=' + encodeURIComponent(searchType);

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(response => response.json())
            .then(res => {
                if (!res.success) {
                    throw new Error(res.message || '获取数据失败');
                }
                const projects = Array.isArray(res.data) ? res.data : [];
                const pagination = res.pagination || {};
                state.hasMore = !!pagination.has_more;
                renderProjects(projects, !!opts.append);
            })
            .catch(err => {
                console.error('AJAX 请求失败:', err);
                if (opts.append && state.page > 1) {
                    state.page -= 1;
                }
                if (!opts.append && projectsContainer) {
                    projectsContainer.innerHTML = `
                        <div class="text-center py-24 bg-red-50/50 rounded-3xl border border-red-100 border-dashed">
                            <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-5 shadow-sm border border-red-100 text-red-400">
                                <i class="fa-solid fa-circle-exclamation text-3xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">加载失败</h3>
                            <p class="mt-2 text-sm text-gray-500 font-medium">请稍后再试，或切换分类重新加载</p>
                        </div>
                    `;
                }
            })
            .finally(() => {
                state.loading = false;
                const latestLoadMoreBtn = getLoadMoreBtn();
                if (latestLoadMoreBtn) {
                    latestLoadMoreBtn.innerHTML = '<span>查看更多</span><i class="fa-solid fa-arrow-down text-sm"></i>';
                }
                updateLoadMoreVisibility();
            });
    }

    buttons.forEach(button => {
        button.addEventListener('click', function() {
            const nextCategoryId = parseInt(this.getAttribute('data-category-id') || '0', 10);
            if (nextCategoryId === state.categoryId && state.page === 1) {
                return;
            }
            state.categoryId = nextCategoryId;
            state.page = 1;
            fetchProjects({ append: false });
        });
    });

    sortButtons.forEach(button => {
        button.addEventListener('click', function() {
            const nextSort = String(this.getAttribute('data-sort') || 'updated');
            if (nextSort === state.sort) {
                return;
            }
            state.sort = nextSort;
            state.page = 1;
            fetchProjects({ append: false });
        });
    });

    function bindLoadMoreButton() {
        const loadMoreBtn = getLoadMoreBtn();
        if (loadMoreBtn && !loadMoreBtn.dataset.bound) {
            loadMoreBtn.dataset.bound = 'true';
            loadMoreBtn.addEventListener('click', function() {
                if (state.loading || !state.hasMore) return;
                state.page += 1;
                fetchProjects({ append: true });
            });
        }
    }

    // 搜索逻辑
    if (searchTypeNav && searchTypeInput) {
        const typeButtons = searchTypeNav.querySelectorAll('button[data-search-type]');
        const typePill = document.getElementById('search-type-pill');
        const typeIndicator = document.getElementById('search-type-indicator');

        function positionTypeIndicator() {
            if (!typePill || !typeIndicator) return;
            const currentType = searchTypeInput.value || 'project';
            const activeBtn = searchTypeNav.querySelector('button[data-search-type="' + currentType + '"]');
            if (!activeBtn) return;
            const pillRect = typePill.getBoundingClientRect();
            const btnRect = activeBtn.getBoundingClientRect();
            const dx = btnRect.left - pillRect.left;
            typeIndicator.style.width = btnRect.width + 'px';
            typeIndicator.style.transform = 'translateX(' + dx + 'px)';
            typeIndicator.classList.remove('opacity-0');
        }

        positionTypeIndicator();
        window.addEventListener('resize', () => requestAnimationFrame(positionTypeIndicator));

        typeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const type = this.getAttribute('data-search-type');
                searchTypeInput.value = type;
                
                typeButtons.forEach(btn => {
                    if (btn === this) {
                        btn.className = 'cursor-pointer relative z-10 inline-flex items-center justify-center px-6 py-2 rounded-full text-sm font-semibold transition-colors duration-300 text-white focus:outline-none';
                    } else {
                        btn.className = 'cursor-pointer relative z-10 inline-flex items-center justify-center px-6 py-2 rounded-full text-sm font-semibold transition-colors duration-300 text-gray-300 hover:bg-white/10 hover:text-white focus:outline-none';
                    }
                });

                positionTypeIndicator();
                state.page = 1;
                fetchProjects();
            });
        });
    }

    const searchForm = document.getElementById('search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const term = searchKeywordInput ? searchKeywordInput.value.trim() : '';
            if (term !== '') {
                addSearchHistory(term);
                renderSearchHistory();
            }
            state.page = 1;
            fetchProjects();
        });
    }

    function loadSearchHistory() {
        if (!searchHistoryKey) return [];
        try {
            const raw = localStorage.getItem(searchHistoryKey);
            if (!raw) return [];
            const data = JSON.parse(raw);
            if (!Array.isArray(data)) return [];
            return data.filter(v => typeof v === 'string').map(v => v.trim()).filter(v => v !== '');
        } catch (_) {
            return [];
        }
    }

    function saveSearchHistory(items) {
        try {
            localStorage.setItem(searchHistoryKey, JSON.stringify(items || []));
        } catch (_) {}
    }

    function addSearchHistory(term) {
        const t = (term || '').toString().trim();
        if (t === '') return;
        const items = loadSearchHistory();
        const tLower = t.toLowerCase();
        const next = [t, ...items.filter(x => x.toLowerCase() !== tLower)].slice(0, 10);
        saveSearchHistory(next);
    }

    function removeSearchHistory(term) {
        const t = (term || '').toString().trim().toLowerCase();
        const items = loadSearchHistory();
        const next = items.filter(x => x.toLowerCase() !== t);
        saveSearchHistory(next);
    }

    function clearSearchHistory() {
        saveSearchHistory([]);
    }

    function renderSearchHistory() {
        if (!searchHistorySection || !searchHistoryList) return;
        const items = loadSearchHistory();
        if (items.length === 0) {
            searchHistorySection.style.display = 'none';
            searchHistoryList.innerHTML = '';
            return;
        }
        searchHistorySection.style.display = 'block';
        searchHistoryList.innerHTML = '';
        items.forEach(term => {
            const wrap = document.createElement('div');
            wrap.className = 'group cursor-pointer inline-flex items-center rounded-full bg-white border border-gray-200 overflow-hidden transition-colors hover:bg-gray-50';
            
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cursor-pointer pl-3 pr-1 py-1.5 text-sm text-gray-700 hover:text-gray-900 transition-colors bg-transparent';
            btn.textContent = term;
            btn.addEventListener('click', function() {
                if (searchKeywordInput) searchKeywordInput.value = term;
                addSearchHistory(term);
                renderSearchHistory();
                state.page = 1;
                fetchProjects();
            });
            
            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'cursor-pointer pl-1 pr-2 py-1.5 text-xs text-gray-400 hover:text-gray-700 transition-colors bg-transparent';
            del.setAttribute('aria-label', '删除');
            del.innerHTML = '<i class="fa-solid fa-xmark"></i>';
            del.addEventListener('click', function(e) {
                e.stopPropagation();
                removeSearchHistory(term);
                renderSearchHistory();
            });
            
            wrap.appendChild(btn);
            wrap.appendChild(del);
            searchHistoryList.appendChild(wrap);
        });
    }

    if (searchHistoryClear) {
        searchHistoryClear.addEventListener('click', function() {
            clearSearchHistory();
            renderSearchHistory();
        });
    }

    const initialTerm = searchKeywordInput ? searchKeywordInput.value.trim() : '';
    if (initialTerm !== '') {
        addSearchHistory(initialTerm);
    }
    renderSearchHistory();

    bindLoadMoreButton();
    updateCategoryButtons();
    updateSortButtons();
    updateListSummary(<?php echo count($projects); ?>);
    updateLoadMoreVisibility();
});
</script>
