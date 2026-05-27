<?php
$profileTab = (string) ($_GET['tab'] ?? 'profile');
if ($profileTab !== 'membership') {
    $profileTab = 'profile';
}
$profileBaseUrl = $routeUrl('/profile');
$profileTabUrl = $profileBaseUrl;
$membershipTabUrl = $profileBaseUrl . (str_contains($profileBaseUrl, '?') ? '&' : '?') . 'tab=membership';
$currentProfileGroupIconClass = trim((string) ($currentGroupIconClass ?? ''));
if ($currentProfileGroupIconClass === '') {
    $currentProfileGroupIconClass = 'fa-solid fa-user';
}
$profileNavItems = [
    'profile' => ['icon' => 'fa-user-gear', 'label' => '个人中心'],
    'membership' => ['icon' => 'fa-crown', 'label' => '会员服务'],
];
$permissionLabels = [
    'create' => '创建/管理全景方案',
    'create_image' => '上传普通图片',
    'create_video' => '上传视频',
    'create_audio' => '上传音频',
    'create_article' => '创建文章',
];
$membershipPermissionKeys = ['create', 'create_image', 'create_video', 'create_audio', 'create_article'];
$membershipGroups = [];
if (isset($userService) && is_object($userService) && method_exists($userService, 'listGroups')) {
    try {
        $allGroups = $userService->listGroups();
        foreach ($allGroups as $groupItem) {
            $groupPermissions = is_array($groupItem['permissions'] ?? null) ? $groupItem['permissions'] : [];
            $groupId = (int) ($groupItem['id'] ?? 0);
            $isSuperGroup = $groupId === 1 || !empty($groupPermissions['all']);
            $hasManageUsersPermission = !empty($groupPermissions['manage_users']);
            $hasManageSettingsPermission = !empty($groupPermissions['manage_settings']);
            if ($isSuperGroup || $hasManageUsersPermission || $hasManageSettingsPermission) {
                continue;
            }
            $groupIconKey = trim((string) ($groupItem['icon'] ?? ''));
            $groupItem['icon_class'] = $groupIconKey !== '' ? ('fa-solid fa-' . $groupIconKey) : 'fa-solid fa-user';
            $groupItem['visible_permissions'] = [];
            foreach ($membershipPermissionKeys as $permissionKey) {
                $groupItem['visible_permissions'][] = [
                    'label' => $permissionLabels[$permissionKey] ?? (string) $permissionKey,
                    'enabled' => !empty($groupPermissions[$permissionKey]),
                ];
            }
            $membershipGroups[] = $groupItem;
        }
    } catch (Throwable $throwable) {
        $membershipGroups = [];
    }
}
?>
<style>
    .profile-page button:not(:disabled) {
        cursor: pointer;
    }
