<?php
$currentCategoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$currentSort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : 'updated';
if (!in_array($currentSort, ['updated', 'newest', 'views'], true)) {
    $currentSort = 'updated';
}
$homePageSize = 12;

// 获取分类
$contentService->ensureTables();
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

function buildHomeIndexUrl(string $baseUrl, int $categoryId = 0, string $sort = 'updated'): string {
    $params = [];
    if ($categoryId > 0) {
        $params['category'] = (string) $categoryId;
    }
    if ($sort !== 'updated') {
        $params['sort'] = $sort;
    }
    if (!$params) {
        return $baseUrl;
    }
    return $baseUrl . (strpos($baseUrl, '?') === false ? '?' : '&') . http_build_query($params);
}

$categoryParentMap = buildCategoryParentMap($categories);
$categoryExpandedIds = buildCategoryExpandedIds($categoryParentMap, $currentCategoryId);
$categoryActiveChainIds = $categoryExpandedIds;
$categoryTree = buildCategoryTree($categories);

// 确保表和字段已经创建，特别是新增的 view_count
$contentService->ensureTables();

// 获取开启社区展示的项目
$query = "
    SELECT pp.id, pp.file_id AS project_id, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb, 
           pp.user_id, u.username, u.avatar, pp.community_visible, pp.view_count, mf.created_at, pp.updated_at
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
$query .= " ORDER BY " . buildHomeProjectOrderBy($currentSort) . " LIMIT " . ($homePageSize + 1);

$stmt = $database->pdo()->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
$hasMoreProjects = count($projects) > $homePageSize;
if ($hasMoreProjects) {
    $projects = array_slice($projects, 0, $homePageSize);
}

$homeBaseWhere = "
    FROM panorama_projects pp
    JOIN media_files mf ON pp.file_id = mf.id
    JOIN users u ON pp.user_id = u.id
    WHERE pp.community_visible = 1
      AND COALESCE(pp.share_access_mode, 'allow') = 'allow'
      AND mf.deleted_at IS NULL
";

$communityStatsStmt = $database->pdo()->query("
    SELECT COUNT(*) AS project_count, COUNT(DISTINCT pp.user_id) AS creator_count, COALESCE(SUM(pp.view_count), 0) AS total_views
    " . $homeBaseWhere
);
$communityStats = $communityStatsStmt->fetch(PDO::FETCH_ASSOC) ?: ['project_count' => 0, 'creator_count' => 0, 'total_views' => 0];

$featuredQuery = "
    SELECT pp.file_id AS project_id, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb,
           pp.user_id, u.username, u.avatar, pp.view_count
    " . $homeBaseWhere;
