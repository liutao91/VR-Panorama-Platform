<?php
$workbenchTab = trim((string) ($_GET['wb'] ?? 'dashboard'));
$workbenchMenus = [
    [
        'title' => '作品管理',
        'icon' => 'fa-cubes',
        'items' => [
            ['key' => 'panorama', 'label' => '全景漫游', 'icon' => 'fa-globe'],
            ['key' => 'recycle', 'label' => '回收站', 'icon' => 'fa-trash'],
        ],
    ],
    [
        'title' => '素材管理',
        'icon' => 'fa-folder-open',
        'items' => [
            ['key' => 'pano-image', 'label' => '全景图片', 'icon' => 'fa-earth-americas'],
            ['key' => 'image', 'label' => '图片', 'icon' => 'fa-image', 'perm' => 'create_image'],
            ['key' => 'video', 'label' => '视频', 'icon' => 'fa-video', 'perm' => 'create_video'],
            ['key' => 'audio', 'label' => '音频', 'icon' => 'fa-music', 'perm' => 'create_audio'],
            ['key' => 'article', 'label' => '文章', 'icon' => 'fa-file-lines', 'perm' => 'create_article'],
        ],
    ],
];

$workbenchTitle = '全景漫游';
$workbenchTitleIcon = 'fa-globe';
if ($workbenchTab === 'dashboard') {
    $workbenchTitle = '工作台';
    $workbenchTitleIcon = 'fa-table-cells-large';
}
foreach ($workbenchMenus as $menu) {
    foreach ($menu['items'] as $item) {
        if ($item['key'] === $workbenchTab) {
            $workbenchTitle = $item['label'];
            $workbenchTitleIcon = $item['icon'];
        }
    }
}

if ($workbenchTab === 'profile') {
    $workbenchTab = 'panorama';
}

$validViewModes = ['list' => true, 'thumb' => true];
$viewPrefs = [];
foreach (['panorama', 'pano-image', 'image', 'video', 'audio'] as $type) {
    $v = trim((string) ($_COOKIE['wb_view_' . $type] ?? ''));
    $viewPrefs[$type] = isset($validViewModes[$v]) ? $v : '';
}
$formatStorageSize = static function (int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $size = (float) max(0, $bytes);
    $unitIndex = 0;
    while ($size >= 1024 && $unitIndex < count($units) - 1) {
        $size /= 1024;
        $unitIndex++;
    }
    $precision = $unitIndex === 0 ? 0 : ($size >= 100 ? 0 : ($size >= 10 ? 1 : 2));
    return number_format($size, $precision) . ' ' . $units[$unitIndex];
};

$workbenchStorageUsage = is_array($workbenchStorageUsage ?? null) ? $workbenchStorageUsage : ['total' => 0, 'pano-image' => 0, 'image' => 0, 'video' => 0, 'audio' => 0, 'article' => 0];
$workbenchStorageLimitBytes = max(0, (int) ($workbenchStorageLimitBytes ?? 0));
$workbenchStorageLimitGb = max(0, round((float) ($workbenchStorageLimitGb ?? 0), 2));
$workbenchStorageUsedBytes = max(0, (int) ($workbenchStorageUsage['total'] ?? 0));
$workbenchStorageIsUnlimited = $workbenchStorageLimitBytes <= 0;
$workbenchStorageAvailableBytes = $workbenchStorageIsUnlimited ? 0 : max(0, $workbenchStorageLimitBytes - $workbenchStorageUsedBytes);
$workbenchStorageUsedPercent = $workbenchStorageIsUnlimited ? 0 : min(100, round(($workbenchStorageUsedBytes / max(1, $workbenchStorageLimitBytes)) * 100, 1));
$workbenchStorageAvailablePercent = $workbenchStorageIsUnlimited ? 0 : max(0, round(($workbenchStorageAvailableBytes / max(1, $workbenchStorageLimitBytes)) * 100, 1));
$workbenchStorageLimitLabel = $workbenchStorageIsUnlimited ? '不限' : $formatStorageSize($workbenchStorageLimitBytes);
$workbenchStorageAvailableLabel = $workbenchStorageIsUnlimited ? '不限' : $formatStorageSize($workbenchStorageAvailableBytes);

$isPicker = isset($_GET['picker']) && $_GET['picker'] == '1';
$isEditorFullscreen = in_array($workbenchTab, ['panorama-editor', 'panorama-view'], true);

