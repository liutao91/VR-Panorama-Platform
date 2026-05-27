<?php
$currentCategoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$keyword = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$searchType = isset($_GET['type']) && $_GET['type'] === 'creator' ? 'creator' : 'project';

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
           pp.user_id, u.username, u.avatar, pp.community_visible, pp.view_count, pp.public_token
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
$query .= " ORDER BY mf.created_at DESC LIMIT 60";

$stmt = $database->pdo()->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>

<div class="w-full bg-white">
    <!-- 搜索头区域 (Banner) -->
    <div class="w-full relative bg-[#0B0F19] text-white overflow-hidden mb-8 shadow-2xl" style="height: 380px;">
        <div class="absolute inset-0 bg-[#0B0F19] isolate">
            <div class="absolute inset-0 bg-gradient-to-br from-primary/30 via-[#0B0F19] to-gray-900"></div>
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(59,130,246,0.15),transparent_40%),radial-gradient(circle_at_bottom_left,rgba(14,165,233,0.15),transparent_40%)]"></div>
            <div class="absolute inset-0 bg-[url('/assets/images/banner_search.jpg')] bg-cover bg-center opacity-20 mix-blend-overlay"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0B0F19] via-transparent to-transparent"></div>
        </div>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full flex flex-col justify-center items-center">
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-4 text-center text-white drop-shadow-sm">探索<span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 to-cyan-300">全景视界</span></h1>
            <p class="text-gray-300 text-center mb-10 text-lg font-light tracking-wide">发现并分享优秀的沉浸式全景漫游作品</p>
            
            <!-- 搜索类型导航 -->
            <div class="inline-flex items-center justify-center mb-6 relative z-20 transform-gpu" id="search-type-nav">
                <div class="relative inline-flex items-center gap-1 p-1 rounded-full bg-white/5 backdrop-blur-md border border-white/10 shadow-sm overflow-hidden" id="search-type-pill">
                    <span id="search-type-indicator" class="pointer-events-none absolute inset-y-1 left-0 rounded-full bg-primary shadow-[0_0_15px_rgba(59,130,246,0.5)] transition-[transform,opacity] duration-300 ease-out transform-gpu opacity-0" style="width: 0;"></span>
                    <button type="button" data-search-type="project" 
                       class="cursor-pointer relative z-10 inline-flex items-center justify-center px-6 py-2 rounded-full text-sm font-semibold transition-colors duration-300 <?php echo $searchType === 'project' ? 'text-white focus:outline-none' : 'text-gray-300 hover:bg-white/10 hover:text-white focus:outline-none'; ?>">
                        <i class="fa-solid fa-image mr-1.5"></i>作品
                    </button>
                    <button type="button" data-search-type="creator" 
                       class="cursor-pointer relative z-10 inline-flex items-center justify-center px-6 py-2 rounded-full text-sm font-semibold transition-colors duration-300 <?php echo $searchType === 'creator' ? 'text-white focus:outline-none' : 'text-gray-300 hover:bg-white/10 hover:text-white focus:outline-none'; ?>">
                        <i class="fa-solid fa-users mr-1.5"></i>创作者
                    </button>
                </div>
            </div>

            <form action="<?php echo htmlspecialchars($routeUrl('/search'), ENT_QUOTES, 'UTF-8'); ?>" method="GET" class="relative w-full max-w-3xl mx-auto z-10 transform-gpu" id="search-form">
                <?php if (strpos($routeUrl('/search'), '?') !== false): ?>
                    <?php
                        $urlParts = parse_url($routeUrl('/search'));
                        if (isset($urlParts['query'])) {
                            parse_str($urlParts['query'], $queryParams);
                            foreach ($queryParams as $k => $v) {
                                if ($k !== 'q' && $k !== 'category') {
                                    echo '<input type="hidden" name="'.htmlspecialchars($k, ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8').'">';
                                }
                            }
                        }
                    ?>
                <?php endif; ?>
                <input type="hidden" name="category" value="<?php echo $currentCategoryId; ?>" id="search-category-input">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($searchType, ENT_QUOTES, 'UTF-8'); ?>" id="search-type-input">
                
                <div class="relative flex items-center group">
                    <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none text-gray-400 group-focus-within:text-primary transition-colors z-10">
                        <i class="fa-solid fa-magnifying-glass text-xl"></i>
                    </div>
                    <input type="text" name="q" id="search-keyword-input" value="<?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>" placeholder="输入关键词以搜索..." class="w-full pl-16 pr-36 py-4 lg:py-5 bg-white border-0 rounded-2xl text-lg text-gray-900 placeholder-gray-400 focus:bg-white focus:ring-4 focus:ring-primary/20 outline-none transition-all shadow-[0_8px_30px_rgb(0,0,0,0.12)]" autocomplete="off">
                    <button type="submit" class="absolute right-3 top-3 bottom-3 px-8 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 active:scale-95 transition-all cursor-pointer shadow-md z-10" id="search-submit-btn">
                        搜索
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 m-0" id="search-history-section" style="display: none;">
        <div class="flex items-center justify-between text-xs text-gray-500 mb-2">
            <span class="font-medium text-gray-600">搜索历史</span>
            <button type="button" class="cursor-pointer inline-flex items-center text-gray-500 hover:text-gray-800 transition-colors" id="search-history-clear">
                <i class="fa-regular fa-trash-can mr-1"></i>清空
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-3" id="search-history-list"></div>
    </div>

    <div id="search-placeholder-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5" <?php echo !empty($keyword) ? 'style="display: none;"' : ''; ?>>
        <div class="relative overflow-hidden py-8 bg-white rounded-[2rem] shadow-[0_6px_20px_rgb(0,0,0,0.03)] border border-gray-100 group flex flex-col items-center justify-center">
            <!-- 装饰性光晕背景 -->
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[420px] h-[240px] bg-primary/4 rounded-full blur-[90px] pointer-events-none group-hover:bg-primary/6 transition-colors duration-1000"></div>

            <div class="relative z-10 flex flex-col items-center sm:flex-row sm:items-center gap-4 sm:gap-6 px-6">
                <!-- 图标容器 (移动到左侧) -->
                <div class="relative w-16 h-16 flex-shrink-0 opacity-80">
                    <div class="absolute inset-0 bg-primary/8 rounded-full"></div>
                    <div class="absolute inset-2 bg-white rounded-full shadow-[0_4px_18px_rgb(0,0,0,0.05)] flex items-center justify-center border border-gray-50">
                        <i class="fa-solid fa-magnifying-glass-location text-xl text-gray-400"></i>
                    </div>
                </div>
                
                <!-- 文本信息 -->
                <div class="text-center sm:text-left">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-700 mb-1.5 tracking-tight">输入关键词开始探索</h3>
                    <p class="text-sm text-gray-400 max-w-lg leading-relaxed">
                        在上方搜索框输入你感兴趣的<span class="text-gray-600">全景项目名称</span>或你喜欢的<span class="text-gray-600">创作者名称</span>
                    </p>
                </div>
            </div>
            
            <!-- 提示徽章 -->
            <div class="relative z-10 mt-4 inline-flex items-center justify-center gap-2 px-3 py-1.5 rounded-full bg-gray-50/70 border border-gray-100 text-[11px] sm:text-xs text-gray-500 font-normal">
                <div class="w-4 h-4 rounded-full bg-amber-50 flex items-center justify-center text-amber-400">
                    <i class="fa-solid fa-lightbulb text-[9px]"></i>
                </div>
                <span>提示：点击分类或尝试切换搜索类型可以获得更精准的结果</span>
            </div>
        </div>
    </div>

    <div id="projects-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-[40px] pt-8" <?php echo empty($keyword) ? 'style="display: none;"' : ''; ?>>
        <div id="home-category-section" class="scroll-mt-6"></div>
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
                    <h3 class="text-lg font-bold text-gray-900">无搜索结果</h3>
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
    const projectsContainer = document.getElementById('home-projects-container');
    const searchCategoryInput = document.getElementById('search-category-input');
    const searchKeywordInput = document.getElementById('search-keyword-input');
    const searchTypeNav = document.getElementById('search-type-nav');
    const searchTypeInput = document.getElementById('search-type-input');
    const searchHistorySection = document.getElementById('search-history-section');
    const searchHistoryList = document.getElementById('search-history-list');
    const searchHistoryClear = document.getElementById('search-history-clear');
    const searchHistoryKey = 'vr_search_history_v1';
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
    
    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
             .replace(/&/g, "&amp;")
             .replace(/</g, "&lt;")
             .replace(/>/g, "&gt;")
             .replace(/"/g, "&quot;")
             .replace(/'/g, "&#039;");
    }
    
    // 格式化数字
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

    function fetchProjects() {
        if (!projectsContainer) return;
        
        const keyword = searchKeywordInput ? searchKeywordInput.value.trim() : '';
        const searchType = searchTypeInput ? searchTypeInput.value : 'project';
        const categoryId = searchCategoryInput ? searchCategoryInput.value : '0';
        
        // 如果关键字为空，隐藏整个结果区域并中止请求
        const projectsSection = document.getElementById('projects-section');
        const placeholderSection = document.getElementById('search-placeholder-section');
        
        if (keyword === '') {
            if (projectsSection) {
                projectsSection.style.display = 'none';
                if (placeholderSection) placeholderSection.style.display = 'block';
                
                // 同时需要更新 URL，把之前的参数清掉，避免页面看起来是空的但是 URL 上还有之前搜的东西
                const newUrl = new URL(window.location.href);
                newUrl.searchParams.delete('q');
                if (categoryId !== '0') {
                    newUrl.searchParams.set('category', categoryId);
                } else {
                    newUrl.searchParams.delete('category');
                }
                if (searchType !== 'project') {
                    newUrl.searchParams.set('type', searchType);
                } else {
                    newUrl.searchParams.delete('type');
                }
                window.history.pushState({}, '', newUrl);
            }
            return;
        } else {
            if (projectsSection) projectsSection.style.display = 'block';
            if (placeholderSection) placeholderSection.style.display = 'none';
        }
        
        // 显示加载状态
        projectsContainer.style.opacity = '0.5';

        // 发起 AJAX 请求获取数据
        const url = '<?php echo $routeUrl('/search'); ?>' + '<?php echo strpos($routeUrl('/search'), '?') === false ? '?' : '&'; ?>action=fetch_projects&category=' + categoryId + '&q=' + encodeURIComponent(keyword) + '&type=' + encodeURIComponent(searchType);
        
        // 更新 URL 参数以方便分享
        const newUrl = new URL(window.location.href);
        if (keyword) {
            newUrl.searchParams.set('q', keyword);
        } else {
            newUrl.searchParams.delete('q');
        }
        if (categoryId !== '0') {
            newUrl.searchParams.set('category', categoryId);
        } else {
            newUrl.searchParams.delete('category');
        }
        if (searchType !== 'project') {
            newUrl.searchParams.set('type', searchType);
        } else {
            newUrl.searchParams.delete('type');
        }
        window.history.pushState({}, '', newUrl);

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(response => response.json())
            .then(res => {
                projectsContainer.style.opacity = '1';
                if (!res.success) {
                    console.error('获取数据失败:', res.message);
                    return;
                }

                const projects = res.data || [];
                
                if (projects.length === 0) {
                    projectsContainer.innerHTML = `
                        <div class="text-center py-24 bg-gray-50/50 rounded-3xl border border-gray-100 border-dashed">
                            <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-5 shadow-sm border border-gray-100 text-gray-400">
                                <i class="fa-solid fa-box-open text-3xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">无搜索结果</h3>
                            <p class="mt-2 text-sm text-gray-500 font-medium">没有找到匹配当前条件的作品</p>
                        </div>
                    `;
                    return;
                }

                // 构建网格 HTML
                let html = '<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">';
                
                projects.forEach(project => {
                    const viewUrl = buildPanoramaViewUrl(project.project_id, project.public_token);
                    
                    let thumbHtml = '';
                    if (project.project_cover_thumb) {
                        thumbHtml = `<img src="${escapeHtml(project.project_cover_thumb)}" alt="${escapeHtml(project.project_name)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">`;
                    } else {
                        thumbHtml = `
                            <div class="w-full h-full flex items-center justify-center text-gray-300 group-hover:scale-105 transition-transform duration-500">
                                <i class="fa-solid fa-image text-4xl"></i>
                            </div>
                        `;
                    }

                    let avatarHtml = '';
                    if (project.avatar) {
                        avatarHtml = `<img src="${escapeHtml(project.avatar)}" alt="avatar" class="w-full h-full object-cover">`;
                    } else {
                        avatarHtml = `
                            <div class="w-full h-full flex items-center justify-center bg-primary text-white text-[10px]">
                                <i class="fa-solid fa-user"></i>
                            </div>
                        `;
                    }

                    html += `
                        <a href="${escapeHtml(viewUrl)}" target="_blank" class="group flex flex-col bg-white rounded-3xl shadow-[0_2px_10px_-3px_rgba(6,81,237,0.05)] border border-gray-100 overflow-hidden hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition-all duration-300 hover:-translate-y-1">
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
                });
                
                html += '</div>';
                projectsContainer.innerHTML = html;
            })
            .catch(err => {
                console.error('AJAX 请求失败:', err);
                projectsContainer.style.opacity = '1';
            });
    }

    // 搜索类型切换逻辑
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
                
                // 触发数据更新
                fetchProjects();
            });
        });
    }

    if (categoryNav && projectsContainer) {
        const buttons = categoryNav.querySelectorAll('button[data-category-id]');
        const categoryParentMap = <?php echo json_encode($categoryParentMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        
        function updateCategoryTreeExpansion(activeId) {
            const allRows = categoryNav.querySelectorAll('[data-category-children-of]');
            const id = parseInt(activeId, 10);
            
            // 收集所有需要展开的行 ID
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
            
            // 统一处理 DOM 类的增删，避免在循环中逐个切换导致闪烁
            allRows.forEach(row => {
                const rowId = parseInt(row.getAttribute('data-category-children-of') || '0', 10);
                if (rowsToShow.has(rowId)) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }
 
        updateCategoryTreeExpansion(searchCategoryInput ? searchCategoryInput.value : '0');
        buttons.forEach(button => {
            button.addEventListener('click', function() {
                const categoryId = this.getAttribute('data-category-id');
                
                if (searchCategoryInput) {
                    searchCategoryInput.value = categoryId;
                }
                
                const activeIds = new Set();
                const id = parseInt(categoryId || '0', 10);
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
                        ? (parseInt(categoryId || '0', 10) === 0)
                        : (isAllBtn ? (btnId === id) : activeIds.has(btnId));
                    if (isActive) {
                        btn.className = 'cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 bg-gray-900 text-white shadow-md border border-transparent';
                    } else {
                        btn.className = 'cursor-pointer inline-flex items-center px-5 py-2 rounded-full text-sm font-medium transition-all duration-300 bg-white border border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900';
                    }
                });

                // 触发数据更新
                updateCategoryTreeExpansion(categoryId);
                fetchProjects();
            });
        });
    }

    // 拦截表单提交，使用 AJAX 更新，防止刷新页面导致体验割裂
    const searchForm = document.getElementById('search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const term = searchKeywordInput ? searchKeywordInput.value.trim() : '';
            if (term !== '') {
                addSearchHistory(term);
                renderSearchHistory();
            }
            fetchProjects();
        });
    }

    // 输入框改动不实时刷新：仅在提交/切换筛选项时触发 fetchProjects
    if (searchKeywordInput) {
        searchKeywordInput.addEventListener('input', function() {
            const keyword = this.value.trim();
            const projectsSection = document.getElementById('projects-section');
            const placeholderSection = document.getElementById('search-placeholder-section');
            
            if (keyword === '') {
                if (projectsSection) projectsSection.style.display = 'none';
                if (placeholderSection) placeholderSection.style.display = 'block';
            }
        });
    }

    function loadSearchHistory() {
        if (!searchHistoryKey) return [];
        try {
            const raw = localStorage.getItem(searchHistoryKey);
            if (!raw) return [];
            const data = JSON.parse(raw);
            if (!Array.isArray(data)) return [];
            return data
                .filter(v => typeof v === 'string')
                .map(v => v.trim())
                .filter(v => v !== '');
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
});
</script>