$featuredParams = [];
if ($currentCategoryId > 0) {
    $featuredQuery .= " AND pp.category_id = ?";
    $featuredParams[] = $currentCategoryId;
}
$featuredQuery .= " ORDER BY pp.view_count DESC, pp.updated_at DESC, pp.id DESC LIMIT 5";
$featuredStmt = $database->pdo()->prepare($featuredQuery);
$featuredStmt->execute($featuredParams);
$featuredProjects = $featuredStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$creatorStmt = $database->pdo()->query("
    SELECT u.id AS user_id, u.username, u.avatar, COUNT(pp.id) AS project_count, COALESCE(SUM(pp.view_count), 0) AS total_views
    " . $homeBaseWhere . "
    GROUP BY u.id, u.username, u.avatar
    ORDER BY total_views DESC, project_count DESC, u.id DESC
    LIMIT 4
");
$featuredCreators = $creatorStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$catViewStmt = $database->pdo()->query("
    SELECT pp.category_id, COALESCE(SUM(pp.view_count), 0) AS total_views
    FROM panorama_projects pp
    JOIN media_files mf ON pp.file_id = mf.id
    WHERE pp.community_visible = 1
      AND COALESCE(pp.share_access_mode, 'allow') = 'allow'
      AND mf.deleted_at IS NULL
      AND pp.category_id IS NOT NULL
      AND pp.category_id > 0
    GROUP BY pp.category_id
");
$categoryViewCounts = [];
while ($row = $catViewStmt->fetch(PDO::FETCH_ASSOC)) {
    $categoryViewCounts[(int)$row['category_id']] = (int)$row['total_views'];
}

$categoryTotalViews = function($node) use (&$categoryTotalViews, $categoryViewCounts) {
    $total = $categoryViewCounts[(int)$node['id']] ?? 0;
    if (!empty($node['children'])) {
        foreach ($node['children'] as $child) {
            $total += $categoryTotalViews($child);
        }
    }
    return $total;
};

$bannerQuickCategories = [];
foreach ($categoryTree as $cat) {
    $totalViews = $categoryTotalViews($cat);
    if ($totalViews > 0) {
        $bannerQuickCategories[] = ['category' => $cat, 'total_views' => $totalViews];
    }
}
usort($bannerQuickCategories, function($a, $b) {
    return $b['total_views'] - $a['total_views'];
});
$bannerQuickCategories = array_slice(array_column($bannerQuickCategories, 'category'), 0, 4);
$homeBaseUrl = $routeUrl('/');
?>

<div class="w-full">
    <!-- Banner 区域 -->
    <div class="relative bg-[#0B0F19] text-white overflow-hidden mb-12 shadow-2xl" style="min-height: 380px;">
        <div class="absolute inset-0">
            <div class="absolute inset-0 bg-gradient-to-br from-primary/40 via-[#0B0F19] to-gray-900"></div>
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(59,130,246,0.28),transparent_45%),radial-gradient(circle_at_bottom_left,rgba(14,165,233,0.26),transparent_45%)]"></div>
            <div class="absolute inset-0 bg-[url('/assets/images/banner_home.jpg')] bg-cover bg-center opacity-15"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#0B0F19] via-transparent to-transparent"></div>
        </div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16 min-h-[380px] flex flex-col justify-center">
            <div class="max-w-4xl">
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white drop-shadow-sm leading-tight">
                    探索无界<span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 to-cyan-300 ml-2">全景体验</span>
                </h1>
                <p class="mt-5 text-sm sm:text-base text-gray-300 max-w-4xl leading-relaxed font-light tracking-wide">
                    发现并分享优秀的沉浸式全景漫游作品。浏览热门项目、关注优质创作者，在每一个视角里遇见新的故事。
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="<?php echo htmlspecialchars($routeUrl('/workbench', ['wb' => 'panorama']), ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex h-12 items-center justify-center rounded-full bg-primary px-8 text-sm font-semibold text-white transition-all duration-300 shadow-[0_0_20px_rgba(59,130,246,0.4)] hover:shadow-[0_0_30px_rgba(59,130,246,0.6)] hover:-translate-y-0.5">
                        <i class="fa-solid fa-wand-magic-sparkles mr-2"></i>开始创作
                    </a>
                    <a href="<?php echo htmlspecialchars($routeUrl('/community'), ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex h-12 items-center justify-center rounded-full border border-white/15 bg-white/5 px-8 text-sm font-medium text-white transition-all duration-300 backdrop-blur-md hover:bg-white/10 hover:border-white/25 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-white/5">
                        浏览作品
                    </a>
                </div>
                <?php if (!empty($bannerQuickCategories)): ?>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <span class="text-xs text-gray-400 uppercase tracking-widest font-semibold">热门分类</span>
                    <?php foreach ($bannerQuickCategories as $quickCategory): ?>
                        <a
                            href="<?php echo htmlspecialchars(buildHomeIndexUrl($homeBaseUrl, (int) ($quickCategory['id'] ?? 0), $currentSort) . '#home-category-section', ENT_QUOTES, 'UTF-8'); ?>"
                            class="inline-flex h-8 items-center rounded-full border border-white/10 bg-white/5 px-4 text-xs font-medium text-gray-300 transition-all hover:bg-white/15 hover:text-white"
                        >
                            <?php echo htmlspecialchars((string) ($quickCategory['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="mt-12 grid grid-cols-3 gap-3 sm:gap-4 max-w-4xl relative z-10">
                <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-4 sm:px-6 sm:py-5 backdrop-blur-lg shadow-2xl relative overflow-hidden group isolate transform-gpu">
                    <div class="absolute top-0 right-0 -mr-4 -mt-4 w-16 h-16 bg-primary/30 rounded-full blur-2xl group-hover:bg-primary/40 transition-colors duration-500 pointer-events-none transform-gpu z-0"></div>
                    <i class="fa-solid fa-images absolute -right-2 -bottom-3 text-[64px] text-white/[0.03] group-hover:text-white/[0.08] transition-all duration-500 transform group-hover:-translate-y-1 group-hover:-rotate-6 pointer-events-none z-0"></i>
                    <div class="relative z-10">
                        <div class="text-[11px] sm:text-xs text-gray-400 font-medium tracking-wide">社区作品</div>
                        <div class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-bold text-white tracking-tight"><?php echo number_format((int) ($communityStats['project_count'] ?? 0)); ?></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-4 sm:px-6 sm:py-5 backdrop-blur-lg shadow-2xl relative overflow-hidden group isolate transform-gpu">
                    <div class="absolute top-0 right-0 -mr-4 -mt-4 w-16 h-16 bg-cyan-500/30 rounded-full blur-2xl group-hover:bg-cyan-500/40 transition-colors duration-500 pointer-events-none transform-gpu z-0"></div>
                    <i class="fa-solid fa-user-astronaut absolute -right-3 -bottom-4 text-[70px] text-white/[0.03] group-hover:text-white/[0.08] transition-all duration-500 transform group-hover:-translate-y-1 group-hover:-rotate-6 pointer-events-none z-0"></i>
                    <div class="relative z-10">
                        <div class="text-[11px] sm:text-xs text-gray-400 font-medium tracking-wide">活跃创作者</div>
                        <div class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-bold text-white tracking-tight"><?php echo number_format((int) ($communityStats['creator_count'] ?? 0)); ?></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-4 sm:px-6 sm:py-5 backdrop-blur-lg shadow-2xl relative overflow-hidden group isolate transform-gpu">
                    <div class="absolute top-0 right-0 -mr-4 -mt-4 w-16 h-16 bg-purple-500/30 rounded-full blur-2xl group-hover:bg-purple-500/40 transition-colors duration-500 pointer-events-none transform-gpu z-0"></div>
                    <i class="fa-solid fa-eye absolute -right-2 -bottom-4 text-[72px] text-white/[0.03] group-hover:text-white/[0.08] transition-all duration-500 transform group-hover:-translate-y-1 group-hover:-rotate-6 pointer-events-none z-0"></i>
                    <div class="relative z-10">
                        <div class="text-[11px] sm:text-xs text-gray-400 font-medium tracking-wide">累计浏览</div>
                        <div class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-bold text-white tracking-tight"><?php echo number_format((int) ($communityStats['total_views'] ?? 0)); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="projects-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
        <?php if (!empty($featuredProjects)): ?>
        <section class="mb-16">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <div class="text-[10px] font-bold tracking-[0.2em] text-primary uppercase mb-2">Hot Picks</div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">热门推荐</h2>
                </div>
                <a href="<?php echo htmlspecialchars($routeUrl('/community'), ENT_QUOTES, 'UTF-8'); ?>" class="hidden sm:inline-flex items-center text-sm font-semibold text-gray-500 hover:text-primary transition-colors">
                    查看全部<i class="fa-solid fa-arrow-right ml-1.5 text-xs"></i>
                </a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-12 gap-4 sm:gap-5">
                <?php foreach ($featuredProjects as $featuredIndex => $project): ?>
                    <?php $viewUrl = isset($buildPanoramaPermalink) && is_callable($buildPanoramaPermalink) ? $buildPanoramaPermalink((int) $project['project_id']) : ($routeUrl('/workbench') . (strpos($routeUrl('/workbench'), '?') === false ? '?' : '&') . 'wb=panorama-view&project_id=' . (int) $project['project_id']); ?>
                    <a
                        href="<?php echo htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8'); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="<?php echo htmlspecialchars((string) ($project['project_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        class="<?php echo $featuredIndex === 4 ? 'hidden lg:block ' : ''; ?><?php echo $featuredIndex === 0 ? 'lg:col-span-4' : 'lg:col-span-2'; ?> group relative min-h-[220px] sm:min-h-[260px] overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-md hover:shadow-2xl hover:-translate-y-1 transition-all duration-500"
                    >
                        <?php if (!empty($project['project_cover_thumb'])): ?>
                            <img src="<?php echo htmlspecialchars($project['project_cover_thumb'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string) ($project['project_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $featuredIndex === 0 ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"'; ?> class="absolute inset-0 h-full w-full object-cover transition-transform duration-1000 group-hover:scale-105">
                        <?php endif; ?>
                        <div class="absolute inset-0 bg-gradient-to-t from-gray-900/95 via-gray-900/30 to-transparent opacity-80 group-hover:opacity-100 transition-opacity duration-500"></div>
                        <div class="relative h-full flex flex-col justify-end p-4 sm:p-3 text-white transform group-hover:-translate-y-1 transition-transform duration-500">
                            <div class="inline-flex w-fit items-center rounded-full bg-white/10 border border-white/10 px-3 py-1 text-[11px] font-medium backdrop-blur-md">
                                <i class="fa-regular fa-eye mr-1.5"></i><?php echo number_format((int) ($project['view_count'] ?? 0)); ?> 浏览
                            </div>
                            <h3 class="mt-3 text-base sm:text-lg font-medium leading-tight drop-shadow-md truncate">
                                <?php echo htmlspecialchars((string) ($project['project_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                            </h3>
                            <div class="mt-3 inline-flex items-center gap-2 text-sm text-gray-200">
                                <span class="w-8 h-8 rounded-full overflow-hidden bg-gray-800 border border-white/20 flex items-center justify-center shadow-sm">
                                    <?php if (!empty($project['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars((string) $project['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="avatar" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i class="fa-solid fa-user text-xs"></i>
                                    <?php endif; ?>
                                </span>
                                <span class="truncate font-medium"><?php echo htmlspecialchars((string) ($project['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if (!empty($featuredCreators)): ?>
        <section class="mb-16">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <div class="text-[10px] font-bold tracking-[0.2em] text-primary uppercase mb-2">Creators</div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">优秀创作者</h2>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
                <?php foreach ($featuredCreators as $creator): ?>
                    <div class="group relative rounded-3xl border border-gray-100 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,0.05)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-full overflow-hidden bg-gray-50 border border-gray-100 flex items-center justify-center shadow-inner">
                                <?php if (!empty($creator['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars((string) $creator['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="avatar" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <i class="fa-solid fa-user text-gray-300 text-lg"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1">
                                <div class="text-sm sm:text-base font-bold text-gray-900 whitespace-nowrap group-hover:text-primary transition-colors"><?php echo htmlspecialchars((string) ($creator['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-[11px] sm:text-xs text-gray-500 mt-0.5 font-medium whitespace-nowrap">发布作品 <?php echo number_format((int) ($creator['project_count'] ?? 0)); ?> 个</div>
                            </div>
                        </div>
                        <div class="mt-5 flex items-center justify-between text-sm">
                            <div class="rounded-2xl bg-gray-50/80 px-4 py-2.5 w-[48%]">
                                <div class="text-[10px] text-gray-400 font-semibold uppercase tracking-wider whitespace-nowrap">累计浏览</div>
                                <div class="mt-1 font-bold text-gray-800 whitespace-nowrap"><?php echo number_format((int) ($creator['total_views'] ?? 0)); ?></div>
                            </div>
                            <div class="rounded-2xl bg-primary/5 px-4 py-2.5 w-[48%] text-right">
                                <div class="text-[10px] text-primary/60 font-semibold uppercase tracking-wider whitespace-nowrap">创作热度</div>
                                <div class="mt-1 font-bold text-primary whitespace-nowrap"><?php echo number_format((int) (($creator['total_views'] ?? 0) / max(1, (int) ($creator['project_count'] ?? 1)))); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- 最新探索作品（仅显示10个） -->
        <?php
        $latestProjectsQuery = "
            SELECT pp.id, pp.file_id AS project_id, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb, 
                   pp.user_id, u.username, u.avatar, pp.view_count
            FROM panorama_projects pp
            JOIN media_files mf ON pp.file_id = mf.id
            JOIN users u ON pp.user_id = u.id
            WHERE pp.community_visible = 1
              AND COALESCE(pp.share_access_mode, 'allow') = 'allow'
              AND mf.deleted_at IS NULL
            ORDER BY mf.created_at DESC, pp.id DESC
            LIMIT 10
        ";
        $latestProjectsStmt = $database->pdo()->query($latestProjectsQuery);
        $latestProjects = $latestProjectsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        ?>
        
        <?php if (!empty($latestProjects)): ?>
        <section class="mb-12">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <div class="text-[10px] font-bold tracking-[0.2em] text-primary uppercase mb-2">Explore</div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">探索作品</h2>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
                <?php foreach ($latestProjects as $project): ?>
                    <?php $viewUrl = isset($buildPanoramaPermalink) && is_callable($buildPanoramaPermalink) ? $buildPanoramaPermalink((int) $project['project_id']) : ($routeUrl('/workbench') . (strpos($routeUrl('/workbench'), '?') === false ? '?' : '&') . 'wb=panorama-view&project_id=' . (int)$project['project_id']); ?>
                    <a href="<?php echo htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="group flex flex-col bg-white rounded-3xl shadow-[0_2px_10px_-3px_rgba(6,81,237,0.05)] border border-gray-100 overflow-hidden hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition-all duration-300 hover:-translate-y-1">
                        <div class="relative w-full aspect-[4/3] overflow-hidden bg-gray-100">
                            <?php if (!empty($project['project_cover_thumb'])): ?>
                                <img src="<?php echo htmlspecialchars($project['project_cover_thumb'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($project['project_name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-300 group-hover:scale-105 transition-transform duration-500">
                                    <i class="fa-solid fa-image text-4xl"></i>
                                </div>
                            <?php endif; ?>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors duration-300"></div>
                                <div class="relative w-12 h-12 bg-white/30 backdrop-blur-md rounded-full flex items-center justify-center text-white shadow-lg transform scale-0 group-hover:scale-100 transition-transform duration-300 origin-center">
                                    <i class="fa-solid fa-play text-xl ml-1"></i>
                                </div>
                            </div>
                        </div>
                        <div class="p-2.5 sm:p-3 flex flex-col flex-1">
                            <h3 class="text-sm font-bold text-gray-900 line-clamp-2 mb-2 group-hover:text-primary transition-colors leading-snug">
                                <?php echo htmlspecialchars($project['project_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </h3>
                            <div class="flex items-center justify-between mt-auto">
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
                                <div class="flex items-center gap-1.5 text-xs text-gray-400 flex-shrink-0">
                                    <i class="fa-regular fa-eye"></i>
                                    <span><?php echo number_format((int)$project['view_count']); ?></span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <div class="mt-10 flex justify-center pb-12">
            <a href="<?php echo htmlspecialchars($routeUrl('/community'), ENT_QUOTES, 'UTF-8'); ?>" class="cursor-pointer inline-flex items-center gap-2 px-10 py-4 rounded-full bg-gray-900 border border-transparent text-white font-bold text-lg hover:bg-gray-800 transition-all shadow-xl hover:-translate-y-1 hover:shadow-2xl">
                <span>进入全景社区探索更多作品</span>
                <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 首页精简，无需加载全景列表数据
});
</script>