</style>
<div class="profile-page w-full flex-grow flex flex-col min-h-0" style="flex: 1 1 0%; display: flex; flex-direction: column; min-height: 0;">
    <div class="flex flex-1 bg-white rounded-lg sm:rounded-xl shadow-md overflow-hidden min-h-0">
        <aside class="hidden xl:block w-[160px] flex-shrink-0 bg-white border-r border-gray-100/70 h-full overflow-y-auto">
            <div class="h-full flex flex-col">
                <div class="p-2.5 sm:p-6 text-center border-b border-gray-100">
                    <div class="relative w-12 h-12 sm:w-16 sm:h-16 rounded-full bg-white mx-auto mb-2 sm:mb-3 shadow-lg overflow-hidden">
                        <?php if (!empty($currentUser['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                        <?php else: ?>
                            <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                <i class="fa-solid fa-user text-xl sm:text-2xl text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-800 truncate"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
                    <?php if (!empty($currentUser['group_color'])): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit mt-1.5" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><i class="<?php echo htmlspecialchars($currentProfileGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit mt-1.5"><i class="<?php echo htmlspecialchars($currentProfileGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>
                <nav class="p-4 space-y-1">
                    <a href="<?php echo htmlspecialchars($profileTabUrl, ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $profileTab === 'profile' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base">
                        <i class="fa <?php echo htmlspecialchars($profileNavItems['profile']['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                        <span><?php echo htmlspecialchars($profileNavItems['profile']['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                    <a href="<?php echo htmlspecialchars($membershipTabUrl, ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $profileTab === 'membership' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base">
                        <i class="fa <?php echo htmlspecialchars($profileNavItems['membership']['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                        <span><?php echo htmlspecialchars($profileNavItems['membership']['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                </nav>
                <div class="mt-auto p-4 border-t border-gray-100">
                    <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                        <button type="submit" class="w-full flex items-center px-3 py-2.5 rounded-lg transition-colors text-sm text-red-500 hover:bg-red-50 hover:text-red-600 text-left cursor-pointer bg-transparent border-0">
                            <i class="fa-solid fa-right-from-bracket w-4 text-center text-sm mr-2 inline-block"></i>
                            <span>退出登录</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>
        <section class="flex-1 min-w-0 flex flex-col bg-white h-full">
            <div class="xl:hidden sticky top-0 z-30 bg-gradient-to-r from-primary to-secondary shadow-sm">
                <div class="px-4 py-2.5">
                    <div class="relative" data-dropdown-root>
                        <div class="flex items-center justify-between gap-3 cursor-pointer" data-dropdown-trigger aria-expanded="false">
                            <div class="min-w-0 inline-flex items-center gap-2 text-base font-semibold text-white truncate">
                                <i class="fa-solid fa-user-gear text-white text-base w-4 text-center inline-block"></i>
                                <span class="truncate"><?php echo htmlspecialchars($profileTab === 'membership' ? '会员' : '个人中心', ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="px-3 h-9 rounded-lg border border-white/30 text-white hover:bg-white/20 transition-colors inline-flex items-center justify-center gap-2 flex-shrink-0">
                                <i class="fa-solid fa-bars text-base"></i>
                                <span class="text-sm">菜单</span>
                            </div>
                        </div>
                        <div class="hidden absolute right-0 top-full mt-2 w-max max-w-[90vw] whitespace-nowrap rounded-xl border border-gray-100 bg-white shadow-lg p-3 space-y-2 z-50 opacity-0 invisible pointer-events-none transition-all duration-200" data-dropdown-panel>
                            <div class="space-y-1">
                                <a href="<?php echo htmlspecialchars($profileTabUrl, ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $profileTab === 'profile' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base">
                                    <i class="fa <?php echo htmlspecialchars($profileNavItems['profile']['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                                    <span><?php echo htmlspecialchars($profileNavItems['profile']['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </a>
                                <a href="<?php echo htmlspecialchars($membershipTabUrl, ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $profileTab === 'membership' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base">
                                    <i class="fa <?php echo htmlspecialchars($profileNavItems['membership']['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                                    <span><?php echo htmlspecialchars($profileNavItems['membership']['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-0 flex-1 overflow-y-auto">
                <div class="p-4 sm:p-6 border-b border-gray-100">
                    <h3 class="text-xl font-bold text-gray-800"><?php echo $profileTab === 'membership' ? '会员服务' : '个人中心'; ?></h3>
                    <p class="text-sm text-gray-500 mt-1"><?php echo $profileTab === 'membership' ? '了解不同用户组的创作特权，并使用兑换码升级您的用户组。' : '管理您的个人信息和账户设置'; ?></p>
                </div>
                <div class="p-4 sm:p-6">
                    <?php if ($profileTab === 'membership'): ?>
                        <?php if (empty($membershipGroups)): ?>
                            <div class="border border-gray-200 rounded-xl p-8 text-center text-gray-500">暂无可展示的会员用户组</div>
                        <?php else: ?>
                            <div class="mb-3 flex flex-col gap-2 text-sm text-gray-500">
                                <div class="flex flex-wrap items-center gap-2">
                                <span>您当前所属用户组：</span>
                                <?php if (!empty($currentUser['group_color'])): ?>
                                    <span class="inline-flex items-center px-3.5 py-1.5 rounded text-base font-medium" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><i class="<?php echo htmlspecialchars($currentProfileGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1 text-base"></i><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-3.5 py-1.5 rounded text-base font-medium bg-gray-100 text-gray-600"><i class="<?php echo htmlspecialchars($currentProfileGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1 text-base"></i><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                                <?php 
                                $expData = null;
                                $pendingQueueRows = [];
                                if ($currentUser) {
                                    if (is_object($userService) && method_exists($userService, 'ensureRedemptionTables')) {
                                        $userService->ensureRedemptionTables();
                                    }
                                    $pdo = (new \ReflectionObject($userService))->getProperty('pdo');
                                    $pdo->setAccessible(true);
                                    $dbPdo = $pdo->getValue($userService);
                                    $expStmt = $dbPdo->prepare("SELECT u.membership_expires_at, u.pending_target_group_id, u.pending_effective_at, u.pending_expires_at, pg.name AS pending_group_name FROM users u LEFT JOIN user_groups pg ON u.pending_target_group_id = pg.id WHERE u.id = ?");
                                    $expStmt->execute([$currentUser['id']]);
                                    $expData = $expStmt->fetch(\PDO::FETCH_ASSOC);
                                    $queueStmt = $dbPdo->prepare("SELECT q.target_group_id, q.effective_at, q.expires_at, g.name AS target_group_name FROM user_pending_memberships q LEFT JOIN user_groups g ON q.target_group_id = g.id WHERE q.user_id = ? ORDER BY q.effective_at ASC, q.id ASC LIMIT 5");
                                    $queueStmt->execute([$currentUser['id']]);
                                    $pendingQueueRows = $queueStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                                }
                                ?>
                                <?php if ($expData && !empty($expData['membership_expires_at'])): ?>
                                    <div class="mt-1 mb-2 w-full">
                                        <span class="text-xs bg-amber-50 text-amber-600 px-2 py-1 rounded border border-amber-100">
                                            <i class="fa-regular fa-clock mr-1"></i><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?> 到期时间：<?php echo date('Y-m-d H:i', strtotime($expData['membership_expires_at'])); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($expData && !empty($expData['pending_target_group_id']) && !empty($expData['pending_effective_at']) && !empty($expData['pending_expires_at'])): ?>
                                    <div class="mb-2 w-full">
                                        <span class="text-xs bg-blue-50 text-blue-600 px-2 py-1 rounded border border-blue-100">
                                            <i class="fa-regular fa-hourglass-half mr-1"></i>下一阶段：<?php echo htmlspecialchars((string) ($expData['pending_group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?> 生效时间：<?php echo date('Y-m-d H:i', strtotime($expData['pending_effective_at'])); ?>，到期时间：<?php echo date('Y-m-d H:i', strtotime($expData['pending_expires_at'])); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($pendingQueueRows)): ?>
                                    <?php foreach ($pendingQueueRows as $pendingQueueIndex => $pendingQueueRow): ?>
                                        <div class="mb-2 w-full">
                                            <span class="text-xs bg-indigo-50 text-indigo-600 px-2 py-1 rounded border border-indigo-100">
                                                <i class="fa-regular fa-calendar-plus mr-1"></i>后续阶段<?php echo (int)$pendingQueueIndex + 2; ?>：<?php echo htmlspecialchars((string) ($pendingQueueRow['target_group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?> 生效时间：<?php echo date('Y-m-d H:i', strtotime((string)$pendingQueueRow['effective_at'])); ?>，到期时间：<?php echo date('Y-m-d H:i', strtotime((string)$pendingQueueRow['expires_at'])); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </div>
                                <span>全部用户组：<?php echo count($membershipGroups); ?> 个</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                <?php foreach ($membershipGroups as $membershipGroup): ?>
                                    <div class="border border-gray-200 rounded-xl p-3 bg-white flex flex-col items-center text-center transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                                        <div class="w-full flex items-start justify-end min-h-5">
                                            <?php if (!empty($membershipGroup['disabled'])): ?>
                                                <span class="text-xs text-red-500">已禁用</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-1">
                                                <?php if (!empty($membershipGroup['color'])): ?>
                                                    <span class="inline-flex items-center px-3 py-1 rounded text-base font-semibold" style="background-color: <?php echo htmlspecialchars((string) $membershipGroup['color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $membershipGroup['color'], ENT_QUOTES, 'UTF-8'); ?>;">
                                                        <i class="<?php echo htmlspecialchars((string) $membershipGroup['icon_class'], ENT_QUOTES, 'UTF-8'); ?> mr-1 text-base"></i><?php echo htmlspecialchars((string) $membershipGroup['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-3 py-1 rounded text-base font-semibold bg-gray-100 text-gray-600">
                                                        <i class="<?php echo htmlspecialchars((string) $membershipGroup['icon_class'], ENT_QUOTES, 'UTF-8'); ?> mr-1 text-base"></i><?php echo htmlspecialchars((string) $membershipGroup['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                <?php endif; ?>
                                        </div>
                                        <ul class="mt-4 w-full space-y-1 text-center">
                                            <?php if (!empty($membershipGroup['visible_permissions'])): ?>
                                                <?php foreach ($membershipGroup['visible_permissions'] as $permissionItem): ?>
                                                    <li class="text-sm leading-6 <?php echo !empty($permissionItem['enabled']) ? 'text-gray-600 font-medium' : 'text-gray-400 line-through'; ?>">
                                                        <?php echo htmlspecialchars((string) ($permissionItem['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <li class="text-sm text-gray-400">无额外权限</li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- 兑换码功能 -->
                            <div class="mt-8 border-t border-gray-100 pt-8">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fa-solid fa-ticket text-primary mr-2"></i>
                                    兑换码
                                </h3>
                                <p class="text-sm text-gray-500 mb-4">输入兑换码，升级或切换您的用户组。</p>
                                <form id="redeem-form" action="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="flex items-center gap-3 max-w-md">
                                    <input type="hidden" name="action" value="redeem_code">
                                    <input type="hidden" name="force_extend" id="redeem-force-extend" value="0">
                                    <input type="hidden" name="force_stack_confirm" id="redeem-force-stack-confirm" value="0">
                                    <input type="text" name="code" placeholder="请输入兑换码" required class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
                                    <button type="submit" class="px-6 py-2 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors flex items-center gap-2">
                                        <i class="fa-solid fa-gift"></i> 兑换
                                    </button>
                                </form>
                                <div id="redeem-extend-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
                                    <div id="redeem-extend-content" class="bg-white rounded-lg p-6 max-w-sm w-full mx-4 transform scale-95 opacity-0 transition-all duration-200">
                                        <div class="flex items-start justify-between mb-4">
                                            <h4 id="redeem-extend-title" class="text-base font-semibold text-gray-900">确认继续兑换</h4>
                                            <button type="button" id="redeem-extend-cancel-btn" class="text-gray-400 hover:text-gray-600">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                        <p id="redeem-extend-message" class="text-sm text-gray-600 mb-5">您当前已经是该用户组，是否继续使用以延长当前用户组的权限时长？</p>
                                        <div id="redeem-stack-detail" class="hidden text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-lg p-3 mb-5 leading-6"></div>
                                        <div class="flex justify-end gap-3">
                                            <button type="button" id="redeem-extend-cancel" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 text-sm">取消</button>
                                            <button type="button" id="redeem-extend-confirm" class="px-4 py-2 bg-primary text-white rounded-md hover:bg-primary/90 text-sm">继续兑换</button>
                                        </div>
                                    </div>
                                </div>
                                <?php
                                $myRedeemRecords = [];
                                if (!empty($dbPdo) && !empty($currentUser['id'])) {
                                    $recordStmt = $dbPdo->prepare('SELECT code, target_group_id, fallback_group_id, duration_days, used_at, effect_type, effect_expires_at, g1.name AS target_group_name, g2.name AS fallback_group_name FROM redemption_codes c LEFT JOIN user_groups g1 ON c.target_group_id = g1.id LEFT JOIN user_groups g2 ON c.fallback_group_id = g2.id WHERE c.used_by_user_id = ? ORDER BY c.used_at DESC, c.id DESC LIMIT 20');
                                    $recordStmt->execute([(int)$currentUser['id']]);
                                    $myRedeemRecords = $recordStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                                }
                                ?>
                                <?php if (!empty($myRedeemRecords)): ?>
                                <div class="mt-8 border-t border-gray-100 pt-8">
                                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                        <i class="fa-regular fa-clock text-primary mr-2"></i>
                                        使用记录
                                    </h3>
                                    <div class="space-y-3">
                                        <?php foreach ($myRedeemRecords as $record): ?>
                                        <?php
                                            $recordEffectType = ($record['effect_type'] ?? '') === 'renew' ? '续期' : (($record['effect_type'] ?? '') === 'upgrade' ? '升级用户组' : (($record['effect_type'] ?? '') === 'pending_upgrade' ? '待生效升级' : (($record['effect_type'] ?? '') === 'pending_renew' ? '待生效续期' : (($record['effect_type'] ?? '') === 'queued_upgrade' ? '后续阶段升级' : (($record['effect_type'] ?? '') === 'queued_renew' ? '后续阶段续期' : '-')))));
                                            $recordUsedAt = !empty($record['used_at']) ? date('Y-m-d H:i:s', strtotime((string)$record['used_at'])) : '-';
                                            $recordExpiresAt = !empty($record['effect_expires_at']) ? date('Y-m-d H:i', strtotime((string)$record['effect_expires_at'])) : '-';
                                        ?>
                                        <div class="border border-gray-200 rounded-lg p-3 bg-white">
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="font-mono text-xs text-gray-600 bg-gray-50 px-2 py-1 rounded"><?php echo htmlspecialchars((string)($record['code'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="text-xs text-gray-500"><?php echo htmlspecialchars($recordUsedAt, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-gray-600">
                                                <div>目标用户组：<span class="font-medium text-gray-800"><?php echo htmlspecialchars((string)($record['target_group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span></div>
                                                <div>到期恢复至：<span class="font-medium text-gray-800"><?php echo htmlspecialchars((string)($record['fallback_group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span></div>
                                                <div>操作类型：<span class="font-medium text-gray-800"><?php echo htmlspecialchars($recordEffectType, ENT_QUOTES, 'UTF-8'); ?></span></div>
                                                <div>有效天数：<span class="font-medium text-gray-800"><?php echo (int)$record['duration_days']; ?> 天</span></div>
                                                <div class="sm:col-span-2">到期时间：<span class="font-medium text-gray-800"><?php echo htmlspecialchars($recordExpiresAt, ENT_QUOTES, 'UTF-8'); ?></span></div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php
                        $profileUsernameEditable = (($siteSettings['profile_username_editable'] ?? '1') === '1');
                        $profileEmailEditable = (($siteSettings['profile_email_editable'] ?? '1') === '1');
                        ?>
                        <form id="profile-form" action="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" enctype="multipart/form-data" class="space-y-6" autocomplete="off">
                            <div class="border-b border-gray-100 pb-6">
                                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fa-solid fa-circle-user text-primary mr-2"></i>
                                    头像设置
                                </h2>
                                <div class="flex items-start gap-6">
                                    <div id="avatar-preview-wrapper" class="relative group w-24 h-24">
                                        <div class="relative w-24 h-24 rounded-full bg-white shadow-lg overflow-hidden">
                                            <img id="avatar-preview-image" src="<?php echo htmlspecialchars((string) ($currentUser['avatar'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="absolute inset-0 block w-full h-full object-fill <?php echo empty($currentUser['avatar']) ? 'hidden' : ''; ?>">
                                            <div id="avatar-preview-fallback" class="absolute inset-0 flex items-center justify-center bg-gradient-to-r from-primary to-secondary <?php echo !empty($currentUser['avatar']) ? 'hidden' : ''; ?>">
                                                <i class="fa-solid fa-user text-3xl text-white"></i>
                                            </div>
                                        </div>
                                        <button type="button" id="avatar-delete-btn" title="删除头像" aria-label="删除头像" style="transform: translate(-5px, 5px);" class="absolute top-0 right-0 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs opacity-100 sm:opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-600 shadow-sm cursor-pointer <?php echo empty($currentUser['avatar']) ? 'hidden' : ''; ?>">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                    <div class="flex-1">
                                        <div class="space-y-3">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2">上传新头像</label>
                                                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary file:text-white hover:file:bg-primary/90">
                                                <p class="mt-1 text-xs text-gray-500">
                                                    支持 JPG、PNG、GIF、WebP 格式
                                                    <?php if (!empty($siteSettings['avatar_max_size'])): ?>
                                                        ，最大 <?php echo htmlspecialchars($siteSettings['avatar_max_size'], ENT_QUOTES, 'UTF-8'); ?> MB
                                                    <?php endif; ?>
                                                    <?php if (!empty($siteSettings['avatar_max_size_pixel'])): ?>
                                                        ，超过 <?php echo htmlspecialchars($siteSettings['avatar_max_size_pixel'], ENT_QUOTES, 'UTF-8'); ?> 像素将被压缩
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                            <input type="hidden" id="remove_avatar" name="remove_avatar" value="0">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="border-b border-gray-100 pb-6">
                                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fa-solid fa-id-card text-primary mr-2"></i>
                                    基本信息
                                </h2>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">用户名</label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-user text-gray-400"></i>
                                            </div>
                                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg transition-colors <?php echo $profileUsernameEditable ? 'focus:ring-2 focus:ring-primary/50 focus:border-primary' : 'bg-gray-100 text-gray-500 cursor-not-allowed'; ?>" <?php echo $profileUsernameEditable ? 'required' : 'readonly'; ?> autocomplete="username">
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500">用于登录和展示</p>
                                    </div>
                                    <div>
                                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">邮箱地址</label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-envelope text-gray-400"></i>
                                            </div>
                                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars((string) ($currentUser['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg transition-colors <?php echo $profileEmailEditable ? 'focus:ring-2 focus:ring-primary/50 focus:border-primary' : 'bg-gray-100 text-gray-500 cursor-not-allowed'; ?>" <?php echo $profileEmailEditable ? 'required' : 'readonly'; ?> autocomplete="username">
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500">用于接收通知与找回密码</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">注册时间</label>
                                        <div class="px-4 py-2 bg-gray-50 rounded-lg text-gray-600 border border-gray-200 text-sm">
                                            <?php echo !empty($currentUser['created_at']) ? htmlspecialchars((string) $currentUser['created_at'], ENT_QUOTES, 'UTF-8') : '-'; ?>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">用户组</label>
                                        <div class="px-4 py-2 bg-gray-50 rounded-lg text-gray-600 border border-gray-200 text-sm">
                                            <?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="border-b border-gray-100 pb-6">
                                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fa-solid fa-lock text-primary mr-2"></i>
                                    修改密码
                                </h2>
                                <div class="space-y-4">
                                    <div>
                                        <label for="current_password_display" class="block text-sm font-medium text-gray-700 mb-1">当前密码</label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fa-solid fa-key text-gray-400"></i>
                                            </div>
                                            <input type="password" id="current_password_display" name="current_password_display" autocomplete="new-password" autocapitalize="none" spellcheck="false" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/50 focus:border-primary transition-colors" placeholder="修改密码时必填">
                                            <input type="hidden" id="current_password" name="current_password" value="">
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">新密码</label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <i class="fa-solid fa-lock text-gray-400"></i>
                                                </div>
                                                <input type="password" id="new_password" name="new_password" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/50 focus:border-primary transition-colors" autocomplete="new-password">
                                            </div>
                                        </div>
                                        <div>
                                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">确认新密码</label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <i class="fa-solid fa-circle-check text-gray-400"></i>
                                                </div>
                                                <input type="password" id="confirm_password" name="confirm_password" class="pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/50 focus:border-primary transition-colors" autocomplete="new-password">
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-500">若不修改密码，可留空</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-3">
                                <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors">保存修改</button>
                            </div>
                        </form>
                        <div id="avatar-delete-confirm-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
                            <div id="avatar-delete-confirm-content" class="bg-white rounded-lg p-6 max-w-sm w-full mx-4 transform scale-95 opacity-0 transition-all duration-200">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-gray-800">确认删除头像</h3>
                                    <button type="button" id="avatar-delete-confirm-cancel-btn" class="text-gray-400 hover:text-gray-600">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                                <p class="text-gray-600 mb-6">确定要删除当前头像吗？此操作不可恢复。</p>
                                <div class="flex justify-end gap-3">
                                    <button type="button" id="avatar-delete-confirm-cancel" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 text-sm">取消</button>
                                    <button type="button" id="avatar-delete-confirm-ok" class="px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600 text-sm">确认删除</button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</div>
<script>
(function(){
    var form = document.getElementById('profile-form');
    if (!form) return;
    var avatarInput = document.getElementById('avatar');
    var avatarPreviewImage = document.getElementById('avatar-preview-image');
    var avatarPreviewFallback = document.getElementById('avatar-preview-fallback');
    var avatarDeleteBtn = document.getElementById('avatar-delete-btn');
    var removeAvatarInput = document.getElementById('remove_avatar');
    var avatarDeleteConfirmModal = document.getElementById('avatar-delete-confirm-modal');
    var avatarDeleteConfirmContent = document.getElementById('avatar-delete-confirm-content');
    var avatarDeleteConfirmOk = document.getElementById('avatar-delete-confirm-ok');
    var avatarDeleteConfirmCancel = document.getElementById('avatar-delete-confirm-cancel');
    var avatarDeleteConfirmCancelBtn = document.getElementById('avatar-delete-confirm-cancel-btn');
    var currentPwdDisplay = document.getElementById('current_password_display');
    var currentPwdHidden = document.getElementById('current_password');
    var localAvatarPreviewUrl = '';
    function closeAvatarDeleteConfirm() {
        if (!avatarDeleteConfirmModal || !avatarDeleteConfirmContent) return;
        avatarDeleteConfirmContent.classList.remove('scale-100', 'opacity-100');
        avatarDeleteConfirmContent.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            avatarDeleteConfirmModal.classList.add('hidden');
        }, 200);
    }
    function openAvatarDeleteConfirm() {
        if (!avatarDeleteConfirmModal || !avatarDeleteConfirmContent) return;
        avatarDeleteConfirmModal.classList.remove('hidden');
        setTimeout(function() {
            avatarDeleteConfirmContent.classList.remove('scale-95', 'opacity-0');
            avatarDeleteConfirmContent.classList.add('scale-100', 'opacity-100');
        }, 10);
    }
    function updateAvatarDeleteButton() {
        if (!avatarDeleteBtn || !avatarPreviewImage) return;
        var hasAvatar = !avatarPreviewImage.classList.contains('hidden');
        avatarDeleteBtn.classList.toggle('hidden', !hasAvatar);
    }
    function showAvatarPreview(src) {
        if (!avatarPreviewImage || !avatarPreviewFallback) return;
        if (src) {
            avatarPreviewImage.src = src;
            avatarPreviewImage.classList.remove('hidden');
            avatarPreviewFallback.classList.add('hidden');
            updateAvatarDeleteButton();
            return;
        }
        avatarPreviewImage.classList.add('hidden');
        avatarPreviewFallback.classList.remove('hidden');
        updateAvatarDeleteButton();
    }
    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            if (!avatarInput.files || !avatarInput.files[0]) {
                return;
            }
            if (localAvatarPreviewUrl) {
                URL.revokeObjectURL(localAvatarPreviewUrl);
                localAvatarPreviewUrl = '';
            }
            localAvatarPreviewUrl = URL.createObjectURL(avatarInput.files[0]);
            showAvatarPreview(localAvatarPreviewUrl);
            if (removeAvatarInput) removeAvatarInput.value = '0';
        });
    }
    if (avatarDeleteBtn) {
        avatarDeleteBtn.addEventListener('click', function() {
            openAvatarDeleteConfirm();
        });
    }
    if (avatarDeleteConfirmOk) {
        avatarDeleteConfirmOk.addEventListener('click', function() {
            if (avatarInput) avatarInput.value = '';
            if (localAvatarPreviewUrl) {
                URL.revokeObjectURL(localAvatarPreviewUrl);
                localAvatarPreviewUrl = '';
            }
            if (removeAvatarInput) removeAvatarInput.value = '1';
            showAvatarPreview('');
            closeAvatarDeleteConfirm();
        });
    }
    if (avatarDeleteConfirmCancel) {
        avatarDeleteConfirmCancel.addEventListener('click', closeAvatarDeleteConfirm);
    }
    if (avatarDeleteConfirmCancelBtn) {
        avatarDeleteConfirmCancelBtn.addEventListener('click', closeAvatarDeleteConfirm);
    }
    form.addEventListener('submit', function(e){
        e.preventDefault();
        if (currentPwdDisplay && currentPwdHidden) {
            currentPwdHidden.value = currentPwdDisplay.value || '';
        }
        var formData = new FormData(form);
        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(function(res){ return res.json(); })
        .then(function(data){
            if (data.message && typeof window.showTwToast === 'function') {
                if (data.success) {
                    sessionStorage.setItem('tw_pending_toast', JSON.stringify({
                        type: 'success',
                        title: '成功',
                        message: data.message || ''
                    }));
                    window.location.reload();
                } else {
                    var title = '错误';
                    if (data.type === 'info') {
                        title = '提示';
                    } else if (data.type === 'warning') {
                        title = '警告';
                    }
                    window.showTwToast({ type: data.type || 'error', title: title, message: data.message || '' });
                }
            }
            if (data.user && data.user.username) {
                var nameEl = document.getElementById('workbench-username');
                if (nameEl) nameEl.textContent = data.user.username;
                if (Object.prototype.hasOwnProperty.call(data.user, 'avatar')) {
                    showAvatarPreview(data.user.avatar || '');
                    if (removeAvatarInput) removeAvatarInput.value = '0';
                }
            }
        })
        .catch(function(){
            if (typeof window.showTwToast === 'function') {
                window.showTwToast({ type: 'error', title: '错误', message: '请求失败，请稍后重试' });
            }
        });
    });
})();
</script>
<script>
(function(){
    var redeemForm = document.getElementById('redeem-form');
    if (!redeemForm) return;
    var forceExtendInput = document.getElementById('redeem-force-extend');
    var forceStackConfirmInput = document.getElementById('redeem-force-stack-confirm');
    var modal = document.getElementById('redeem-extend-modal');
    var modalContent = document.getElementById('redeem-extend-content');
    var modalTitle = document.getElementById('redeem-extend-title');
    var modalMessage = document.getElementById('redeem-extend-message');
    var stackDetail = document.getElementById('redeem-stack-detail');
    var confirmBtn = document.getElementById('redeem-extend-confirm');
    var cancelBtn = document.getElementById('redeem-extend-cancel');
    var closeBtn = document.getElementById('redeem-extend-cancel-btn');
    var pendingFormData = null;
    var modalMode = 'extend';

    function openModal(options) {
        if (!modal || !modalContent) return;
        if (modalTitle) modalTitle.textContent = options && options.title ? options.title : '确认继续兑换';
        if (modalMessage) modalMessage.textContent = options && options.message ? options.message : '';
        if (stackDetail) {
            if (options && Array.isArray(options.detailLines) && options.detailLines.length) {
                stackDetail.replaceChildren();
                options.detailLines.forEach(function(line, index) {
                    var row = document.createElement('div');
                    if (index === 0) {
                        row.className = 'font-medium text-gray-700 mb-1';
                        row.textContent = String(line && line.label ? line.label : '');
                    } else {
                        var label = document.createElement('span');
                        label.textContent = String(line && line.label ? line.label : '');
                        var value = document.createElement('span');
                        value.className = 'font-medium text-gray-800';
                        value.textContent = String(line && line.value ? line.value : '-');
                        row.appendChild(label);
                        row.appendChild(value);
                    }
                    stackDetail.appendChild(row);
                });
                stackDetail.classList.remove('hidden');
            } else {
                stackDetail.replaceChildren();
                stackDetail.classList.add('hidden');
            }
        }
        modal.classList.remove('hidden');
        setTimeout(function() {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeModal() {
        if (!modal || !modalContent) return;
        modalContent.classList.remove('scale-100', 'opacity-100');
        modalContent.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            modal.classList.add('hidden');
        }, 200);
    }

    function submitRedeem(formData) {
        var endpoint = window.location.pathname + window.location.search;
        return fetch(endpoint, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).then(function(res){
            return res.text().then(function(text){
                try {
                    return JSON.parse(text);
                } catch (e) {
                    return {
                        success: false,
                        type: 'error',
                        message: text && text.trim() ? text.trim() : '请求失败，请稍后重试'
                    };
                }
            });
        });
    }

    redeemForm.addEventListener('submit', function(e){
        e.preventDefault();
        if (forceExtendInput) forceExtendInput.value = '0';
        if (forceStackConfirmInput) forceStackConfirmInput.value = '0';
        var formData = new FormData(redeemForm);
        submitRedeem(formData).then(function(data){
            if (data.need_confirm) {
                pendingFormData = formData;
                modalMode = 'extend';
                openModal({
                    title: '确认继续兑换',
                    message: data.message || '您当前已经是该用户组，是否继续使用以延长当前用户组的权限时长？'
                });
                return;
            }
            if (data.need_stack_confirm) {
                pendingFormData = formData;
                modalMode = 'stack';
                openModal({
                    title: '确认阶段叠加',
                    message: data.message || '当前已有生效阶段，确认后将按阶段叠加。',
                    detailLines: [
                        { label: '本次叠加明细' },
                        { label: '新兑换用户组：', value: data.target_group_name || '未知' },
                        { label: '生效时间：', value: data.effective_at || '-' },
                        { label: '到期时间：', value: data.expires_at || '-' }
                    ]
                });
                return;
            }
            if (data.success) {
                if (typeof window.showTwToast === 'function') {
                    sessionStorage.setItem('tw_pending_toast', JSON.stringify({
                        type: 'success',
                        title: '成功',
                        message: data.message || '兑换成功'
                    }));
                }
                window.location.reload();
                return;
            }
            if (typeof window.showTwToast === 'function') {
                var title = data.type === 'warning' ? '警告' : (data.type === 'info' ? '提示' : '错误');
                window.showTwToast({ type: data.type || 'error', title: title, message: data.message || '兑换失败' });
            } else {
                alert(data.message || '兑换失败');
            }
        }).catch(function(){
            if (typeof window.showTwToast === 'function') {
                window.showTwToast({ type: 'error', title: '错误', message: '请求失败，请稍后重试' });
            } else {
                alert('请求失败，请稍后重试');
            }
        });
    });

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function(){
            closeModal();
            if (!pendingFormData) return;
            if (modalMode === 'extend') {
                pendingFormData.set('force_extend', '1');
                pendingFormData.set('force_stack_confirm', '0');
            } else {
                pendingFormData.set('force_extend', '0');
                pendingFormData.set('force_stack_confirm', '1');
            }
            submitRedeem(pendingFormData).then(function(data){
                if (data.need_confirm) {
                    pendingFormData.set('force_extend', '0');
                    pendingFormData.set('force_stack_confirm', '0');
                    modalMode = 'extend';
                    openModal({
                        title: '确认继续兑换',
                        message: data.message || '您当前已经是该用户组，是否继续使用以延长当前用户组的权限时长？'
                    });
                    return;
                }
                if (data.need_stack_confirm) {
                    pendingFormData.set('force_extend', '0');
                    pendingFormData.set('force_stack_confirm', '0');
                    modalMode = 'stack';
                    var confirmDetailHtml = '<div class="font-medium text-gray-700 mb-1">本次叠加明细</div>'
                        + '<div>新兑换用户组：<span class="font-medium text-gray-800">' + (data.target_group_name || '未知') + '</span></div>'
                        + '<div>生效时间：<span class="font-medium text-gray-800">' + (data.effective_at || '-') + '</span></div>'
                        + '<div>到期时间：<span class="font-medium text-gray-800">' + (data.expires_at || '-') + '</span></div>';
                    openModal({
                        title: '确认阶段叠加',
                        message: data.message || '当前已有生效阶段，确认后将按阶段叠加。',
                        detailHtml: confirmDetailHtml
                    });
                    return;
                }
                if (data.success) {
                    if (typeof window.showTwToast === 'function') {
                        sessionStorage.setItem('tw_pending_toast', JSON.stringify({
                            type: 'success',
                            title: '成功',
                            message: data.message || '兑换成功'
                        }));
                    }
                    window.location.reload();
                    return;
                }
                if (typeof window.showTwToast === 'function') {
                    var title = data.type === 'warning' ? '警告' : (data.type === 'info' ? '提示' : '错误');
                    window.showTwToast({ type: data.type || 'error', title: title, message: data.message || '兑换失败' });
                } else {
                    alert(data.message || '兑换失败');
                }
            }).catch(function(){
                if (typeof window.showTwToast === 'function') {
                    window.showTwToast({ type: 'error', title: '错误', message: '请求失败，请稍后重试' });
                } else {
                    alert('请求失败，请稍后重试');
                }
            }).finally(function(){
                pendingFormData = null;
                if (forceExtendInput) forceExtendInput.value = '0';
                if (forceStackConfirmInput) forceStackConfirmInput.value = '0';
                modalMode = 'extend';
            });
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function(){
            closeModal();
            pendingFormData = null;
            if (forceExtendInput) forceExtendInput.value = '0';
            if (forceStackConfirmInput) forceStackConfirmInput.value = '0';
            modalMode = 'extend';
        });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', function(){
            closeModal();
            pendingFormData = null;
            if (forceExtendInput) forceExtendInput.value = '0';
            if (forceStackConfirmInput) forceStackConfirmInput.value = '0';
            modalMode = 'extend';
        });
    }
})();
</script>
