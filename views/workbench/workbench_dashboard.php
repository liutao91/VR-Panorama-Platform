<?php
$userPerms = is_array($currentUser['permissions'] ?? null) ? $currentUser['permissions'] : [];
$hasAllPermission = !empty($userPerms['all']);
$hasCreatePermission = $hasAllPermission || !empty($userPerms['create']);
$canAccess = function (?string $requiredPerm = null) use ($hasAllPermission, $hasCreatePermission, $userPerms): bool {
    if (!$hasCreatePermission) {
        return false;
    }
    if ($requiredPerm === null || $requiredPerm === '') {
        return true;
    }
    return $hasAllPermission || !empty($userPerms[$requiredPerm]);
};

$sections = [
    [
        'title' => '作品管理',
        'desc' => '创建与管理你的作品项目。',
        'items' => [
            [
                'key' => 'panorama',
                'label' => '全景漫游',
                'icon' => 'fa-globe',
                'desc' => '创建全景漫游项目，编辑场景、热点、音乐与字幕。',
                'perm' => null,
            ],
            [
                'key' => 'recycle',
                'label' => '回收站',
                'icon' => 'fa-trash',
                'desc' => '查看已删除内容，支持恢复或彻底删除。',
                'perm' => null,
            ],
        ],
    ],
    [
        'title' => '素材管理',
        'desc' => '上传并管理作品中使用的素材资源。',
        'items' => [
            [
                'key' => 'pano-image',
                'label' => '全景图片',
                'icon' => 'fa-earth-americas',
                'desc' => '上传全景图素材，用于场景画面与预览。',
                'perm' => 'create_image',
            ],
            [
                'key' => 'image',
                'label' => '图片',
                'icon' => 'fa-image',
                'desc' => '上传普通图片素材，用于热点与文章内容。',
                'perm' => 'create_image',
            ],
            [
                'key' => 'video',
                'label' => '视频',
                'icon' => 'fa-video',
                'desc' => '上传视频素材，用于热点弹窗与内容展示。',
                'perm' => 'create_video',
            ],
            [
                'key' => 'audio',
                'label' => '音频',
                'icon' => 'fa-music',
                'desc' => '上传音频素材，用于背景音乐与音效。',
                'perm' => 'create_audio',
            ],
            [
                'key' => 'article',
                'label' => '文章',
                'icon' => 'fa-file-lines',
                'desc' => '编辑文章内容，用于热点信息与内容页。',
                'perm' => 'create_article',
            ],
        ],
    ],
];
?>

<div class="flex-1 min-h-0 overflow-y-auto p-5 md:p-8">
    <div class="w-full">
        
        <!-- Welcome Header -->
        <div class="mb-8">
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 flex items-center gap-2.5">
                <i class="fa-solid fa-layer-group text-primary text-lg"></i>
                欢迎使用工作台
            </h1>
            <p class="mt-2 text-sm text-gray-500 max-w-3xl leading-relaxed">
                在这里您可以高效地管理全景漫游项目，轻松上传并维护各类素材资源，打造出色的沉浸式体验。
            </p>
        </div>

        <div class="space-y-10">
            <?php foreach ($sections as $section): ?>
            <div>
                <!-- Section Header -->
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-1.5 h-6 bg-primary rounded-full shadow-sm"></div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 tracking-tight"><?php echo htmlspecialchars((string) $section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars((string) $section['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                
                <!-- Section Grid -->
                <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-5">
                    <?php foreach (($section['items'] ?? []) as $item): ?>
                        <?php
                            $key = (string) ($item['key'] ?? '');
                            $label = (string) ($item['label'] ?? '');
                            $icon = (string) ($item['icon'] ?? 'fa-circle');
                            $desc = (string) ($item['desc'] ?? '');
                            $perm = isset($item['perm']) ? (string) ($item['perm'] ?? '') : '';
                            $allowed = $canAccess($perm !== '' ? $perm : null);
                            $href = $allowed ? $workbenchUrl($key) : '';
                        ?>
                        <?php if ($allowed): ?>
                            <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="group relative bg-white border border-gray-100 rounded-2xl p-3.5 sm:p-6 hover:border-primary/30 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col h-full overflow-hidden">
                                <div class="absolute inset-0 bg-gradient-to-br from-primary/[0.03] to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                
                                <div class="relative z-10 flex items-start gap-3 sm:gap-4 mb-3 sm:mb-4">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center flex-shrink-0 group-hover:scale-110 group-hover:bg-primary group-hover:text-white transition-all duration-300 shadow-sm">
                                        <i class="fa-solid <?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?> text-lg sm:text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1 pt-1 sm:pt-1.5 flex justify-between items-center gap-2">
                                        <div class="min-w-0 flex-1 text-[13px] sm:text-base font-bold text-gray-900 leading-5 whitespace-nowrap overflow-hidden text-ellipsis group-hover:text-primary transition-colors"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="text-gray-300 group-hover:text-primary transition-all duration-300 flex-shrink-0 transform group-hover:translate-x-1">
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="relative z-10 text-[13px] sm:text-sm text-gray-500 leading-5 sm:leading-relaxed break-words group-hover:text-gray-600 transition-colors mt-auto">
                                    <?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </a>
                        <?php else: ?>
                            <div class="relative bg-gray-50/50 border border-gray-100 rounded-2xl p-3.5 sm:p-6 flex flex-col h-full overflow-hidden grayscale-[50%]">
                                <div class="relative z-10 flex items-start gap-3 sm:gap-4 mb-3 sm:mb-4">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gray-200/50 text-gray-400 flex items-center justify-center flex-shrink-0">
                                        <i class="fa-solid <?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?> text-lg sm:text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1 pt-1 sm:pt-1.5 flex justify-between items-center gap-2">
                                        <div class="min-w-0 flex-1 text-[13px] sm:text-base font-bold text-gray-500 leading-5 whitespace-nowrap overflow-hidden text-ellipsis"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <span class="text-[10px] sm:text-[11px] px-1.5 sm:px-2 py-0.5 rounded-full bg-gray-200 text-gray-500 font-medium whitespace-nowrap">无权限</span>
                                    </div>
                                </div>
                                <div class="relative z-10 text-[13px] sm:text-sm text-gray-400 leading-5 sm:leading-relaxed break-words mt-auto">
                                    <?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
    </div>
</div>