$workbenchUrl = static function (string $tabKey = 'dashboard') use ($routeUrl, $viewPrefs, $isPicker): string {
    $url = $routeUrl('/workbench');
    $url .= (strpos($url, '?') === false ? '?' : '&') . 'wb=' . rawurlencode($tabKey);
    if (isset($viewPrefs[$tabKey]) && $viewPrefs[$tabKey] !== '') {
        $url .= '&view=' . rawurlencode($viewPrefs[$tabKey]);
    }
    if ($isPicker) {
        $url .= '&picker=1';
    }
    return $url;
};
?>
<style>
.workbench-side-scroll {
    scrollbar-width: thin;
    scrollbar-color: #d1d5db transparent;
}
.workbench-side-scroll::-webkit-scrollbar {
    width: 4px;
}
.workbench-side-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.workbench-side-scroll::-webkit-scrollbar-thumb {
    background-color: #d1d5db;
    border-radius: 9999px;
}
.wb-profile-avatar {
    transition: transform 0.2s ease, filter 0.2s ease;
}
.wb-profile-avatar-link {
    display: inline-block;
}
.wb-profile-avatar-link:hover .wb-profile-avatar {
    transform: translateY(-3px);
    filter: brightness(1.08);
}
.wb-profile-name-link {
    display: inline-block;
    transition: transform 0.2s ease, filter 0.2s ease;
}
.wb-profile-name-link:hover {
    transform: translateY(-2px);
    filter: brightness(1.12);
}
.wb-profile-link-group {
    transition: transform 0.2s ease;
}
.wb-profile-link-group:hover {
    transform: translateY(-1px);
}
.wb-profile-link-group:hover .wb-profile-avatar {
    transform: translateY(-1px);
}
.wb-profile-link-group:hover .wb-profile-name-link {
    transform: translateY(-1px);
}
</style>
<div class="w-full h-screen flex overflow-hidden">
    <?php if (!$isPicker && !$isEditorFullscreen): ?>
    <aside class="hidden md:block w-[160px] flex-shrink-0 bg-white border-r border-gray-200 h-full">
        <div class="h-full flex flex-col">
                <div class="px-4 py-3 border-b border-gray-100">
                    <a href="<?php echo htmlspecialchars($routeUrl('/'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center justify-center gap-2 text-sm text-gray-500 hover:text-gray-700 transition-colors">
                        <i class="fa-solid fa-home text-gray-500 text-sm w-4 text-center inline-block"></i>
                        <span>返回首页</span>
                    </a>
                </div>
                <div class="workbench-side-scroll flex-1 min-h-0 overflow-y-auto flex flex-col">
                    <div class="wb-profile-link-group px-2 py-2 text-center border-b border-gray-100">
                        <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="block">
                            <div class="wb-profile-avatar relative w-16 h-16 rounded-full bg-white text-white mx-auto mb-0 shadow-lg overflow-hidden">
                                <?php if (!empty($currentUser['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                                <?php else: ?>
                                    <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                        <i class="fa-solid fa-user text-2xl text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h2 id="workbench-username" class="text-base font-bold text-gray-800 break-all leading-tight" title="<?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="wb-profile-name-link"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                            </h2>
                            <div class="mt-1.5 flex justify-center">
                                <?php if (!empty($currentUser['group_color'])): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </div>
                    <nav class="p-4 space-y-4">
                        <div>
                            <a href="<?php echo htmlspecialchars($workbenchUrl('dashboard'), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $workbenchTab === 'dashboard' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-sm">
                                <i class="fa-solid fa-table-cells-large w-4 text-center text-sm mr-2 inline-block"></i>
                                <span>工作台</span>
                            </a>
                        </div>
                        <?php foreach ($workbenchMenus as $menu): ?>
                            <div>
                                <div class="flex items-center text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fa <?php echo htmlspecialchars($menu['icon'], ENT_QUOTES, 'UTF-8'); ?> text-primary w-4 text-center text-sm mr-2 inline-block"></i>
                                    <span><?php echo htmlspecialchars($menu['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="space-y-1 pl-1">
                                    <?php foreach ($menu['items'] as $item): ?>
                                        <?php
                                        $hasPerm = !isset($item['perm']) || ($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions'][$item['perm']] ?? false);
                                        if (!$hasPerm) continue;
                                        ?>
                                        <a href="<?php echo htmlspecialchars($workbenchUrl($item['key']), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $workbenchTab === $item['key'] ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-sm">
                                            <i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-sm mr-2 inline-block"></i>
                                            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </nav>
                    <div class="px-3 pb-3 mt-auto">
                        <div class="rounded-lg border border-gray-100 bg-gray-50/70 px-2.5 py-2.5 cursor-pointer hover:bg-gray-100 transition-colors" data-modal-trigger="storage-detail" title="点击查看详细信息">
                            <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                                <span>空间容量</span>
                                <i class="fa-solid fa-database text-gray-400"></i>
                            </div>
                            <div class="text-[11px] font-medium text-gray-800 leading-4 whitespace-nowrap">
                                已用 <span data-storage-total-summary><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['total'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span><?php if (!$workbenchStorageIsUnlimited): ?> / <span data-storage-limit-summary><?php echo htmlspecialchars($workbenchStorageLimitLabel, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="relative z-50 hidden" data-modal="storage-detail" aria-hidden="true">
                        <div class="fixed inset-0 bg-gray-500/75 transition-opacity duration-200 opacity-0" data-modal-overlay></div>
                        <div class="fixed inset-0 z-50 w-screen overflow-y-auto" data-modal-scroll>
                            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                                <div class="relative w-full max-w-md transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all duration-200 opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" role="dialog" aria-modal="true" aria-labelledby="storage-detail-title" data-modal-content>
                                    <div class="px-4 pb-4 pt-5 sm:p-6">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <h3 id="storage-detail-title" class="text-base font-semibold text-gray-900">空间容量详情</h3>
                                                <div class="mt-4">
                                                    <div class="text-xs font-semibold tracking-wide text-primary">总使用空间</div>
                                                    <div class="mt-1 text-2xl font-extrabold text-gray-900 leading-none" data-storage-total-detail><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['total'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                            </div>
                                            <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60" data-modal-close aria-label="关闭">
                                                <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div class="mt-4 rounded-2xl border border-gray-100 bg-gray-50/80 p-4">
                                            <div class="grid grid-cols-3 gap-3">
                                                <div class="rounded-xl bg-white px-3 py-3 border border-gray-100">
                                                    <div class="text-[11px] font-semibold tracking-wide text-gray-500">已用空间</div>
                                                    <div class="mt-1 text-sm font-bold text-gray-900" data-storage-used-detail><?php echo htmlspecialchars($formatStorageSize($workbenchStorageUsedBytes), ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                                <div class="rounded-xl bg-white px-3 py-3 border border-gray-100">
                                                    <div class="text-[11px] font-semibold tracking-wide text-gray-500">可用空间</div>
                                                    <div class="mt-1 text-sm font-bold text-emerald-600" data-storage-available-detail><?php echo htmlspecialchars($workbenchStorageAvailableLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                                <div class="rounded-xl bg-white px-3 py-3 border border-gray-100">
                                                    <div class="text-[11px] font-semibold tracking-wide text-gray-500">空间上限</div>
                                                    <div class="mt-1 text-sm font-bold text-gray-900" data-storage-limit-detail><?php echo htmlspecialchars($workbenchStorageLimitLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                                                </div>
                                            </div>
                                            <div class="mt-4" data-storage-quota-limited<?php echo $workbenchStorageIsUnlimited ? ' hidden' : ''; ?>>
                                                <div class="flex items-center justify-between text-xs text-gray-500 mb-2">
                                                    <span>已用与可用空间进度对比</span>
                                                    <span><span data-storage-used-percent><?php echo htmlspecialchars((string) $workbenchStorageUsedPercent, ENT_QUOTES, 'UTF-8'); ?></span>% / <span data-storage-available-percent><?php echo htmlspecialchars((string) $workbenchStorageAvailablePercent, ENT_QUOTES, 'UTF-8'); ?></span>%</span>
                                                </div>
                                                <div class="h-3 w-full overflow-hidden rounded-full bg-gray-200 flex">
                                                    <div class="h-full bg-primary transition-all duration-200" style="width: <?php echo $workbenchStorageUsedPercent; ?>%;" data-storage-used-progress></div>
                                                    <div class="h-full bg-emerald-400/80 transition-all duration-200" style="width: <?php echo $workbenchStorageAvailablePercent; ?>%;" data-storage-available-progress></div>
                                                </div>
                                            </div>
                                            <div class="mt-4 rounded-xl bg-white/90 px-3 py-3 text-xs leading-5 text-gray-500 border border-dashed border-gray-200" data-storage-quota-unlimited<?php echo $workbenchStorageIsUnlimited ? '' : ' hidden'; ?>>
                                                当前用户组未设置空间上限，可持续上传素材。
                                            </div>
                                        </div>
                                        <div class="mt-4 space-y-3 text-sm">
                                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                                <span class="text-gray-600">全景图片</span>
                                                <span class="font-medium text-gray-800" data-storage-size="pano-image"><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['pano-image'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                                <span class="text-gray-600">图片</span>
                                                <span class="font-medium text-gray-800" data-storage-size="image"><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['image'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                                <span class="text-gray-600">视频</span>
                                                <span class="font-medium text-gray-800" data-storage-size="video"><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['video'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                                <span class="text-gray-600">音频</span>
                                                <span class="font-medium text-gray-800" data-storage-size="audio"><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['audio'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between py-2">
                                                <span class="text-gray-600">文章</span>
                                                <span class="font-medium text-gray-800" data-storage-size="article"><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['article'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </div>
                                        <?php
                                        $total = (int) (($workbenchStorageUsage['total'] ?? 0));
                                        $panoImageSize = (int) (($workbenchStorageUsage['pano-image'] ?? 0));
                                        $imageSize = (int) (($workbenchStorageUsage['image'] ?? 0));
                                        $videoSize = (int) (($workbenchStorageUsage['video'] ?? 0));
                                        $audioSize = (int) (($workbenchStorageUsage['audio'] ?? 0));
                                        $articleSize = (int) (($workbenchStorageUsage['article'] ?? 0));

                                        $panoImagePercent = $total > 0 ? round(($panoImageSize / $total) * 100, 1) : 0;
                                        $imagePercent = $total > 0 ? round(($imageSize / $total) * 100, 1) : 0;
                                        $videoPercent = $total > 0 ? round(($videoSize / $total) * 100, 1) : 0;
                                        $audioPercent = $total > 0 ? round(($audioSize / $total) * 100, 1) : 0;
                                        $articlePercent = $total > 0 ? round(($articleSize / $total) * 100, 1) : 0;

                                        $panoImageSizeLabel = $formatStorageSize($panoImageSize);
                                        $imageSizeLabel = $formatStorageSize($imageSize);
                                        $videoSizeLabel = $formatStorageSize($videoSize);
                                        $audioSizeLabel = $formatStorageSize($audioSize);
                                        $articleSizeLabel = $formatStorageSize($articleSize);
                                        ?>
                                        <div class="mt-4 pt-4 border-t border-gray-100">
                                            <div class="relative" data-storage-bar-root>
                                                <div class="h-3 w-full bg-gray-100 rounded-full overflow-hidden flex" data-storage-bar>
                                                    <?php if ($panoImageSize > 0): ?>
                                                    <div class="h-full bg-cyan-500 min-w-[1px] transition-all duration-150 cursor-pointer origin-center" style="width: <?php echo $panoImagePercent; ?>%;" data-storage-segment="pano-image" data-label="全景图片" data-size="<?php echo htmlspecialchars($panoImageSizeLabel, ENT_QUOTES, 'UTF-8'); ?>" data-percent="<?php echo htmlspecialchars((string) $panoImagePercent, ENT_QUOTES, 'UTF-8'); ?>"></div>
                                                    <?php endif; ?>
                                                    <?php if ($imageSize > 0): ?>
                                                    <div class="h-full bg-blue-500 min-w-[1px] transition-all duration-150 cursor-pointer origin-center" style="width: <?php echo $imagePercent; ?>%;" data-storage-segment="image" data-label="图片" data-size="<?php echo htmlspecialchars($imageSizeLabel, ENT_QUOTES, 'UTF-8'); ?>" data-percent="<?php echo htmlspecialchars((string) $imagePercent, ENT_QUOTES, 'UTF-8'); ?>"></div>
                                                    <?php endif; ?>
                                                    <?php if ($videoSize > 0): ?>
                                                    <div class="h-full bg-green-500 min-w-[1px] transition-all duration-150 cursor-pointer origin-center" style="width: <?php echo $videoPercent; ?>%;" data-storage-segment="video" data-label="视频" data-size="<?php echo htmlspecialchars($videoSizeLabel, ENT_QUOTES, 'UTF-8'); ?>" data-percent="<?php echo htmlspecialchars((string) $videoPercent, ENT_QUOTES, 'UTF-8'); ?>"></div>
                                                    <?php endif; ?>
                                                    <?php if ($audioSize > 0): ?>
                                                    <div class="h-full bg-yellow-500 min-w-[1px] transition-all duration-150 cursor-pointer origin-center" style="width: <?php echo $audioPercent; ?>%;" data-storage-segment="audio" data-label="音频" data-size="<?php echo htmlspecialchars($audioSizeLabel, ENT_QUOTES, 'UTF-8'); ?>" data-percent="<?php echo htmlspecialchars((string) $audioPercent, ENT_QUOTES, 'UTF-8'); ?>"></div>
                                                    <?php endif; ?>
                                                    <?php if ($articleSize > 0): ?>
                                                    <div class="h-full bg-purple-500 min-w-[1px] transition-all duration-150 cursor-pointer origin-center" style="width: <?php echo $articlePercent; ?>%;" data-storage-segment="article" data-label="文章" data-size="<?php echo htmlspecialchars($articleSizeLabel, ENT_QUOTES, 'UTF-8'); ?>" data-percent="<?php echo htmlspecialchars((string) $articlePercent, ENT_QUOTES, 'UTF-8'); ?>"></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-center gap-4 mt-2 text-xs text-gray-500 flex-wrap">
                                                <div class="flex items-center gap-1 select-none cursor-pointer" data-storage-legend="pano-image">
                                                    <div class="w-2 h-2 rounded-full bg-cyan-500 transition-transform duration-150 origin-center" data-storage-legend-dot></div>
                                                    <span class="transition-all duration-150" data-storage-legend-text>全景图片</span>
                                                </div>
                                                <div class="flex items-center gap-1 select-none cursor-pointer" data-storage-legend="image">
                                                    <div class="w-2 h-2 rounded-full bg-blue-500 transition-transform duration-150 origin-center" data-storage-legend-dot></div>
                                                    <span class="transition-all duration-150" data-storage-legend-text>图片</span>
                                                </div>
                                                <div class="flex items-center gap-1 select-none cursor-pointer" data-storage-legend="video">
                                                    <div class="w-2 h-2 rounded-full bg-green-500 transition-transform duration-150 origin-center" data-storage-legend-dot></div>
                                                    <span class="transition-all duration-150" data-storage-legend-text>视频</span>
                                                </div>
                                                <div class="flex items-center gap-1 select-none cursor-pointer" data-storage-legend="audio">
                                                    <div class="w-2 h-2 rounded-full bg-yellow-500 transition-transform duration-150 origin-center" data-storage-legend-dot></div>
                                                    <span class="transition-all duration-150" data-storage-legend-text>音频</span>
                                                </div>
                                                <div class="flex items-center gap-1 select-none cursor-pointer" data-storage-legend="article">
                                                    <div class="w-2 h-2 rounded-full bg-purple-500 transition-transform duration-150 origin-center" data-storage-legend-dot></div>
                                                    <span class="transition-all duration-150" data-storage-legend-text>文章</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
                <div class="m-0 p-3 border-t border-gray-100">
                    <div class="relative" data-dropdown-root>
                        <button type="button" class="w-full flex items-center justify-center gap-1 px-3 py-2.5 text-base text-gray-700 hover:bg-gray-50 hover:text-primary rounded-lg transition-colors" data-dropdown-trigger aria-expanded="false">
                            <i class="fa-solid fa-circle-user text-primary text-base w-4 text-center inline-block"></i>
                            <span>用户中心</span>
                            <i class="fa-solid fa-caret-up text-xs w-3 text-center inline-block"></i>
                        </button>
                        <div class="absolute left-0 bottom-full mb-2 w-max whitespace-nowrap bg-white rounded-xl shadow-2xl py-2 z-50 opacity-0 invisible pointer-events-none transition-all duration-200 origin-bottom-left" data-dropdown-panel>
                            <div class="absolute -bottom-1.5 left-5 h-3 w-3 bg-white rotate-45"></div>
                            <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-base text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg">
                                <i class="fa-solid fa-user-gear text-primary text-base w-4 text-center inline-block"></i>
                                <span>个人中心</span>
                            </a>
                            <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_users'] ?? false) || ($currentUser['permissions']['manage_users_approve'] ?? false) || ($currentUser['permissions']['manage_users_reject_blacklist'] ?? false) || ($currentUser['permissions']['manage_users_unban'] ?? false) || ($currentUser['permissions']['manage_users_edit'] ?? false) || ($currentUser['permissions']['manage_users_delete'] ?? false)): ?>
                            <a href="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-base text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg">
                                <i class="fa-solid fa-users text-primary text-base w-4 text-center inline-block"></i>
                                <span>用户管理</span>
                            </a>
                            <?php endif; ?>
                            <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_settings'] ?? false) || ($currentUser['permissions']['manage_categories'] ?? false)): ?>
                            <a href="<?php echo htmlspecialchars($routeUrl('/settings'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-base text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg">
                                <i class="fa-solid fa-gear text-primary text-base w-4 text-center inline-block"></i>
                                <span>系统设置</span>
                            </a>
                            <?php endif; ?>
                            <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-3 text-base text-gray-700 hover:bg-gray-50 hover:text-red-500 transition-all duration-200 rounded-lg text-left cursor-pointer bg-transparent border-0">
                                    <i class="fa-solid fa-right-from-bracket text-red-500 text-base w-4 text-center inline-block"></i>
                                    <span>退出登录</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
        </div>
    </aside>
    <?php endif; ?>
    <section class="w-full flex-1 min-w-0 h-full flex flex-col bg-white overflow-x-hidden">
        <?php if (!$isPicker && !$isEditorFullscreen): ?>
        <nav class="md:hidden sticky top-0 z-50 bg-white shadow-lg backdrop-blur-md bg-opacity-90">
            <div class="px-4 py-1.5">
                <div class="relative flex items-center justify-between" data-dropdown-root>
                    <a href="<?php echo htmlspecialchars($routeUrl('/'), ENT_QUOTES, 'UTF-8'); ?>" class="w-8 h-8 rounded-lg border border-gray-200 text-gray-700 hover:text-primary hover:border-primary/40 transition-colors inline-flex items-center justify-center">
                        <i class="fa-solid fa-home text-base"></i>
                    </a>
                    <div class="px-2 min-w-0 inline-flex items-center justify-center gap-1.5 text-base font-semibold text-gray-800 truncate">
                        <i class="fa <?php echo htmlspecialchars($workbenchTitleIcon, ENT_QUOTES, 'UTF-8'); ?> text-primary text-base w-4 text-center inline-block"></i>
                        <span class="truncate"><?php echo htmlspecialchars($workbenchTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <button type="button" class="w-8 h-8 rounded-lg border border-gray-200 text-gray-700 hover:text-primary hover:border-primary/40 transition-colors inline-flex items-center justify-center" data-dropdown-trigger aria-expanded="false">
                        <i class="fa-solid fa-bars text-base"></i>
                    </button>
                    <div class="hidden absolute right-0 top-full mt-2 w-max max-w-[90vw] max-h-[calc(100vh-4.5rem)] whitespace-nowrap rounded-xl border border-gray-100 bg-white shadow-lg p-3 space-y-2 z-50 overflow-hidden flex flex-col overscroll-contain" data-dropdown-panel data-mobile-inline="1">
                    <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="wb-profile-link-group px-3 py-2 rounded-lg bg-gray-50 border border-gray-100 inline-flex items-center gap-2">
                        <div class="wb-profile-avatar-link flex-shrink-0 rounded-full">
                            <div class="wb-profile-avatar relative w-10 h-10 rounded-full bg-white border border-gray-200 overflow-hidden">
                            <?php if (!empty($currentUser['avatar'])): ?>
                                <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                            <?php else: ?>
                                <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                    <i class="fa-solid fa-user text-base text-white"></i>
                                </div>
                            <?php endif; ?>
                            </div>
                        </div>
                        <div class="min-w-0 flex flex-col">
                            <div class="wb-profile-name-link text-sm font-semibold text-gray-700 truncate"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if (!empty($currentUser['group_color'])): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit mt-0.5" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit mt-0.5"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="workbench-side-scroll min-h-0 flex-1 overflow-y-auto pr-1 space-y-2 overscroll-contain">
                        <div>
                            <a href="<?php echo htmlspecialchars($workbenchUrl('dashboard'), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $workbenchTab === 'dashboard' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2 rounded-lg transition-colors text-sm">
                                <i class="fa-solid fa-table-cells-large w-4 text-center text-sm mr-2 inline-block"></i>
                                <span>工作台</span>
                            </a>
                        </div>
                        <?php foreach ($workbenchMenus as $menu): ?>
                            <div class="space-y-1">
                                <div class="flex items-center text-xs font-semibold text-gray-700 px-3">
                                    <i class="fa <?php echo htmlspecialchars($menu['icon'], ENT_QUOTES, 'UTF-8'); ?> text-primary w-4 text-center text-xs mr-2 inline-block"></i>
                                    <span><?php echo htmlspecialchars($menu['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="space-y-1 pl-2">
                                    <?php foreach ($menu['items'] as $item): ?>
                                        <a href="<?php echo htmlspecialchars($workbenchUrl($item['key']), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $workbenchTab === $item['key'] ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2 rounded-lg transition-colors text-sm">
                                            <i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-sm mr-2 inline-block"></i>
                                            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="rounded-lg border border-gray-100 bg-gray-50/70 px-3 py-2.5 cursor-pointer hover:bg-gray-100 transition-colors" data-modal-trigger="storage-detail" title="点击查看详细信息">
                            <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                                <span>空间容量</span>
                                <i class="fa-solid fa-database text-gray-400"></i>
                            </div>
                            <div class="text-sm font-semibold text-gray-800">
                                已用 <span data-storage-total-summary><?php echo htmlspecialchars($formatStorageSize((int) (($workbenchStorageUsage['total'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-gray-100 space-y-1">
                        <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 hover:text-primary">
                            <i class="fa-solid fa-user-gear text-primary text-sm w-4 text-center inline-block"></i>
                            <span>个人中心</span>
                        </a>
                        <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_users'] ?? false) || ($currentUser['permissions']['manage_users_approve'] ?? false) || ($currentUser['permissions']['manage_users_reject_blacklist'] ?? false) || ($currentUser['permissions']['manage_users_unban'] ?? false) || ($currentUser['permissions']['manage_users_edit'] ?? false) || ($currentUser['permissions']['manage_users_delete'] ?? false)): ?>
                        <a href="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 hover:text-primary">
                            <i class="fa-solid fa-users text-primary text-sm w-4 text-center inline-block"></i>
                            <span>用户管理</span>
                        </a>
                        <?php endif; ?>
                        <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_settings'] ?? false) || ($currentUser['permissions']['manage_categories'] ?? false)): ?>
                        <a href="<?php echo htmlspecialchars($routeUrl('/settings'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 hover:text-primary">
                            <i class="fa-solid fa-gear text-primary text-sm w-4 text-center inline-block"></i>
                            <span>系统设置</span>
                        </a>
                        <?php endif; ?>
                        <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 hover:text-red-500 text-left cursor-pointer bg-transparent border-0">
                                <i class="fa-solid fa-right-from-bracket text-red-500 text-sm w-4 text-center inline-block"></i>
                                <span>退出登录</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>
        <?php endif; ?>
        <div class="<?php echo $isEditorFullscreen ? 'p-0' : 'p-[12px]'; ?> flex-1 flex flex-col min-h-0">
            <?php if ($workbenchTab === 'dashboard'): ?>
                <?php include __DIR__ . '/workbench_dashboard.php'; ?>
            <?php elseif (in_array($workbenchTab, ['panorama', 'recycle'], true)): ?>
                <?php include __DIR__ . '/panorama_project.php'; ?>
            <?php elseif ($workbenchTab === 'panorama-editor'): ?>
                <?php include __DIR__ . '/panorama_editor.php'; ?>
            <?php elseif ($workbenchTab === 'panorama-view'): ?>
                <?php include __DIR__ . '/panorama_project_view.php'; ?>
            <?php elseif ($workbenchTab === 'pano-image'): ?>
                <?php include __DIR__ . '/panorama_media.php'; ?>
            <?php elseif (in_array($workbenchTab, ['image', 'video', 'audio'], true)): ?>
                <?php $mediaType = $workbenchTab; ?>
                <?php include __DIR__ . '/media.php'; ?>
            <?php elseif ($workbenchTab === 'article'): ?>
                <?php include __DIR__ . '/article.php'; ?>
            <?php endif; ?>
        </div>
    </section>
</div>
<script>
(function() {
    const initialStorageQuota = <?php echo json_encode([
        'usedBytes' => $workbenchStorageUsedBytes,
        'limitBytes' => $workbenchStorageLimitBytes,
        'availableBytes' => $workbenchStorageAvailableBytes,
        'isUnlimited' => $workbenchStorageIsUnlimited,
        'usedPercent' => $workbenchStorageUsedPercent,
        'availablePercent' => $workbenchStorageAvailablePercent,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const workbenchTabKey = <?php echo json_encode($workbenchTab, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    window.formatWorkbenchStorageSize = function(bytes) {
        var size = Math.max(0, Number(bytes) || 0);
        var units = ['B', 'KB', 'MB', 'GB', 'TB'];
        var unitIndex = 0;
        while (size >= 1024 && unitIndex < units.length - 1) {
            size /= 1024;
            unitIndex++;
        }
        var precision = unitIndex === 0 ? 0 : (size >= 100 ? 0 : (size >= 10 ? 1 : 2));
        return size.toFixed(precision).replace(/\.0+$/, '').replace(/(\.\d*[1-9])0+$/, '$1') + ' ' + units[unitIndex];
    };

    window.normalizeWorkbenchStorageQuota = function(quota) {
        var normalized = quota && typeof quota === 'object' ? quota : {};
        var limitBytes = Math.max(0, Number(normalized.limitBytes ?? normalized.limit_bytes) || 0);
        var usedBytes = Math.max(0, Number(normalized.usedBytes ?? normalized.used_bytes) || 0);
        var isUnlimited = typeof normalized.isUnlimited === 'boolean' ? normalized.isUnlimited : (typeof normalized.is_unlimited === 'boolean' ? normalized.is_unlimited : limitBytes <= 0);
        var availableBytes = isUnlimited ? 0 : Math.max(0, Number(normalized.availableBytes ?? normalized.available_bytes) || (limitBytes - usedBytes));
        var usedPercent = isUnlimited ? 0 : Math.min(100, Number(normalized.usedPercent ?? normalized.used_percent) || (limitBytes > 0 ? (usedBytes / limitBytes) * 100 : 0));
        var availablePercent = isUnlimited ? 0 : Math.max(0, Number(normalized.availablePercent ?? normalized.available_percent) || (limitBytes > 0 ? (availableBytes / limitBytes) * 100 : 0));
        return {
            usedBytes: usedBytes,
            limitBytes: limitBytes,
            availableBytes: availableBytes,
            isUnlimited: isUnlimited,
            usedPercent: Math.round(usedPercent * 10) / 10,
            availablePercent: Math.round(availablePercent * 10) / 10
        };
    };

    window.applyWorkbenchStorageQuota = function(quota) {
        var normalized = window.normalizeWorkbenchStorageQuota(quota);
        window.workbenchStorageQuota = normalized;
        var usedLabel = window.formatWorkbenchStorageSize(normalized.usedBytes);
        var limitLabel = normalized.isUnlimited ? '不限' : window.formatWorkbenchStorageSize(normalized.limitBytes);
        var availableLabel = normalized.isUnlimited ? '不限' : window.formatWorkbenchStorageSize(normalized.availableBytes);
        document.querySelectorAll('[data-storage-total-summary]').forEach(function(el) { el.textContent = usedLabel; });
        document.querySelectorAll('[data-storage-total-detail]').forEach(function(el) { el.textContent = usedLabel; });
        document.querySelectorAll('[data-storage-used-detail]').forEach(function(el) { el.textContent = usedLabel; });
        document.querySelectorAll('[data-storage-limit-summary]').forEach(function(el) { el.textContent = limitLabel; });
        document.querySelectorAll('[data-storage-limit-detail]').forEach(function(el) { el.textContent = limitLabel; });
        document.querySelectorAll('[data-storage-available-detail]').forEach(function(el) { el.textContent = availableLabel; });
        document.querySelectorAll('[data-storage-used-percent]').forEach(function(el) { el.textContent = String(normalized.usedPercent); });
        document.querySelectorAll('[data-storage-available-percent]').forEach(function(el) { el.textContent = String(normalized.availablePercent); });
        document.querySelectorAll('[data-storage-used-progress]').forEach(function(el) { el.style.width = normalized.isUnlimited ? '0%' : (normalized.usedPercent + '%'); });
        document.querySelectorAll('[data-storage-available-progress]').forEach(function(el) { el.style.width = normalized.isUnlimited ? '0%' : (normalized.availablePercent + '%'); });
        document.querySelectorAll('[data-storage-quota-limited]').forEach(function(el) { el.hidden = normalized.isUnlimited; });
        document.querySelectorAll('[data-storage-quota-unlimited]').forEach(function(el) { el.hidden = !normalized.isUnlimited; });
        return normalized;
    };

    window.getWorkbenchStorageQuotaState = function() {
        return window.workbenchStorageQuota || window.applyWorkbenchStorageQuota(initialStorageQuota);
    };

    window.fetchWorkbenchStorageQuota = function() {
        var url = new URL(window.location.href);
        url.searchParams.set('route', 'workbench');
        if (!url.searchParams.get('wb')) {
            url.searchParams.set('wb', workbenchTabKey);
        }
        url.searchParams.set('action', 'storage_quota');
        return fetch(url.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(resp) {
            return resp.json().catch(function() {
                throw new Error('空间配额响应解析失败');
            });
        }).then(function(data) {
            if (!data || data.success !== true || !data.data) {
                throw new Error(data && data.message ? data.message : '空间配额获取失败');
            }
            return window.applyWorkbenchStorageQuota(data.data);
        });
    };

    window.checkWorkbenchUploadQuota = function(incomingBytes) {
        var pendingBytes = Math.max(0, Number(incomingBytes) || 0);
        var evaluate = function(quota) {
            if (!quota || quota.isUnlimited) {
                return { ok: true, quota: quota || null };
            }
            if (quota.usedBytes >= quota.limitBytes) {
                return {
                    ok: false,
                    quota: quota,
                    message: '当前已用空间已达到该用户组上限（已用 ' + window.formatWorkbenchStorageSize(quota.usedBytes) + ' / 上限 ' + window.formatWorkbenchStorageSize(quota.limitBytes) + '），请先清理素材后再上传。'
                };
            }
            if (pendingBytes > quota.availableBytes) {
                return {
                    ok: false,
                    quota: quota,
                    message: '当前可用空间仅剩 ' + window.formatWorkbenchStorageSize(quota.availableBytes) + '，本次将上传 ' + window.formatWorkbenchStorageSize(pendingBytes) + '，会超出该用户组空间上限（上限 ' + window.formatWorkbenchStorageSize(quota.limitBytes) + '）。'
                };
            }
            return { ok: true, quota: quota };
        };
        return window.fetchWorkbenchStorageQuota().then(evaluate).catch(function() {
            return evaluate(window.getWorkbenchStorageQuotaState());
        });
    };

    window.applyWorkbenchStorageQuota(initialStorageQuota);

    const modalTriggers = document.querySelectorAll('[data-modal-trigger]');
    const modals = document.querySelectorAll('[data-modal]');
    const modalCloses = document.querySelectorAll('[data-modal-close]');
    modals.forEach(modal => {
        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
    });
    let activeModal = null;
    let lastActiveElement = null;

    function openModal(modal, triggerEl) {
        if (!modal) return;
        lastActiveElement = triggerEl || document.activeElement;
        activeModal = modal;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');

        const overlay = modal.querySelector('[data-modal-overlay]');
        const content = modal.querySelector('[data-modal-content]');
        requestAnimationFrame(() => {
            if (overlay) overlay.classList.remove('opacity-0');
            if (content) {
                content.classList.remove('opacity-0', 'translate-y-4', 'sm:scale-95');
                content.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
            }
        });
    }

    function closeModal(modal) {
        if (!modal) return;
        const overlay = modal.querySelector('[data-modal-overlay]');
        const content = modal.querySelector('[data-modal-content]');
        const storageTooltipBubble = document.querySelector('[data-storage-tooltip-portal] [data-storage-tooltip-bubble]');

        if (overlay) overlay.classList.add('opacity-0');
        if (content) {
            content.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
            content.classList.add('opacity-0', 'translate-y-4', 'sm:scale-95');
        }
        if (storageTooltipBubble) {
            storageTooltipBubble.classList.add('opacity-0', 'translate-y-1');
            storageTooltipBubble.classList.remove('opacity-100', 'translate-y-0');
        }

        window.setTimeout(() => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            if (activeModal === modal) activeModal = null;
            if (lastActiveElement && typeof lastActiveElement.focus === 'function') lastActiveElement.focus();
            lastActiveElement = null;
        }, 200);
    }

    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal-trigger');
            const modal = document.querySelector(`[data-modal="${modalId}"]`);
            openModal(modal, this);
        });
    });

    modalCloses.forEach(close => {
        close.addEventListener('click', function() {
            const modal = this.closest('[data-modal]');
            closeModal(modal);
        });
    });

    modals.forEach(modal => {
        const overlay = modal.querySelector('[data-modal-overlay]');
        if (overlay) {
            overlay.addEventListener('click', function() {
                closeModal(modal);
            });
        }

        const scrollContainer = modal.querySelector('[data-modal-scroll]');
        const content = modal.querySelector('[data-modal-content]');
        if (scrollContainer && content) {
            scrollContainer.addEventListener('mousedown', function(e) {
                if (!content.contains(e.target)) closeModal(modal);
            });
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        if (!activeModal) return;
        closeModal(activeModal);
    });

    function initStorageDetailHover() {
        const storageModal = document.querySelector('[data-modal="storage-detail"]');
        if (!storageModal) return;

        const barRoot = storageModal.querySelector('[data-storage-bar-root]');
        if (!barRoot) return;

        const scrollContainer = storageModal.querySelector('[data-modal-scroll]');
        const segments = barRoot.querySelectorAll('[data-storage-segment]');
        const legends = storageModal.querySelectorAll('[data-storage-legend]');

        if (segments.length === 0) return;

        let activeKey = null;

        function ensureTooltipPortal() {
            let portal = document.querySelector('[data-storage-tooltip-portal]');
            if (!portal) {
                portal = document.createElement('div');
                portal.setAttribute('data-storage-tooltip-portal', '1');
                portal.className = 'fixed z-[9999] left-0 top-0 -translate-x-1/2 -translate-y-full pointer-events-none';
                portal.innerHTML = '<div class="relative opacity-0 translate-y-1 transition-all duration-150 ease-out" data-storage-tooltip-bubble><div class="max-w-[calc(100vw-16px)] rounded-full bg-gray-900/90 text-white px-3 py-1.5 text-xs font-medium shadow-lg ring-1 ring-white/10 backdrop-blur"><span class="block whitespace-nowrap overflow-hidden text-ellipsis" data-storage-tooltip-text></span></div><div class="absolute top-full -translate-x-1/2" data-storage-tooltip-arrow aria-hidden="true"><div class="h-0 w-0 border-x-[7px] border-x-transparent border-t-[7px] border-t-white/10"></div><div class="absolute left-1/2 top-0 -translate-x-1/2 -translate-y-px h-0 w-0 border-x-[6px] border-x-transparent border-t-[6px] border-t-gray-900/90"></div></div></div>';
                document.body.appendChild(portal);
            }
            const bubble = portal.querySelector('[data-storage-tooltip-bubble]');
            const text = portal.querySelector('[data-storage-tooltip-text]');
            const arrow = portal.querySelector('[data-storage-tooltip-arrow]');
            if (!bubble || !text || !arrow) return null;
            return { portal, bubble, text, arrow };
        }

        function clearActive() {
            activeKey = null;
            const tooltip = ensureTooltipPortal();
            if (tooltip) {
                tooltip.bubble.classList.add('opacity-0', 'translate-y-1');
                tooltip.bubble.classList.remove('opacity-100', 'translate-y-0');
            }

            segments.forEach(seg => {
                seg.classList.remove('opacity-40', 'brightness-110', 'shadow-[0_0_0_2px_rgba(59,130,246,0.45)]', 'scale-y-125');
                seg.classList.add('opacity-100');
            });

            legends.forEach(legend => {
                const text = legend.querySelector('[data-storage-legend-text]');
                const dot = legend.querySelector('[data-storage-legend-dot]');
                if (!text) return;
                text.classList.remove('text-gray-900', 'font-semibold', 'scale-110');
                if (dot) dot.classList.remove('scale-150');
            });
        }

        function positionTooltipForSegment(segment, tooltipRef) {
            const segRect = segment.getBoundingClientRect();
            const tooltip = tooltipRef || ensureTooltipPortal();
            if (!tooltip) return;
            const viewportWidth = window.innerWidth || document.documentElement.clientWidth || 0;
            const bubbleRect = tooltip.bubble.getBoundingClientRect();
            const halfWidth = bubbleRect.width / 2;
            const minX = halfWidth + 8;
            const maxX = viewportWidth - halfWidth - 8;
            const desiredX = segRect.left + segRect.width / 2;
            const x = Math.max(minX, Math.min(maxX, desiredX));
            const minY = bubbleRect.height + 12;
            const y = Math.max(minY, segRect.top - 2);
            const maxArrowShift = Math.max(0, halfWidth - 12);
            const arrowShift = Math.max(-maxArrowShift, Math.min(maxArrowShift, desiredX - x));
            tooltip.portal.style.left = `${x}px`;
            tooltip.portal.style.top = `${y}px`;
            tooltip.arrow.style.left = `calc(50% + ${arrowShift}px)`;
        }

        function setActive(key) {
            if (!key) return clearActive();
            const esc = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape : (v) => v;
            const segment = barRoot.querySelector(`[data-storage-segment="${esc(key)}"]`);
            if (!segment) return clearActive();

            activeKey = key;

            const label = segment.getAttribute('data-label') || '';
            const size = segment.getAttribute('data-size') || '';
            const percent = segment.getAttribute('data-percent') || '';
            const tooltip = ensureTooltipPortal();
            if (!tooltip) return;
            tooltip.text.textContent = `${label} · ${size} · ${percent}%`;

            positionTooltipForSegment(segment, tooltip);

            tooltip.bubble.classList.remove('opacity-0', 'translate-y-1');
            tooltip.bubble.classList.add('opacity-100', 'translate-y-0');

            segments.forEach(seg => {
                const segKey = seg.getAttribute('data-storage-segment');
                if (segKey === key) {
                    seg.classList.remove('opacity-40');
                    seg.classList.add('opacity-100', 'brightness-110', 'shadow-[0_0_0_2px_rgba(59,130,246,0.45)]', 'scale-y-125');
                } else {
                    seg.classList.remove('brightness-110', 'shadow-[0_0_0_2px_rgba(59,130,246,0.45)]', 'scale-y-125');
                    seg.classList.add('opacity-40');
                }
            });

            legends.forEach(legend => {
                const legendKey = legend.getAttribute('data-storage-legend');
                const text = legend.querySelector('[data-storage-legend-text]');
                const dot = legend.querySelector('[data-storage-legend-dot]');
                if (!text) return;
                if (legendKey === key) {
                    text.classList.add('text-gray-900', 'font-semibold', 'scale-110');
                    if (dot) dot.classList.add('scale-150');
                } else {
                    text.classList.remove('text-gray-900', 'font-semibold', 'scale-110');
                    if (dot) dot.classList.remove('scale-150');
                }
            });
        }

        segments.forEach(seg => {
            seg.addEventListener('mouseenter', () => setActive(seg.getAttribute('data-storage-segment')));
            seg.addEventListener('mouseleave', clearActive);
        });

        legends.forEach(legend => {
            legend.addEventListener('mouseenter', () => setActive(legend.getAttribute('data-storage-legend')));
            legend.addEventListener('mouseleave', clearActive);
        });

        barRoot.addEventListener('mouseleave', clearActive);

        window.addEventListener('resize', () => {
            if (!activeKey) return;
            const esc = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape : (v) => v;
            const segment = barRoot.querySelector(`[data-storage-segment="${esc(activeKey)}"]`);
            if (!segment) return;
            positionTooltipForSegment(segment);
        }, { passive: true });

        if (scrollContainer) {
            scrollContainer.addEventListener('scroll', () => {
                if (!activeKey) return;
                const esc = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape : (v) => v;
                const segment = barRoot.querySelector(`[data-storage-segment="${esc(activeKey)}"]`);
                if (!segment) return;
                positionTooltipForSegment(segment);
            }, { passive: true });
        }

        clearActive();
    }

    initStorageDetailHover();
})();
</script>
