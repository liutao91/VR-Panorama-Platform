<?php
$usersTab = $_GET['tab'] ?? 'users';
$navItems = [
    'users' => ['icon' => 'fa-user', 'label' => '用户管理'],
];

if ($currentUser['group_id'] == 1) {
    $navItems['groups'] = ['icon' => 'fa-users', 'label' => '用户组'];
    $navItems['redemption_codes'] = ['icon' => 'fa-ticket', 'label' => '兑换码'];
}

if ($usersTab === 'groups' && $currentUser['group_id'] != 1) {
    $usersTab = 'users';
}
if ($usersTab === 'redemption_codes' && $currentUser['group_id'] != 1) {
    $usersTab = 'users';
}

$usersUrl = static function (string $tabKey = 'users') use ($routeUrl): string {
    return $routeUrl('/users', ['tab' => $tabKey]);
};

$availableGroups = $userService->listAvailableGroups();
$isSuperAdmin = (int) ($currentUser['group_id'] ?? 0) === 1;
$assignableGroups = array_values(array_filter($availableGroups, static function (array $group) use ($isSuperAdmin): bool {
    if ((int) ($group['id'] ?? 0) === 1) {
        return false;
    }
    if ($isSuperAdmin) {
        return true;
    }
    $permissions = is_array($group['permissions'] ?? null) ? $group['permissions'] : [];
    if (!empty($permissions['all'])) {
        return false;
    }
    if (
        !empty($permissions['manage_users'])
        || !empty($permissions['manage_users_approve'])
        || !empty($permissions['manage_users_reject_blacklist'])
        || !empty($permissions['manage_users_unban'])
        || !empty($permissions['manage_users_edit'])
        || !empty($permissions['manage_users_delete'])
    ) {
        return false;
    }
    if (!empty($permissions['manage_settings'])) {
        return false;
    }
    return true;
}));
$userPermissions = is_array($currentUser['permissions'] ?? null) ? $currentUser['permissions'] : [];
$hasAllPermission = !empty($userPermissions['all']);
// 修复：不要让 manage_users 自动等同于拥有所有子权限，必须严格判断对应的子权限字段
$canApproveUser = $hasAllPermission || !empty($userPermissions['manage_users_approve']);
$canRejectBlacklistUser = $hasAllPermission || !empty($userPermissions['manage_users_reject_blacklist']);
$canUnbanUser = $hasAllPermission || !empty($userPermissions['manage_users_unban']);
$canEditUser = $hasAllPermission || !empty($userPermissions['manage_users_edit']);
$canToggleUserStatus = $hasAllPermission || !empty($userPermissions['manage_users_toggle_status']);
$canDeleteUser = $hasAllPermission || !empty($userPermissions['manage_users_delete']);
$groupIconOptions = [
    'user-shield' => 'user-shield（管理员）',
    'star' => 'star',
    'star-half-stroke' => 'star-half',
    'medal' => 'medal',
    'award' => 'award',
    'crown' => 'crown（VIP）',
    'gem' => 'gem（钻石）',
    'fire' => 'fire（活跃）',
    'bolt' => 'bolt（能量）',
    'shield-halved' => 'shield',
];
?>
<style>
    .users-page button:not(:disabled) {
        cursor: pointer;
    }
    #tw-modal button:not(:disabled) {
        cursor: pointer !important;
    }
    #tw-modal [role="button"]:not([aria-disabled="true"]) {
        cursor: pointer !important;
    }
    [id$="-modal"] button:not(:disabled) {
        cursor: pointer !important;
    }
    [id$="-modal"] [role="button"]:not([aria-disabled="true"]) {
        cursor: pointer !important;
    }
</style>
<div class="users-page w-full flex-grow flex flex-col min-h-0" style="flex: 1 1 0%; display: flex; flex-direction: column; min-height: 0;">
    <div class="flex flex-1 bg-white rounded-lg sm:rounded-xl shadow-md overflow-hidden min-h-0">
        <aside class="hidden xl:block w-[160px] flex-shrink-0 bg-white border-r border-gray-100/70 h-full overflow-y-auto">
            <div class="h-full flex flex-col">
                <div class="p-2.5 sm:p-6 text-center border-b border-gray-100">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-gradient-to-r from-primary to-secondary rounded-full flex items-center justify-center text-white mx-auto mb-2 sm:mb-3 text-xl sm:text-2xl shadow-lg">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-800 truncate">管理中心</h2>
                </div>
                <nav class="p-4 space-y-1" id="users-nav">
                    <?php foreach ($navItems as $key => $item): ?>
                        <a href="<?php echo htmlspecialchars($usersUrl($key), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $usersTab === $key ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base">
                            <i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </aside>

        <section class="flex-1 min-w-0 flex flex-col bg-white h-full">
            <!-- 移动端顶部导航 -->
            <div class="xl:hidden sticky top-0 z-30 bg-gradient-to-r from-primary to-secondary shadow-sm">
                <div class="px-4 py-2.5">
                    <div class="relative" data-dropdown-root>
                        <div class="flex items-center justify-between gap-3 cursor-pointer" data-dropdown-trigger aria-expanded="false">
                            <div class="min-w-0 inline-flex items-center gap-2 text-base font-semibold text-white truncate">
                                <i class="fa-solid fa-users text-white text-base w-4 text-center inline-block"></i>
                                <span class="truncate" id="users-mobile-title"><?php echo htmlspecialchars($navItems[$usersTab]['label'] ?? '管理中心', ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="px-3 h-9 rounded-lg border border-white/30 text-white hover:bg-white/20 transition-colors inline-flex items-center justify-center gap-2 flex-shrink-0">
                                <i class="fa-solid fa-bars text-base"></i>
                                <span class="text-sm">菜单</span>
                            </div>
                        </div>
                        <div class="hidden absolute right-0 top-full mt-2 w-max max-w-[90vw] whitespace-nowrap rounded-xl border border-gray-100 bg-white shadow-lg p-3 space-y-2 z-50 opacity-0 invisible pointer-events-none transition-all duration-200" data-dropdown-panel>
                            <div class="space-y-1">
                                <?php foreach ($navItems as $key => $item): ?>
                                    <a href="<?php echo htmlspecialchars($usersUrl($key), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $usersTab === $key ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base">
                                        <i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                                        <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 右侧内容 -->
            <div class="p-0 flex-1 overflow-hidden flex flex-col min-h-0">
            <?php if ($usersTab === 'users'): ?>
                <?php
                    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
                    $search = trim($_GET['search'] ?? '');
                    $groups = $userService->listGroups();
                    $userFilterGroupSubmitted = isset($_GET['filter_group_ids_present']);
                    $userFilterStatusSubmitted = isset($_GET['filter_statuses_present']);
                    $userFilterLoginStateSubmitted = isset($_GET['filter_login_states_present']);
                    $selectedUserFilterGroupIds = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_group_ids'] ?? []))), static fn($id): bool => $id > 0));
                    $selectedUserFilterStatuses = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_statuses'] ?? []))), static fn($status): bool => in_array($status, [1, 0, -1, -2], true)));
                    $selectedUserFilterLoginStates = array_values(array_filter(array_unique(array_map(static fn($v): string => trim((string) $v), (array) ($_GET['filter_login_states'] ?? []))), static fn($v): bool => in_array($v, ['never', 'logged'], true)));
                    $selectedUserFilterCreatedStart = trim((string) ($_GET['filter_created_start'] ?? ''));
                    $selectedUserFilterCreatedEnd = trim((string) ($_GET['filter_created_end'] ?? ''));
                    $userFilterGroupOptions = [];
                    foreach ($groups as $g) {
                        $gid = (int) ($g['id'] ?? 0);
                        if ($gid <= 0) continue;
                        $gname = trim((string) ($g['name'] ?? '未知'));
                        $userFilterGroupOptions[$gid] = $gname === '' ? '未知' : $gname;
                    }
                    asort($userFilterGroupOptions, SORT_NATURAL | SORT_FLAG_CASE);
                    $userFilterStatusOptions = [
                        1 => '正常',
                        0 => '待审核',
                        -1 => '已禁用',
                        -2 => '已拉黑',
                    ];
                    $userFilterLoginStateOptions = [
                        'never' => '从未登录',
                        'logged' => '已登录过',
                    ];
                    if (!$userFilterGroupSubmitted) {
                        $selectedUserFilterGroupIds = array_values(array_map('intval', array_keys($userFilterGroupOptions)));
                    }
                    if (!$userFilterStatusSubmitted) {
                        $selectedUserFilterStatuses = array_values(array_map('intval', array_keys($userFilterStatusOptions)));
                    }
                    if (!$userFilterLoginStateSubmitted) {
                        $selectedUserFilterLoginStates = array_values(array_map('strval', array_keys($userFilterLoginStateOptions)));
                    }
                    $userFilters = [];
                    if ($userFilterGroupSubmitted) {
                        $userFilters['group_ids'] = $selectedUserFilterGroupIds;
                    }
                    if ($userFilterStatusSubmitted) {
                        $userFilters['statuses'] = $selectedUserFilterStatuses;
                    }
                    if ($selectedUserFilterCreatedStart !== '') {
                        $userFilters['created_start'] = $selectedUserFilterCreatedStart;
                    }
                    if ($selectedUserFilterCreatedEnd !== '') {
                        $userFilters['created_end'] = $selectedUserFilterCreatedEnd;
                    }
                    if ($userFilterLoginStateSubmitted) {
                        $userFilters['has_login_state'] = true;
                        $userFilters['login_states'] = $selectedUserFilterLoginStates;
                    }
                    $usersData = $userService->listUsers($page, 20, $search, $userFilters);
                    $usersTabBaseUrl = $routeUrl('/users', ['tab' => 'users']);
                    if ($search !== '') {
                        $usersTabBaseUrl .= '&search=' . rawurlencode($search);
                    }
                    $usersPaginationParams = ['tab' => 'users'];
                    if ($search !== '') {
                        $usersPaginationParams['search'] = $search;
                    }
                    if ($userFilterGroupSubmitted) {
                        $usersPaginationParams['filter_group_ids_present'] = '1';
                        if (!empty($selectedUserFilterGroupIds)) {
                            $usersPaginationParams['filter_group_ids'] = $selectedUserFilterGroupIds;
                        }
                    }
                    if ($userFilterStatusSubmitted) {
                        $usersPaginationParams['filter_statuses_present'] = '1';
                        if (!empty($selectedUserFilterStatuses)) {
                            $usersPaginationParams['filter_statuses'] = $selectedUserFilterStatuses;
                        }
                    }
                    if ($userFilterLoginStateSubmitted) {
                        $usersPaginationParams['filter_login_states_present'] = '1';
                        if (!empty($selectedUserFilterLoginStates)) {
                            $usersPaginationParams['filter_login_states'] = $selectedUserFilterLoginStates;
                        }
                    }
                    if ($selectedUserFilterCreatedStart !== '') {
                        $usersPaginationParams['filter_created_start'] = $selectedUserFilterCreatedStart;
                    }
                    if ($selectedUserFilterCreatedEnd !== '') {
                        $usersPaginationParams['filter_created_end'] = $selectedUserFilterCreatedEnd;
                    }
                    $usersPaginationBaseUrl = $routeUrl('/users', $usersPaginationParams);
                ?>
                <div class="pt-4 px-4 pb-2 sm:pt-6 sm:px-6 sm:pb-2 flex flex-col gap-4 flex-shrink-0">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">用户管理</h3>
                            <p class="text-sm text-gray-500 mt-1 hidden sm:block">管理系统中的所有用户账号</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <?php if ((int) ($currentUser['group_id'] ?? 0) === 1): ?>
                            <button type="button" onclick="clearAllUserAuthLogs()" class="flex-shrink-0 px-3 py-2 sm:px-4 sm:py-2 text-red-500 hover:text-red-600 hover:bg-red-50 rounded-lg text-sm font-medium transition-colors flex items-center gap-2 border border-red-100">
                                <i class="fa-solid fa-trash-can"></i> <span class="hidden sm:inline">清除全部日志</span><span class="sm:hidden">清除日志</span>
                            </button>
                            <?php endif; ?>
                            <button type="button" onclick="openUserModal()" class="flex-shrink-0 px-3 py-2 sm:px-4 sm:py-2 bg-primary text-white rounded-lg hover:bg-primary/90 text-sm font-medium transition-colors flex items-center gap-2">
                                <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">添加用户</span><span class="sm:hidden">添加</span>
                            </button>
                        </div>
                    </div>
                    <form method="GET" action="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 w-full">
                        <input type="hidden" name="route" value="users">
                        <input type="hidden" name="tab" value="users">
                        <?php if ($userFilterGroupSubmitted): ?>
                            <input type="hidden" name="filter_group_ids_present" value="1">
                            <?php foreach ($selectedUserFilterGroupIds as $groupId): ?>
                            <input type="hidden" name="filter_group_ids[]" value="<?php echo (int) $groupId; ?>">
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($userFilterStatusSubmitted): ?>
                            <input type="hidden" name="filter_statuses_present" value="1">
                            <?php foreach ($selectedUserFilterStatuses as $status): ?>
                            <input type="hidden" name="filter_statuses[]" value="<?php echo (int) $status; ?>">
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($userFilterLoginStateSubmitted): ?>
                            <input type="hidden" name="filter_login_states_present" value="1">
                            <?php foreach ($selectedUserFilterLoginStates as $state): ?>
                            <input type="hidden" name="filter_login_states[]" value="<?php echo htmlspecialchars((string) $state, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($selectedUserFilterCreatedStart !== ''): ?>
                        <input type="hidden" name="filter_created_start" value="<?php echo htmlspecialchars($selectedUserFilterCreatedStart, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <?php if ($selectedUserFilterCreatedEnd !== ''): ?>
                        <input type="hidden" name="filter_created_end" value="<?php echo htmlspecialchars($selectedUserFilterCreatedEnd, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <div class="relative flex-1">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="搜索用户名或邮箱..." class="w-full pl-9 pr-4 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <button type="submit" class="flex-shrink-0 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium transition-colors">搜索</button>
                    </form>
                    <form method="GET" action="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-form flex flex-wrap items-center gap-2 w-full -mt-2">
                        <input type="hidden" name="route" value="users">
                        <input type="hidden" name="tab" value="users">
                        <?php if ($search !== ''): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <input type="hidden" name="filter_group_ids_present" value="1">
                        <input type="hidden" name="filter_statuses_present" value="1">
                        <input type="hidden" name="filter_login_states_present" value="1">
                        <details class="relative js-redemption-filter-menu">
                            <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                <i class="fa-solid fa-layer-group text-gray-400"></i><span>用户组</span>
                            </summary>
                            <div class="absolute left-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                <div class="max-h-48 overflow-y-auto space-y-1">
                                    <?php foreach ($userFilterGroupOptions as $groupId => $groupName): ?>
                                    <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                        <input type="checkbox" name="filter_group_ids[]" value="<?php echo (int) $groupId; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $groupId, $selectedUserFilterGroupIds, true) ? 'checked' : ''; ?>>
                                        <span class="whitespace-nowrap"><?php echo htmlspecialchars((string) $groupName, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </details>
                        <details class="relative js-redemption-filter-menu">
                            <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                <i class="fa-regular fa-rectangle-list text-gray-400"></i><span>状态</span>
                            </summary>
                            <div class="absolute left-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                <div class="max-h-48 overflow-y-auto space-y-1">
                                    <?php foreach ($userFilterStatusOptions as $statusValue => $statusLabel): ?>
                                    <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                        <input type="checkbox" name="filter_statuses[]" value="<?php echo (int) $statusValue; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $statusValue, $selectedUserFilterStatuses, true) ? 'checked' : ''; ?>>
                                        <span class="whitespace-nowrap"><?php echo htmlspecialchars((string) $statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </details>
                        <div class="inline-flex items-center gap-1 px-2 py-1 text-xs bg-white border border-gray-300 rounded">
                            <span class="text-gray-500">注册时间</span>
                            <input type="date" name="filter_created_start" value="<?php echo htmlspecialchars($selectedUserFilterCreatedStart, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input h-6 px-1.5 border border-gray-300 rounded text-[11px]">
                            <span class="text-gray-400">-</span>
                            <input type="date" name="filter_created_end" value="<?php echo htmlspecialchars($selectedUserFilterCreatedEnd, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input h-6 px-1.5 border border-gray-300 rounded text-[11px]">
                        </div>
                        <details class="relative js-redemption-filter-menu">
                            <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                <i class="fa-solid fa-right-to-bracket text-gray-400"></i><span>登录状态</span>
                            </summary>
                            <div class="absolute left-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                <div class="max-h-48 overflow-y-auto space-y-1">
                                    <?php foreach ($userFilterLoginStateOptions as $loginStateValue => $loginStateLabel): ?>
                                    <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                        <input type="checkbox" name="filter_login_states[]" value="<?php echo htmlspecialchars((string) $loginStateValue, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((string) $loginStateValue, $selectedUserFilterLoginStates, true) ? 'checked' : ''; ?>>
                                        <span class="whitespace-nowrap"><?php echo htmlspecialchars((string) $loginStateLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </details>
                        <a href="<?php echo htmlspecialchars($usersTabBaseUrl, ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 py-1 text-xs text-gray-600 bg-gray-100 rounded hover:bg-gray-200 transition-colors">重置</a>
                    </form>
                </div>
                <div class="flex-1 px-4 sm:px-6 pb-4 sm:pb-6 overflow-hidden flex flex-col min-h-0">
                    <!-- 桌面端表格视图 -->
                    <div class="hidden xl:flex flex-col min-w-[800px] flex-1 border border-gray-200 rounded-lg overflow-hidden">
                        <!-- 表头 -->
                        <div class="bg-gray-50 border-b border-gray-200 flex-shrink-0">
                            <table class="w-full table-fixed border-collapse">
                                <thead>
                                    <tr class="text-gray-600 text-sm">
                                        <th class="py-3 px-6 font-medium text-left" style="width: 64px;">ID</th>
                                        <th class="py-3 px-6 font-medium text-left" style="width: 192px;">用户</th>
                                        <th class="py-3 px-6 font-medium text-center" style="width: 100px;">用户组</th>
                                        <th class="py-3 px-6 font-medium text-center" style="width: 80px;">状态</th>
                                        <th class="py-3 px-6 font-medium text-center" style="width: 160px;">时间</th>
                                        <th class="py-3 px-6 font-medium text-right" style="width: 236px;">操作</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <!-- 表格内容 -->
                        <div class="flex-1 overflow-auto">
                            <table class="w-full table-fixed border-collapse">
                                <tbody class="divide-y divide-gray-100">
                                <?php foreach ($usersData['users'] as $u): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="py-3 px-6 text-sm text-gray-500" style="width: 64px;"><?php echo $u['id']; ?></td>
                                    <td class="py-3 px-6" style="width: 192px;">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full bg-gray-200 overflow-hidden flex-shrink-0">
                                                <?php if (!empty($u['avatar'])): ?>
                                                    <img src="<?php echo htmlspecialchars($u['avatar'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-white text-xs">
                                                        <i class="fa-solid fa-user"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex flex-col min-w-0">
                                                <span class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="text-xs text-gray-500 mt-0.5 truncate"><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-6" style="width: 100px;">
                                        <div class="flex flex-col items-center justify-center gap-1">
                                            <?php
                                            $userGroupIconKey = trim((string) ($u['group_icon'] ?? ''));
                                            $userGroupIconClass = isset($groupIconOptions[$userGroupIconKey]) ? 'fa-solid fa-' . $userGroupIconKey : 'fa-solid fa-user';
                                            ?>
                                            <span class="inline-flex flex-col items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo !empty($u['group_color']) ? '' : ($u['group_id'] == 1 ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'); ?>" <?php echo !empty($u['group_color']) ? 'style="background-color: ' . htmlspecialchars((string) $u['group_color'], ENT_QUOTES, 'UTF-8') . '20; color: ' . htmlspecialchars((string) $u['group_color'], ENT_QUOTES, 'UTF-8') . ';"' : ''; ?>>
                                                <span class="inline-flex items-center">
                                                    <i class="<?php echo htmlspecialchars($userGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i>
                                                    <?php echo htmlspecialchars($u['group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </span>
                                            <?php if (!empty($u['group_disabled'])): ?><span class="text-xs text-red-500">（已禁用）</span><?php endif; ?>
                                            
                                            <?php 
                                            // Check if user has an active membership expiration directly from DB using their ID
                                            if (isset($u['membership_expires_at']) && !empty($u['membership_expires_at'])): 
                                            ?>
                                                <span class="text-[10px] text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-100 whitespace-nowrap mt-1" title="到期时间：<?php echo date('Y-m-d H:i', strtotime($u['membership_expires_at'])); ?>">
                                                    <i class="fa-regular fa-clock mr-0.5"></i><?php echo date('Y-m-d', strtotime($u['membership_expires_at'])); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-6 text-center" style="width: 80px;">
                                        <?php if ((int)$u['status'] === 1): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">正常</span>
                                        <?php elseif ((int)$u['status'] === 0): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">待审核</span>
                                        <?php elseif ((int)$u['status'] === -1): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">已禁用</span>
                                        <?php elseif ((int)$u['status'] === -2): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">已拉黑</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-6" style="width: 160px;">
                                        <div class="flex flex-col">
                                            <span class="text-sm text-gray-600 whitespace-nowrap" title="注册时间"><i class="fa-solid fa-clock text-gray-400 w-3.5 text-center mr-1"></i>注册：<?php echo htmlspecialchars($u['created_at'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span class="text-xs text-gray-500 mt-0.5 whitespace-nowrap" title="最后登录"><i class="fa-solid fa-right-to-bracket text-gray-400 w-3.5 text-center mr-1"></i>登录：<?php echo $u['last_login_at'] ? htmlspecialchars($u['last_login_at'], ENT_QUOTES, 'UTF-8') : '从未登录'; ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-6 text-right whitespace-nowrap" style="width: 236px;">
                                        <div class="flex items-center justify-end gap-2">
                                            <?php
                                            $targetUserPerms = is_array($u['permissions'] ?? null) ? $u['permissions'] : [];
                                            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
                                            $isSuperAdminRole = !empty($userPermissions['all']);
                                            $isCurrentUserRow = ((int) ($u['id'] ?? 0) === (int) ($currentUser['id'] ?? 0));
                                            $canOperateThisUser = $isSuperAdminRole || !$targetHasManageUsers || $isCurrentUserRow;
                                            ?>
                                            <?php if ($canOperateThisUser): ?>
                                                <?php if ((int)$u['status'] === 0 && $canApproveUser): ?>
                                                    <button type="button" onclick="openApproveModal(<?php echo $u['id']; ?>)" class="inline-flex items-center justify-center px-3 py-1.5 bg-emerald-50 text-emerald-600 hover:bg-emerald-100 rounded-md text-xs font-medium transition-colors">
                                                        <i class="fa-solid fa-check mr-1"></i>通过
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ((int)$u['status'] === 0 && $canRejectBlacklistUser): ?>
                                                    <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'reject_user', '确定拒绝并拉黑吗？')" class="inline-flex items-center justify-center px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-100 rounded-md text-xs font-medium transition-colors">
                                                        <i class="fa-solid fa-ban mr-1"></i>拒绝拉黑
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($canToggleUserStatus && (int)$u['status'] === 1 && $u['id'] != $currentUser['id']): ?>
                                                    <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'disable_user', '确定要禁用该用户吗？')" class="inline-flex items-center justify-center px-3 py-1.5 bg-gray-50 text-gray-600 hover:bg-gray-100 rounded-md text-xs font-medium transition-colors">
                                                        <i class="fa-solid fa-lock mr-1"></i>禁用
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($canToggleUserStatus && (int)$u['status'] === -1 && $u['id'] != $currentUser['id']): ?>
                                                    <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'enable_user', '确定要启用该用户吗？')" class="inline-flex items-center justify-center px-3 py-1.5 bg-emerald-50 text-emerald-600 hover:bg-emerald-100 rounded-md text-xs font-medium transition-colors">
                                                        <i class="fa-solid fa-unlock mr-1"></i>启用
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($canUnbanUser && (int)$u['status'] === -2 && $u['id'] != $currentUser['id']): ?>
                                                    <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'unban_user', '确定要解除拉黑吗？')" class="inline-flex items-center justify-center px-3 py-1.5 bg-orange-50 text-orange-600 hover:bg-orange-100 rounded-md text-xs font-medium transition-colors">
                                                        <i class="fa-solid fa-circle-notch mr-1"></i>解除拉黑
                                                    </button>
                                                <?php endif; ?>

                                                <?php if ((int)$u['status'] !== 0): ?>
                                                <button type="button" onclick='openUserViewModal(<?php echo json_encode($u); ?>)' class="inline-flex items-center justify-center px-3 py-1.5 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded-md text-xs font-medium transition-colors">
                                                    <i class="fa-solid fa-eye mr-1"></i>查看
                                                </button>
                                                <?php endif; ?>
                                                <?php if ($canEditUser): ?>
                                                <button type="button" onclick='openUserModal(<?php echo json_encode($u); ?>)' class="inline-flex items-center justify-center px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-md text-xs font-medium transition-colors">
                                                    <i class="fa-solid fa-pencil mr-1"></i>编辑
                                                </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($canDeleteUser && $u['id'] != 1 && $u['id'] != $currentUser['id']): ?>
                                                    <button type="button" onclick="deleteUser(<?php echo $u['id']; ?>)" class="inline-flex items-center justify-center px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-100 rounded-md text-xs font-medium transition-colors">
                                                        <i class="fa-solid fa-trash mr-1"></i>删除
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($usersData['users'])): ?>
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-gray-500">暂无用户数据</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>

                    <!-- 移动端卡片视图 -->
                    <div class="xl:hidden flex-1 overflow-y-auto flex flex-col divide-y divide-gray-100">
                        <?php foreach ($usersData['users'] as $u): ?>
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-gray-200 overflow-hidden flex-shrink-0">
                                        <?php if (!empty($u['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($u['avatar'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-full bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-white text-sm">
                                                <i class="fa-solid fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-gray-800 flex items-center gap-2">
                                            <?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?>
                                            <span class="text-xs font-normal text-gray-400">#<?php echo $u['id']; ?></span>
                                        </div>
                                        <div class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-center gap-1">
                                    <?php
                                    $userGroupIconKey = trim((string) ($u['group_icon'] ?? ''));
                                    $userGroupIconClass = isset($groupIconOptions[$userGroupIconKey]) ? 'fa-solid fa-' . $userGroupIconKey : 'fa-solid fa-user';
                                    ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium <?php echo !empty($u['group_color']) ? '' : ($u['group_id'] == 1 ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'); ?>" <?php echo !empty($u['group_color']) ? 'style="background-color: ' . htmlspecialchars((string) $u['group_color'], ENT_QUOTES, 'UTF-8') . '20; color: ' . htmlspecialchars((string) $u['group_color'], ENT_QUOTES, 'UTF-8') . ';"' : ''; ?>>
                                        <i class="<?php echo htmlspecialchars($userGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i>
                                        <?php echo htmlspecialchars($u['group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <?php if (!empty($u['group_disabled'])): ?><span class="text-xs text-red-500">（已禁用）</span><?php endif; ?>
                                    <?php if ((int)$u['status'] === 1): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-100 text-emerald-800">正常</span>
                                    <?php elseif ((int)$u['status'] === 0): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-yellow-100 text-yellow-800">待审核</span>
                                    <?php elseif ((int)$u['status'] === -1): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-800">已禁用</span>
                                    <?php elseif ((int)$u['status'] === -2): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-red-100 text-red-800">已拉黑</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="text-xs text-gray-500 bg-gray-50 rounded-lg p-2.5 space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-clock w-3 text-center text-gray-400"></i>
                                    <span>注册：<?php echo htmlspecialchars($u['created_at'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-right-to-bracket w-3 text-center text-gray-400"></i>
                                    <span>登录：<?php echo $u['last_login_at'] ? htmlspecialchars($u['last_login_at'], ENT_QUOTES, 'UTF-8') : '从未登录'; ?></span>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-2 pt-1 flex-wrap">
                                <?php
                                $targetUserPermsMobile = is_array($u['permissions'] ?? null) ? $u['permissions'] : [];
                                $targetHasManageUsersMobile = !empty($targetUserPermsMobile['all']) || !empty($targetUserPermsMobile['manage_users']);
                                $isSuperAdminRoleMobile = !empty($userPermissions['all']);
                                $isCurrentUserRowMobile = ((int) ($u['id'] ?? 0) === (int) ($currentUser['id'] ?? 0));
                                $canOperateThisUserMobile = $isSuperAdminRoleMobile || !$targetHasManageUsersMobile || $isCurrentUserRowMobile;
                                ?>
                                <?php if ($canOperateThisUserMobile): ?>
                                    <?php if ((int)$u['status'] === 0 && $canApproveUser): ?>
                                        <button type="button" onclick="openApproveModal(<?php echo $u['id']; ?>)" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-emerald-50 text-emerald-600 hover:bg-emerald-100 rounded-lg text-sm font-medium transition-colors">
                                            <i class="fa-solid fa-check mr-1"></i>通过
                                        </button>
                                    <?php endif; ?>
                                    <?php if ((int)$u['status'] === 0 && $canRejectBlacklistUser): ?>
                                        <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'reject_user', '确定拒绝并拉黑吗？')" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-red-50 text-red-600 hover:bg-red-100 rounded-lg text-sm font-medium transition-colors">
                                            <i class="fa-solid fa-ban mr-1"></i>拒绝
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canToggleUserStatus && (int)$u['status'] === 1 && $u['id'] != $currentUser['id']): ?>
                                        <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'disable_user', '确定要禁用该用户吗？')" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-gray-50 text-gray-600 hover:bg-gray-100 rounded-lg text-sm font-medium transition-colors">
                                            <i class="fa-solid fa-lock mr-1"></i>禁用
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canToggleUserStatus && (int)$u['status'] === -1 && $u['id'] != $currentUser['id']): ?>
                                        <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'enable_user', '确定要启用该用户吗？')" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-emerald-50 text-emerald-600 hover:bg-emerald-100 rounded-lg text-sm font-medium transition-colors">
                                            <i class="fa-solid fa-unlock mr-1"></i>启用
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canUnbanUser && (int)$u['status'] === -2 && $u['id'] != $currentUser['id']): ?>
                                        <button type="button" onclick="actionUser(<?php echo $u['id']; ?>, 'unban_user', '确定要解除拉黑吗？')" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-orange-50 text-orange-600 hover:bg-orange-100 rounded-lg text-sm font-medium transition-colors">
                                            <i class="fa-solid fa-circle-notch mr-1"></i>解黑
                                        </button>
                                    <?php endif; ?>

                                    <?php if ((int)$u['status'] !== 0): ?>
                                    <button type="button" onclick='openUserViewModal(<?php echo json_encode($u); ?>)' class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded-lg text-sm font-medium transition-colors">
                                        <i class="fa-solid fa-eye mr-1"></i>查看
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($canEditUser): ?>
                                    <button type="button" onclick='openUserModal(<?php echo json_encode($u); ?>)' class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-sm font-medium transition-colors">
                                        <i class="fa-solid fa-pencil mr-1"></i>编辑
                                    </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($canDeleteUser && $u['id'] != 1 && $u['id'] != $currentUser['id']): ?>
                                        <button type="button" onclick="deleteUser(<?php echo $u['id']; ?>)" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-red-50 text-red-600 hover:bg-red-100 rounded-lg text-sm font-medium transition-colors">
                                            <i class="fa-solid fa-trash mr-1"></i>删除
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($usersData['users'])): ?>
                        <div class="py-8 text-center text-gray-500">暂无用户数据</div>
                        <?php endif; ?>
                    </div>
                    <!-- 分页 -->
                    <?php if ($usersData['total'] > $usersData['limit']): ?>
                    <div class="p-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-white flex-shrink-0">
                        <span class="text-sm text-gray-500">共 <?php echo $usersData['total']; ?> 条记录</span>
                        <div class="flex flex-wrap justify-center gap-1">
                            <?php
                                $totalPages = ceil($usersData['total'] / $usersData['limit']);
                                for ($i = 1; $i <= $totalPages; $i++):
                            ?>
                                <a href="<?php echo htmlspecialchars($usersPaginationBaseUrl . '&page=' . $i, ENT_QUOTES, 'UTF-8'); ?>"
                                   class="w-8 h-8 flex items-center justify-center rounded-lg text-sm <?php echo $page === $i ? 'bg-primary text-white font-medium' : 'text-gray-600 hover:bg-gray-100'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($usersTab === 'groups'): ?>
                <?php $groups = $userService->listGroups(); ?>
                <div class="p-6 flex items-center justify-between gap-4 flex-shrink-0">
                    <div class="min-w-0">
                        <h3 class="text-xl font-bold text-gray-800 truncate">用户组管理</h3>
                        <p class="text-sm text-gray-500 mt-1 truncate">管理用户组及权限分配</p>
                    </div>
                    <button type="button" onclick="openGroupModal()" class="flex-shrink-0 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 text-sm font-medium transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">添加用户组</span><span class="sm:hidden">添加</span>
                    </button>
                </div>
                <div class="flex-1 px-6 pb-6 overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($groups as $g): ?>
                    <?php
                    $groupIconKey = trim((string) ($g['icon'] ?? ''));
                    $groupIconClass = isset($groupIconOptions[$groupIconKey]) ? 'fa-solid fa-' . $groupIconKey : 'fa-solid fa-user';
                    ?>
                    <div class="bg-white border border-gray-200 rounded-xl p-5 hover:shadow-md transition-shadow relative flex flex-col h-full">
                        <?php if ($g['is_system'] == 1): ?>
                            <span class="absolute top-4 right-4 text-xs font-medium bg-gray-100 text-gray-600 px-2 py-1 rounded">系统内置</span>
                        <?php endif; ?>
                        <h4 class="text-lg font-bold text-gray-800 mb-2 flex items-center gap-2">
                            <?php if (!empty($g['color'])): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-lg font-medium w-fit" style="background-color: <?php echo htmlspecialchars((string) $g['color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $g['color'], ENT_QUOTES, 'UTF-8'); ?>;"><i class="<?php echo htmlspecialchars($groupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-lg font-medium bg-gray-100 text-gray-600 w-fit"><i class="<?php echo htmlspecialchars($groupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($g['disabled'])): ?><span class="text-xs font-medium text-red-500">（已禁用）</span><?php endif; ?>
                        </h4>
                        <p class="text-sm text-gray-500 mb-3">
                            <i class="fa-solid fa-users mr-1"></i> <?php echo $g['user_count'] ?? 0; ?> 名用户</p>
                        <p class="text-sm text-gray-500 mb-3">
                            <i class="fa-solid fa-hard-drive mr-1"></i>
                            空间限制：<?php echo (float) ($g['storage_limit_gb'] ?? 0) > 0 ? htmlspecialchars(rtrim(rtrim(number_format((float) $g['storage_limit_gb'], 2, '.', ''), '0'), '.') . ' GB', ENT_QUOTES, 'UTF-8') : '不限'; ?>
                        </p>
                        <div class="mt-auto">
                        <div class="flex flex-wrap gap-2 mb-4 mt-3">
                            <?php if (!empty($g['permissions']['all'])): ?>
                                <span class="px-2 py-1 bg-purple-50 text-purple-600 text-xs rounded-md font-medium">全部权限</span>
                            <?php else: ?>
                                <?php if (!empty($g['permissions']['login'])): ?>
                                    <span class="px-2 py-1 bg-blue-50 text-blue-600 text-xs rounded-md font-medium">登录系统</span>
                                <?php endif; ?>
                                <?php if (!empty($g['permissions']['create'])): ?>
                                    <span class="px-2 py-1 bg-emerald-50 text-emerald-600 text-xs rounded-md font-medium">创作内容</span>
                                <?php endif; ?>
                                <?php if (!empty($g['permissions']['manage_users'])): ?>
                                    <span class="px-2 py-1 bg-orange-50 text-orange-600 text-xs rounded-md font-medium">管理用户</span>
                                <?php endif; ?>
                                <?php if (!empty($g['permissions']['manage_settings'])): ?>
                                    <span class="px-2 py-1 bg-rose-50 text-rose-600 text-xs rounded-md font-medium">系统设置</span>
                                <?php endif; ?>
                                <?php if (!empty($g['permissions']['manage_categories'])): ?>
                                    <span class="px-2 py-1 bg-teal-50 text-teal-600 text-xs rounded-md font-medium">分类管理</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2 pt-4 border-t border-gray-100">
                            <?php
                            $canEditGroup = !(($g['id'] == 1 || $g['id'] == 3) && $currentUser['group_id'] != 1);
                            ?>
                            <?php if (!$canEditGroup): ?>
                            <button type="button" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-gray-50 text-gray-400 rounded-lg text-sm font-medium cursor-not-allowed" title="无权编辑此用户组">
                                <i class="fa-solid fa-pencil mr-1"></i> 编辑
                            </button>
                            <?php else: ?>
                            <button type="button" onclick='openGroupModal({"id":<?php echo $g['id']; ?>,"name":"<?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?>","color":"<?php echo htmlspecialchars($g['color'] ?? '', ENT_QUOTES, 'UTF-8'); ?>","icon":"<?php echo htmlspecialchars($g['icon'] ?? '', ENT_QUOTES, 'UTF-8'); ?>","storage_limit_gb":<?php echo json_encode((float) ($g['storage_limit_gb'] ?? 0)); ?>,"is_system":<?php echo $g['is_system']; ?>,"disabled":<?php echo !empty($g['disabled']) ? 1 : 0; ?>,"permissions":<?php echo json_encode($g['permissions'] ?? [], JSON_FORCE_OBJECT); ?>})' class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-sm font-medium transition-colors">
                                <i class="fa-solid fa-pencil mr-1"></i> 编辑
                            </button>
                            <?php endif; ?>
                            <?php if ($g['id'] != 1): ?>
                            <button type="button" onclick="toggleGroupDisabled(<?php echo $g['id']; ?>, <?php echo !empty($g['disabled']) ? '0' : '1'; ?>)" class="flex-1 inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm font-medium transition-colors <?php echo !empty($g['disabled']) ? 'bg-green-50 text-green-600 hover:bg-green-100' : 'bg-yellow-50 text-yellow-600 hover:bg-yellow-100'; ?>">
                                <i class="fa <?php echo !empty($g['disabled']) ? 'fa-check mr-1' : 'fa-ban mr-1'; ?>"></i> <?php echo !empty($g['disabled']) ? '启用' : '禁用'; ?>
                            </button>
                            <?php endif; ?>
                            <?php if ($g['is_system'] == 0): ?>
                            <button type="button" onclick="deleteGroup(<?php echo $g['id']; ?>)" class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-red-50 text-red-600 hover:bg-red-100 rounded-lg text-sm font-medium transition-colors">
                                <i class="fa-solid fa-trash mr-1"></i> 删除
                            </button>
                            <?php endif; ?>
                        </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($usersTab === 'redemption_codes'): ?>
                <?php
                    $redemptionCodes = $userService->listRedemptionCodes();
                    $unusedCodesAll = array_values(array_filter($redemptionCodes, function($c) {
                        $isUsed = !empty($c['used_at']) || array_key_exists('used_by_user_id', $c) && $c['used_by_user_id'] !== null && $c['used_by_user_id'] !== '';
                        return !$isUsed && empty($c['is_sent']);
                    }));
                    $sentCodesAll = array_values(array_filter($redemptionCodes, function($c) {
                        $isUsed = !empty($c['used_at']) || array_key_exists('used_by_user_id', $c) && $c['used_by_user_id'] !== null && $c['used_by_user_id'] !== '';
                        return !$isUsed && !empty($c['is_sent']);
                    }));
                    $usedCodesAll = array_values(array_filter($redemptionCodes, function($c) {
                        return !empty($c['used_at']) || array_key_exists('used_by_user_id', $c) && $c['used_by_user_id'] !== null && $c['used_by_user_id'] !== '';
                    }));
                    $usedCodes = $usedCodesAll;
                    usort($usedCodesAll, function($a, $b) {
                        $timeA = isset($a['used_at']) ? strtotime((string) $a['used_at']) : 0;
                        $timeB = isset($b['used_at']) ? strtotime((string) $b['used_at']) : 0;
                        if ($timeA === $timeB) {
                            return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
                        }
                        return $timeB <=> $timeA;
                    });
                    $usedCodes = $usedCodesAll;
                    $codeTab = $_GET['code_tab'] ?? 'unused';
                    $resolveTargetGroupIconClass = static function ($iconKey) use ($groupIconOptions): string {
                        $iconKey = trim((string) $iconKey);
                        return isset($groupIconOptions[$iconKey]) ? 'fa-solid fa-' . $iconKey : 'fa-solid fa-user';
                    };
                    $resolveEffectTypeLabel = static function ($effectType): string {
                        $effectType = (string) $effectType;
                        if ($effectType === 'renew') return '续期';
                        if ($effectType === 'upgrade') return '升级用户组';
                        if ($effectType === 'pending_upgrade') return '待生效升级';
                        if ($effectType === 'pending_renew') return '待生效续期';
                        if ($effectType === 'queued_upgrade') return '后续阶段升级';
                        if ($effectType === 'queued_renew') return '后续阶段续期';
                        return '-';
                    };
                    $hasFilterTargetGroupIdsSubmitted = isset($_GET['filter_target_group_ids_present']);
                    $hasFilterDurationDaysSubmitted = isset($_GET['filter_duration_days_present']);
                    $selectedFilterTargetGroupIds = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_target_group_ids'] ?? []))), static fn($id): bool => $id > 0));
                    $selectedFilterDurationDays = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_duration_days'] ?? []))), static fn($days): bool => $days > 0));
                    $currentFilterPool = $codeTab === 'unused' ? $unusedCodesAll : ($codeTab === 'sent' ? $sentCodesAll : []);
                    $filterTargetGroupOptions = [];
                    foreach ($currentFilterPool as $poolCode) {
                        $gid = (int) ($poolCode['target_group_id'] ?? 0);
                        if ($gid <= 0) {
                            continue;
                        }
                        $gname = trim((string) ($poolCode['target_group_name'] ?? '未知'));
                        $filterTargetGroupOptions[$gid] = $gname === '' ? '未知' : $gname;
                    }
                    asort($filterTargetGroupOptions, SORT_NATURAL | SORT_FLAG_CASE);
                    $filterDurationOptions = [];
                    foreach ($currentFilterPool as $poolCode) {
                        $days = (int) ($poolCode['duration_days'] ?? 0);
                        if ($days <= 0) {
                            continue;
                        }
                        $filterDurationOptions[$days] = $days;
                    }
                    ksort($filterDurationOptions, SORT_NUMERIC);
                    if (!$hasFilterTargetGroupIdsSubmitted) {
                        $selectedFilterTargetGroupIds = array_values(array_map('intval', array_keys($filterTargetGroupOptions)));
                    }
                    if (!$hasFilterDurationDaysSubmitted) {
                        $selectedFilterDurationDays = array_values(array_map('intval', array_keys($filterDurationOptions)));
                    }
                    $unusedCodes = $unusedCodesAll;
                    $sentCodes = $sentCodesAll;
                    if ($codeTab === 'unused') {
                        if ($hasFilterTargetGroupIdsSubmitted) {
                            $unusedCodes = array_values(array_filter($unusedCodes, static fn($c): bool => in_array((int) ($c['target_group_id'] ?? 0), $selectedFilterTargetGroupIds, true)));
                        }
                        if ($hasFilterDurationDaysSubmitted) {
                            $unusedCodes = array_values(array_filter($unusedCodes, static fn($c): bool => in_array((int) ($c['duration_days'] ?? 0), $selectedFilterDurationDays, true)));
                        }
                    } elseif ($codeTab === 'sent') {
                        if ($hasFilterTargetGroupIdsSubmitted) {
                            $sentCodes = array_values(array_filter($sentCodes, static fn($c): bool => in_array((int) ($c['target_group_id'] ?? 0), $selectedFilterTargetGroupIds, true)));
                        }
                        if ($hasFilterDurationDaysSubmitted) {
                            $sentCodes = array_values(array_filter($sentCodes, static fn($c): bool => in_array((int) ($c['duration_days'] ?? 0), $selectedFilterDurationDays, true)));
                        }
                    } elseif ($codeTab === 'used') {
                        $hasUsedTargetGroupIdsSubmitted = isset($_GET['filter_used_target_group_ids_present']);
                        $hasUsedEffectTypesSubmitted = isset($_GET['filter_used_effect_types_present']);
                        $hasUsedDurationDaysSubmitted = isset($_GET['filter_used_duration_days_present']);
                        $hasUsedUserIdsSubmitted = isset($_GET['filter_used_user_ids_present']);
                        $selectedUsedTargetGroupIds = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_used_target_group_ids'] ?? []))), static fn($id): bool => $id > 0));
                        $selectedUsedEffectTypes = array_values(array_filter(array_unique(array_map(static fn($v): string => trim((string) $v), (array) ($_GET['filter_used_effect_types'] ?? []))), static fn($v): bool => $v !== ''));
                        $selectedUsedDurationDays = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_used_duration_days'] ?? []))), static fn($days): bool => $days > 0));
                        $selectedUsedUserIds = array_values(array_filter(array_unique(array_map('intval', (array) ($_GET['filter_used_user_ids'] ?? []))), static fn($id): bool => $id > 0));
                        $selectedUsedExpiresStart = trim((string) ($_GET['filter_used_expires_start'] ?? ''));
                        $selectedUsedExpiresEnd = trim((string) ($_GET['filter_used_expires_end'] ?? ''));
                        $selectedUsedAtStart = trim((string) ($_GET['filter_used_at_start'] ?? ''));
                        $selectedUsedAtEnd = trim((string) ($_GET['filter_used_at_end'] ?? ''));
                        $filterUsedTargetGroupOptions = [];
                        $filterUsedEffectTypeOptions = [];
                        $filterUsedDurationOptions = [];
                        $filterUsedUserOptions = [];
                        foreach ($usedCodesAll as $poolCode) {
                            $gid = (int) ($poolCode['target_group_id'] ?? 0);
                            if ($gid > 0) {
                                $gname = trim((string) ($poolCode['target_group_name'] ?? '未知'));
                                $filterUsedTargetGroupOptions[$gid] = $gname === '' ? '未知' : $gname;
                            }
                            $effectType = trim((string) ($poolCode['effect_type'] ?? ''));
                            if ($effectType !== '') {
                                $filterUsedEffectTypeOptions[$effectType] = $resolveEffectTypeLabel($effectType);
                            }
                            $days = (int) ($poolCode['duration_days'] ?? 0);
                            if ($days > 0) {
                                $filterUsedDurationOptions[$days] = $days;
                            }
                            $uid = (int) ($poolCode['used_by_user_id'] ?? 0);
                            if ($uid > 0) {
                                $uname = trim((string) ($poolCode['used_by_username'] ?? '未知'));
                                $filterUsedUserOptions[$uid] = $uname === '' ? '未知' : $uname;
                            }
                        }
                        asort($filterUsedTargetGroupOptions, SORT_NATURAL | SORT_FLAG_CASE);
                        asort($filterUsedEffectTypeOptions, SORT_NATURAL | SORT_FLAG_CASE);
                        ksort($filterUsedDurationOptions, SORT_NUMERIC);
                        asort($filterUsedUserOptions, SORT_NATURAL | SORT_FLAG_CASE);
                        if (!$hasUsedTargetGroupIdsSubmitted) {
                            $selectedUsedTargetGroupIds = array_values(array_map('intval', array_keys($filterUsedTargetGroupOptions)));
                        }
                        if (!$hasUsedEffectTypesSubmitted) {
                            $selectedUsedEffectTypes = array_values(array_map('strval', array_keys($filterUsedEffectTypeOptions)));
                        }
                        if (!$hasUsedDurationDaysSubmitted) {
                            $selectedUsedDurationDays = array_values(array_map('intval', array_keys($filterUsedDurationOptions)));
                        }
                        if (!$hasUsedUserIdsSubmitted) {
                            $selectedUsedUserIds = array_values(array_map('intval', array_keys($filterUsedUserOptions)));
                        }
                        if ($hasUsedTargetGroupIdsSubmitted) {
                            $usedCodes = array_values(array_filter($usedCodes, static fn($c): bool => in_array((int) ($c['target_group_id'] ?? 0), $selectedUsedTargetGroupIds, true)));
                        }
                        if ($hasUsedEffectTypesSubmitted) {
                            $usedCodes = array_values(array_filter($usedCodes, static fn($c): bool => in_array(trim((string) ($c['effect_type'] ?? '')), $selectedUsedEffectTypes, true)));
                        }
                        if ($hasUsedDurationDaysSubmitted) {
                            $usedCodes = array_values(array_filter($usedCodes, static fn($c): bool => in_array((int) ($c['duration_days'] ?? 0), $selectedUsedDurationDays, true)));
                        }
                        if ($hasUsedUserIdsSubmitted) {
                            $usedCodes = array_values(array_filter($usedCodes, static fn($c): bool => in_array((int) ($c['used_by_user_id'] ?? 0), $selectedUsedUserIds, true)));
                        }
                        if ($selectedUsedExpiresStart !== '') {
                            $startTs = strtotime($selectedUsedExpiresStart . ' 00:00:00');
                            if ($startTs !== false) {
                                $usedCodes = array_values(array_filter($usedCodes, static function ($c) use ($startTs): bool {
                                    $ts = !empty($c['effect_expires_at']) ? strtotime((string) $c['effect_expires_at']) : false;
                                    return $ts !== false && $ts >= $startTs;
                                }));
                            }
                        }
                        if ($selectedUsedExpiresEnd !== '') {
                            $endTs = strtotime($selectedUsedExpiresEnd . ' 23:59:59');
                            if ($endTs !== false) {
                                $usedCodes = array_values(array_filter($usedCodes, static function ($c) use ($endTs): bool {
                                    $ts = !empty($c['effect_expires_at']) ? strtotime((string) $c['effect_expires_at']) : false;
                                    return $ts !== false && $ts <= $endTs;
                                }));
                            }
                        }
                        if ($selectedUsedAtStart !== '') {
                            $startTs = strtotime($selectedUsedAtStart . ' 00:00:00');
                            if ($startTs !== false) {
                                $usedCodes = array_values(array_filter($usedCodes, static function ($c) use ($startTs): bool {
                                    $ts = !empty($c['used_at']) ? strtotime((string) $c['used_at']) : false;
                                    return $ts !== false && $ts >= $startTs;
                                }));
                            }
                        }
                        if ($selectedUsedAtEnd !== '') {
                            $endTs = strtotime($selectedUsedAtEnd . ' 23:59:59');
                            if ($endTs !== false) {
                                $usedCodes = array_values(array_filter($usedCodes, static function ($c) use ($endTs): bool {
                                    $ts = !empty($c['used_at']) ? strtotime((string) $c['used_at']) : false;
                                    return $ts !== false && $ts <= $endTs;
                                }));
                            }
                        }
                    }
                    $codeTabBaseUrl = $routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => $codeTab]);
                ?>
                <div class="p-4 sm:p-6 pb-2 sm:pb-2 flex flex-col gap-4 flex-shrink-0">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">兑换码管理</h3>
                            <p class="text-sm text-gray-500 mt-1 hidden sm:block">生成和管理用于兑换用户组的兑换码</p>
                        </div>
                        <button type="button" onclick="openRedemptionModal()" class="flex-shrink-0 px-3 py-2 sm:px-4 sm:py-2 bg-primary text-white rounded-lg hover:bg-primary/90 text-sm font-medium transition-colors flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">生成兑换码</span><span class="sm:hidden">生成</span>
                        </button>
                    </div>
                    
                    <div class="flex items-center justify-between border-b border-gray-200">
                        <div class="flex overflow-x-auto">
                            <a href="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => 'unused']), ENT_QUOTES, 'UTF-8'); ?>" class="px-4 py-2 text-sm font-medium border-b-2 <?php echo $codeTab === 'unused' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors">
                                未使用 (<?php echo count($unusedCodesAll); ?>)
                            </a>
                            <a href="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => 'sent']), ENT_QUOTES, 'UTF-8'); ?>" class="px-4 py-2 text-sm font-medium border-b-2 <?php echo $codeTab === 'sent' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors">
                                已发送 (<?php echo count($sentCodesAll); ?>)
                            </a>
                            <a href="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => 'used']), ENT_QUOTES, 'UTF-8'); ?>" class="px-4 py-2 text-sm font-medium border-b-2 <?php echo $codeTab === 'used' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> transition-colors">
                                使用记录 (<?php echo count($usedCodesAll); ?>)
                            </a>
                        </div>
                        <?php if ($codeTab === 'unused' && count($unusedCodes) > 0): ?>
                        <button type="button" onclick="clearUnusedRedemptionCodes()" class="px-3 py-1 mb-1 text-xs text-red-500 hover:text-red-600 hover:bg-red-50 rounded transition-colors flex items-center gap-1">
                            <i class="fa-solid fa-trash-can"></i> 全部删除
                        </button>
                        <?php elseif ($codeTab === 'sent' && count($sentCodes) > 0): ?>
                        <button type="button" onclick="clearSentRedemptionCodes()" class="px-3 py-1 mb-1 text-xs text-red-500 hover:text-red-600 hover:bg-red-50 rounded transition-colors flex items-center gap-1">
                            <i class="fa-solid fa-trash-can"></i> 全部删除
                        </button>
                        <?php elseif ($codeTab === 'used' && count($usedCodes) > 0): ?>
                        <button type="button" onclick="clearUsedRedemptionCodes()" class="px-3 py-1 mb-1 text-xs text-red-500 hover:text-red-600 hover:bg-red-50 rounded transition-colors flex items-center gap-1">
                            <i class="fa-solid fa-trash-can"></i> 清除记录
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="-mt-2 flex flex-wrap items-start gap-2 relative z-40 overflow-visible">
                        <?php if (($codeTab === 'unused' || $codeTab === 'sent') && (!empty($filterTargetGroupOptions) || !empty($filterDurationOptions))): ?>
                        <form method="GET" action="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="w-full sm:w-auto flex flex-wrap items-center gap-2 js-redemption-filter-form relative overflow-visible">
                            <input type="hidden" name="route" value="users">
                            <input type="hidden" name="tab" value="redemption_codes">
                            <input type="hidden" name="code_tab" value="<?php echo htmlspecialchars($codeTab, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="filter_target_group_ids_present" value="1">
                            <input type="hidden" name="filter_duration_days_present" value="1">
                            <details class="relative js-redemption-filter-menu">
                                <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-layer-group text-gray-400"></i><span>目标用户组</span>
                                </summary>
                                <div class="absolute left-0 sm:left-auto sm:right-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                    <div class="max-h-48 overflow-y-auto space-y-1">
                                        <?php foreach ($filterTargetGroupOptions as $groupId => $groupName): ?>
                                        <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                            <input type="checkbox" name="filter_target_group_ids[]" value="<?php echo (int) $groupId; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $groupId, $selectedFilterTargetGroupIds, true) ? 'checked' : ''; ?>>
                                            <span class="whitespace-nowrap" title="<?php echo htmlspecialchars((string) $groupName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $groupName, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                            <details class="relative js-redemption-filter-menu">
                                <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                    <i class="fa-regular fa-calendar-days text-gray-400"></i><span>有效天数</span>
                                </summary>
                                <div class="absolute left-0 sm:left-auto sm:right-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                    <div class="max-h-48 overflow-y-auto space-y-1">
                                        <?php foreach ($filterDurationOptions as $days): ?>
                                        <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                            <input type="checkbox" name="filter_duration_days[]" value="<?php echo (int) $days; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $days, $selectedFilterDurationDays, true) ? 'checked' : ''; ?>>
                                            <span><?php echo (int) $days; ?> 天</span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                            <a href="<?php echo htmlspecialchars($codeTabBaseUrl, ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 py-1 text-xs text-gray-600 bg-gray-100 rounded hover:bg-gray-200 transition-colors">重置</a>
                        </form>
                        <?php endif; ?>
                        <?php if ($codeTab === 'used' && count($usedCodesAll) > 0): ?>
                        <form method="GET" action="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="w-full flex flex-wrap items-center gap-2 js-redemption-filter-form relative overflow-visible">
                            <input type="hidden" name="route" value="users">
                            <input type="hidden" name="tab" value="redemption_codes">
                            <input type="hidden" name="code_tab" value="used">
                            <input type="hidden" name="filter_used_target_group_ids_present" value="1">
                            <input type="hidden" name="filter_used_effect_types_present" value="1">
                            <input type="hidden" name="filter_used_duration_days_present" value="1">
                            <input type="hidden" name="filter_used_user_ids_present" value="1">
                            <details class="relative js-redemption-filter-menu">
                                <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-layer-group text-gray-400"></i><span>目标用户组</span>
                                </summary>
                                <div class="absolute left-0 sm:left-auto sm:right-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                    <div class="max-h-48 overflow-y-auto space-y-1">
                                        <?php foreach ($filterUsedTargetGroupOptions as $groupId => $groupName): ?>
                                        <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                            <input type="checkbox" name="filter_used_target_group_ids[]" value="<?php echo (int) $groupId; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $groupId, $selectedUsedTargetGroupIds, true) ? 'checked' : ''; ?>>
                                            <span class="whitespace-nowrap" title="<?php echo htmlspecialchars((string) $groupName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $groupName, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                            <details class="relative js-redemption-filter-menu">
                                <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                    <i class="fa-regular fa-rectangle-list text-gray-400"></i><span>操作类型</span>
                                </summary>
                                <div class="absolute left-0 sm:left-auto sm:right-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                    <div class="max-h-48 overflow-y-auto space-y-1">
                                        <?php foreach ($filterUsedEffectTypeOptions as $effectType => $effectTypeLabel): ?>
                                        <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                            <input type="checkbox" name="filter_used_effect_types[]" value="<?php echo htmlspecialchars((string) $effectType, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((string) $effectType, $selectedUsedEffectTypes, true) ? 'checked' : ''; ?>>
                                            <span class="whitespace-nowrap" title="<?php echo htmlspecialchars((string) $effectTypeLabel, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $effectTypeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                            <details class="relative js-redemption-filter-menu">
                                <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                    <i class="fa-regular fa-calendar-days text-gray-400"></i><span>有效天数</span>
                                </summary>
                                <div class="absolute left-0 sm:left-auto sm:right-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                    <div class="max-h-48 overflow-y-auto space-y-1">
                                        <?php foreach ($filterUsedDurationOptions as $days): ?>
                                        <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                            <input type="checkbox" name="filter_used_duration_days[]" value="<?php echo (int) $days; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $days, $selectedUsedDurationDays, true) ? 'checked' : ''; ?>>
                                            <span><?php echo (int) $days; ?> 天</span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                            <details class="relative js-redemption-filter-menu">
                                <summary class="list-none select-none cursor-pointer px-2.5 py-1 text-xs text-gray-700 bg-white border border-gray-300 rounded hover:bg-gray-50 inline-flex items-center gap-1">
                                    <i class="fa-regular fa-user text-gray-400"></i><span>使用者</span>
                                </summary>
                                <div class="absolute left-0 sm:left-auto sm:right-0 mt-1 w-max min-w-full max-w-[80vw] bg-white border border-gray-200 rounded-lg shadow-lg p-2 z-50">
                                    <div class="max-h-48 overflow-y-auto space-y-1">
                                        <?php foreach ($filterUsedUserOptions as $userId => $userName): ?>
                                        <label class="flex items-center gap-2 text-xs text-gray-700 px-1 py-1 rounded hover:bg-gray-50">
                                            <input type="checkbox" name="filter_used_user_ids[]" value="<?php echo (int) $userId; ?>" class="js-redemption-filter-input w-3.5 h-3.5 text-primary border-gray-300 rounded focus:ring-primary/50" <?php echo in_array((int) $userId, $selectedUsedUserIds, true) ? 'checked' : ''; ?>>
                                            <span class="whitespace-nowrap" title="<?php echo htmlspecialchars((string) $userName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $userName, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                            <div class="inline-flex items-center gap-1 px-2 py-1 text-xs bg-white border border-gray-300 rounded">
                                <span class="text-gray-500">到期时间</span>
                                <input type="date" name="filter_used_expires_start" value="<?php echo htmlspecialchars($selectedUsedExpiresStart, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input h-6 px-1.5 border border-gray-300 rounded text-[11px]">
                                <span class="text-gray-400">-</span>
                                <input type="date" name="filter_used_expires_end" value="<?php echo htmlspecialchars($selectedUsedExpiresEnd, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input h-6 px-1.5 border border-gray-300 rounded text-[11px]">
                            </div>
                            <div class="inline-flex items-center gap-1 px-2 py-1 text-xs bg-white border border-gray-300 rounded">
                                <span class="text-gray-500">使用时间</span>
                                <input type="date" name="filter_used_at_start" value="<?php echo htmlspecialchars($selectedUsedAtStart, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input h-6 px-1.5 border border-gray-300 rounded text-[11px]">
                                <span class="text-gray-400">-</span>
                                <input type="date" name="filter_used_at_end" value="<?php echo htmlspecialchars($selectedUsedAtEnd, ENT_QUOTES, 'UTF-8'); ?>" class="js-redemption-filter-input h-6 px-1.5 border border-gray-300 rounded text-[11px]">
                            </div>
                            <a href="<?php echo htmlspecialchars($codeTabBaseUrl, ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 py-1 text-xs text-gray-600 bg-gray-100 rounded hover:bg-gray-200 transition-colors">重置</a>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex-1 px-4 sm:px-6 pb-4 sm:pb-6 overflow-y-auto min-h-0">
                    <?php if ($codeTab === 'unused'): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
                        <?php 
                        foreach ($unusedCodes as $code): 
                        $isUsed = false;
                        $targetGroupColor = trim((string) ($code['target_group_color'] ?? ''));
                        $targetGroupIconClass = $resolveTargetGroupIconClass($code['target_group_icon'] ?? '');
                        $targetGroupColorEscaped = htmlspecialchars($targetGroupColor, ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="bg-white border border-primary/20 rounded-xl p-3.5 shadow-sm hover:shadow-md transition-all relative group flex flex-col">
                            <div class="absolute top-2.5 right-9 px-2 py-0.5 bg-green-50 text-green-600 text-[11px] rounded border border-green-100 z-10 font-medium flex items-center justify-center" style="height: 24px;">
                                未使用
                            </div>
                            <button type="button" onclick="deleteRedemptionCode(<?php echo $code['id']; ?>, false)" class="absolute top-2.5 right-2 text-gray-400 hover:text-red-500 transition-colors p-1 z-10 flex items-center justify-center" style="height: 24px;" title="删除">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                            
                            <div class="flex justify-between items-start mb-2 pt-1 pr-14">
                                <div class="font-mono text-sm font-bold px-2 py-1 rounded select-all <?php echo $targetGroupColor === '' ? 'text-primary bg-primary/5' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                    <?php echo htmlspecialchars($code['code'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                            <div class="space-y-1.5 text-xs text-gray-600 mt-2 flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">目标用户组：</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded font-medium <?php echo $targetGroupColor === '' ? 'bg-gray-100 text-gray-700' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                        <i class="<?php echo htmlspecialchars($targetGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i>
                                        <?php echo htmlspecialchars($code['target_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">有效天数：</span>
                                    <span class="font-medium text-gray-800"><?php echo $code['duration_days']; ?> 天</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">到期恢复至：</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($code['fallback_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php if (!empty($code['created_by_username'])): ?>
                                <div class="flex items-center justify-between pt-1 border-t border-gray-50 mt-1">
                                    <span class="text-gray-400">创建者：</span>
                                    <span class="text-gray-500 truncate max-w-[100px]" title="<?php echo htmlspecialchars($code['created_by_username'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($code['created_by_username'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap items-center gap-1 text-[10px] text-gray-400 pt-2 border-t border-gray-50 mt-2">
                                <span class="whitespace-nowrap">生成于 <?php echo date('Y-m-d H:i', strtotime($code['created_at'])); ?></span>
                                <button type="button" onclick="copyAndSendCode(<?php echo $code['id']; ?>, '<?php echo htmlspecialchars($code['code'], ENT_QUOTES, 'UTF-8'); ?>')" class="ml-auto px-1.5 py-0.5 bg-primary/10 text-primary hover:bg-primary/20 rounded transition-colors font-medium flex items-center gap-1 whitespace-nowrap text-[10px]">
                                    <i class="fa-regular fa-copy"></i> 复制并发送
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($unusedCodes)): ?>
                            <div class="col-span-full py-12 text-center text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                <i class="fa-solid fa-ticket text-3xl mb-3 text-gray-300"></i>
                                <p>暂无未使用的兑换码</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php elseif ($codeTab === 'sent'): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
                        <?php foreach ($sentCodes as $code): ?>
                        <?php
                            $targetGroupColor = trim((string) ($code['target_group_color'] ?? ''));
                            $targetGroupIconClass = $resolveTargetGroupIconClass($code['target_group_icon'] ?? '');
                            $targetGroupColorEscaped = htmlspecialchars($targetGroupColor, ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="bg-white border border-blue-200/50 rounded-xl p-3.5 shadow-sm hover:shadow-md transition-all relative group flex flex-col">
                            <div class="absolute top-2.5 right-9 px-2 py-0.5 bg-blue-50 text-blue-600 text-[11px] rounded border border-blue-100 z-10 font-medium flex items-center justify-center" style="height: 24px;">
                                已发送
                            </div>
                            <button type="button" onclick="deleteRedemptionCode(<?php echo $code['id']; ?>, false)" class="absolute top-2.5 right-2 text-gray-400 hover:text-red-500 transition-colors p-1 z-10 flex items-center justify-center" style="height: 24px;" title="删除">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                            
                            <div class="flex justify-between items-start mb-2 pt-1 pr-14">
                                <div class="font-mono text-sm font-bold px-2 py-1 rounded select-all <?php echo $targetGroupColor === '' ? 'text-gray-500 bg-gray-50' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                    <?php echo htmlspecialchars($code['code'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                            <div class="space-y-1.5 text-xs text-gray-600 mt-2 flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">目标用户组：</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded font-medium <?php echo $targetGroupColor === '' ? 'bg-gray-100 text-gray-700' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                        <i class="<?php echo htmlspecialchars($targetGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i>
                                        <?php echo htmlspecialchars($code['target_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">有效天数：</span>
                                    <span class="font-medium text-gray-800"><?php echo $code['duration_days']; ?> 天</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">到期恢复至：</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($code['fallback_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php if (!empty($code['created_by_username'])): ?>
                                <div class="flex items-center justify-between pt-1 border-t border-gray-50 mt-1">
                                    <span class="text-gray-400">创建者：</span>
                                    <span class="text-gray-500 truncate max-w-[100px]" title="<?php echo htmlspecialchars($code['created_by_username'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($code['created_by_username'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-gray-400 pt-2 border-t border-gray-50 mt-2">
                                <span>生成于 <?php echo date('Y-m-d H:i', strtotime($code['created_at'])); ?></span>
                                <button type="button" onclick="copyCode('<?php echo htmlspecialchars($code['code'], ENT_QUOTES, 'UTF-8'); ?>')" class="px-2 py-1 bg-gray-100 text-gray-600 hover:bg-gray-200 rounded transition-colors font-medium flex items-center gap-1">
                                    <i class="fa-regular fa-copy"></i> 复制
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($sentCodes)): ?>
                            <div class="col-span-full py-12 text-center text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                <i class="fa-solid fa-paper-plane text-3xl mb-3 text-gray-300"></i>
                                <p>暂无已发送的兑换码</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden hidden min-[1030px]:block">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm whitespace-nowrap">
                                <thead class="bg-gray-50/50 text-gray-500">
                                    <tr>
                                        <th class="px-6 py-3 font-medium">兑换码</th>
                                        <th class="px-6 py-3 font-medium">目标用户组</th>
                                        <th class="px-6 py-3 font-medium">操作类型</th>
                                        <th class="px-6 py-3 font-medium">有效天数</th>
                                        <th class="px-6 py-3 font-medium">到期时间</th>
                                        <th class="px-6 py-3 font-medium">到期恢复至</th>
                                        <th class="px-6 py-3 font-medium">创建者</th>
                                        <th class="px-6 py-3 font-medium">使用者</th>
                                        <th class="px-6 py-3 font-medium">使用时间</th>
                                        <th class="px-6 py-3 font-medium text-right">操作</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($usedCodes as $code): ?>
                                    <?php
                                        $effectTypeLabel = ($code['effect_type'] ?? '') === 'renew' ? '续期' : (($code['effect_type'] ?? '') === 'upgrade' ? '升级用户组' : (($code['effect_type'] ?? '') === 'pending_upgrade' ? '待生效升级' : (($code['effect_type'] ?? '') === 'pending_renew' ? '待生效续期' : (($code['effect_type'] ?? '') === 'queued_upgrade' ? '后续阶段升级' : (($code['effect_type'] ?? '') === 'queued_renew' ? '后续阶段续期' : '-')))));
                                        $effectExpiresAtDisplay = !empty($code['effect_expires_at']) ? date('Y-m-d H:i', strtotime((string) $code['effect_expires_at'])) : '-';
                                        $targetGroupColor = trim((string) ($code['target_group_color'] ?? ''));
                                        $targetGroupIconClass = $resolveTargetGroupIconClass($code['target_group_icon'] ?? '');
                                        $targetGroupColorEscaped = htmlspecialchars($targetGroupColor, ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors group">
                                        <td class="px-6 py-3">
                                            <span class="font-mono font-medium px-2 py-1 rounded select-all <?php echo $targetGroupColor === '' ? 'text-gray-500 bg-gray-50' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>><?php echo htmlspecialchars($code['code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                        <td class="px-6 py-3 text-gray-600">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded font-medium <?php echo $targetGroupColor === '' ? 'bg-gray-100 text-gray-700' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                                <i class="<?php echo htmlspecialchars($targetGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i>
                                                <?php echo htmlspecialchars($code['target_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-3 text-gray-600">
                                            <?php echo htmlspecialchars($effectTypeLabel, ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td class="px-6 py-3 text-gray-600">
                                            <?php echo $code['duration_days']; ?> 天
                                        </td>
                                        <td class="px-6 py-3 text-gray-500 text-xs">
                                            <?php echo htmlspecialchars($effectExpiresAtDisplay, ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td class="px-6 py-3 text-gray-600">
                                            <?php echo htmlspecialchars($code['fallback_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td class="px-6 py-3 text-gray-500">
                                            <?php echo htmlspecialchars($code['created_by_username'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td class="px-6 py-3">
                                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($code['used_by_username'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                        <td class="px-6 py-3 text-gray-500 text-xs">
                                            <?php echo date('Y-m-d H:i:s', strtotime($code['used_at'])); ?>
                                        </td>
                                        <td class="px-6 py-3 text-right">
                                            <button type="button" onclick="deleteRedemptionCode(<?php echo $code['id']; ?>, true)" class="text-gray-400 hover:text-red-500 transition-colors p-1 opacity-0 group-hover:opacity-100" title="删除记录">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($usedCodes)): ?>
                                    <tr>
                                        <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fa-solid fa-inbox text-3xl mb-3 text-gray-300 block"></i>
                                            暂无兑换记录
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 min-[1030px]:hidden">
                        <?php foreach ($usedCodes as $code): ?>
                        <?php
                            $effectTypeLabel = ($code['effect_type'] ?? '') === 'renew' ? '续期' : (($code['effect_type'] ?? '') === 'upgrade' ? '升级用户组' : (($code['effect_type'] ?? '') === 'pending_upgrade' ? '待生效升级' : (($code['effect_type'] ?? '') === 'pending_renew' ? '待生效续期' : (($code['effect_type'] ?? '') === 'queued_upgrade' ? '后续阶段升级' : (($code['effect_type'] ?? '') === 'queued_renew' ? '后续阶段续期' : '-')))));
                            $effectExpiresAtDisplay = !empty($code['effect_expires_at']) ? date('Y-m-d H:i', strtotime((string) $code['effect_expires_at'])) : '-';
                            $targetGroupColor = trim((string) ($code['target_group_color'] ?? ''));
                            $targetGroupIconClass = $resolveTargetGroupIconClass($code['target_group_icon'] ?? '');
                            $targetGroupColorEscaped = htmlspecialchars($targetGroupColor, ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="bg-white border border-gray-200 opacity-80 rounded-xl p-3.5 shadow-sm hover:shadow-md transition-all relative group flex flex-col">
                            <div class="absolute top-2.5 right-9 px-2 py-0.5 bg-gray-100 text-gray-500 text-[11px] rounded border border-gray-200 z-10 font-medium flex items-center justify-center" style="height: 24px;">
                                已使用
                            </div>
                            <button type="button" onclick="deleteRedemptionCode(<?php echo $code['id']; ?>, true)" class="absolute top-2.5 right-2 text-gray-400 hover:text-red-500 transition-colors p-1 z-10 flex items-center justify-center" style="height: 24px;" title="删除记录">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                            
                            <div class="flex justify-between items-start mb-2 pt-1 pr-14">
                                <div class="font-mono text-sm font-bold px-2 py-1 rounded select-all <?php echo $targetGroupColor === '' ? 'text-gray-500 bg-gray-50' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                    <?php echo htmlspecialchars($code['code'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                            <div class="space-y-1.5 text-xs text-gray-600 mt-2 flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">目标用户组：</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded font-medium <?php echo $targetGroupColor === '' ? 'bg-gray-100 text-gray-700' : ''; ?>" <?php echo $targetGroupColor !== '' ? 'style="background-color: ' . $targetGroupColorEscaped . '20; color: ' . $targetGroupColorEscaped . ';"' : ''; ?>>
                                        <i class="<?php echo htmlspecialchars($targetGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i>
                                        <?php echo htmlspecialchars($code['target_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">有效天数：</span>
                                    <span class="font-medium text-gray-800"><?php echo $code['duration_days']; ?> 天</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">操作类型：</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($effectTypeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">到期时间：</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($effectExpiresAtDisplay, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">到期恢复至：</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($code['fallback_group_name'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php if (!empty($code['created_by_username'])): ?>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">创建者：</span>
                                    <span class="text-gray-500"><?php echo htmlspecialchars($code['created_by_username'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="flex items-center justify-between pt-1 border-t border-gray-50 mt-1">
                                    <span class="text-gray-400">使用者：</span>
                                    <span class="font-medium text-gray-800 truncate max-w-[120px]" title="<?php echo htmlspecialchars($code['used_by_username'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($code['used_by_username'] ?? '未知', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">使用时间：</span>
                                    <span class="font-medium text-gray-800"><?php echo date('Y-m-d H:i:s', strtotime($code['used_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($usedCodes)): ?>
                            <div class="col-span-full py-12 text-center text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200 min-[1030px]:hidden">
                                <i class="fa-solid fa-inbox text-3xl mb-3 text-gray-300"></i>
                                <p>暂无兑换记录</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<!-- 用户表单 Modal -->
<?php if ($usersTab === 'users'): ?>
<div id="user-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[150] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="user-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 max-h-[90vh] transform scale-95 opacity-0 transition-all duration-200 overflow-hidden flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800" id="user-modal-title">添加用户</h3>
            <button type="button" onclick="closeUserModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="user-form" action="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="p-6 flex-1 min-h-0 overflow-y-auto space-y-4">
            <input type="hidden" name="action" id="user-action" value="create_user">
            <input type="hidden" name="user_id" id="user-id" value="">
            <input type="hidden" name="confirm_clear_membership_schedule" id="confirm-clear-membership-schedule" value="0">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">用户名</label>
                <input type="text" name="username" id="user-username" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">邮箱</label>
                <input type="email" name="email" id="user-email" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
            </div>
            <div id="user-group-container">
                <label class="block text-sm font-medium text-gray-700 mb-1">所属用户组</label>
                <select name="group_id" id="user-group" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary bg-white">
                    <?php foreach ($availableGroups as $g): ?>
                    <?php if ($g['id'] != 1): // 隐藏超级管理员组选项 ?>
                    <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" id="user-password-label">密码</label>
                <input type="text" name="password" id="user-password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
                <p class="text-xs text-gray-500 mt-1" id="user-password-hint">编辑用户时，留空表示不修改密码</p>
            </div>
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeUserModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium">取消</button>
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 font-medium">保存</button>
            </div>
        </form>
    </div>
</div>
<div id="user-view-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[155] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="user-view-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-5xl mx-4 max-h-[90vh] transform scale-95 opacity-0 transition-all duration-200 overflow-hidden flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">用户详情</h3>
            <button type="button" onclick="closeUserViewModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-6 flex-1 min-h-0 overflow-y-auto space-y-5">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <div class="flex items-center gap-4">
                    <div id="user-view-avatar" class="w-14 h-14 rounded-full bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-white text-xl overflow-hidden flex-shrink-0">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="min-w-0">
                        <div id="user-view-title-row" class="text-base font-semibold text-gray-800 flex items-center gap-2">
                            <span id="user-view-username">-</span>
                            <span id="user-view-group-inline" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">-</span>
                            <span id="user-view-id" class="text-xs text-gray-400"></span>
                        </div>
                        <div id="user-view-email" class="text-sm text-gray-500 mt-0.5">-</div>
                    </div>
                </div>
            </div>
            <div id="user-view-membership-section" class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="text-sm font-semibold text-gray-700 mb-3">会员阶段信息</div>
                <div id="user-view-membership" class="space-y-2 text-sm"></div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="text-sm font-semibold text-gray-700">登录/退出日志</div>
                    <?php if ((int) ($currentUser['group_id'] ?? 0) === 1): ?>
                    <button type="button" id="user-view-clear-logs-btn" onclick="clearUserViewAuthLogs()" class="px-3 py-1 text-xs text-red-500 hover:text-red-600 hover:bg-red-50 rounded transition-colors flex items-center gap-1">
                        <i class="fa-solid fa-trash-can"></i> 清除记录
                    </button>
                    <?php endif; ?>
                </div>
                <div id="user-view-logs-loading" class="text-sm text-gray-500 hidden">正在加载日志...</div>
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                                <th class="py-2 pr-4">登录时间</th>
                                <th class="py-2 pr-4">操作</th>
                                <th class="py-2 pr-4">描述</th>
                                <th class="py-2">IP地址</th>
                            </tr>
                        </thead>
                        <tbody id="user-view-logs-table"></tbody>
                    </table>
                </div>
                <div id="user-view-logs-cards" class="md:hidden space-y-2"></div>
                <div id="user-view-logs-empty" class="text-sm text-gray-500 hidden">暂无日志记录</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 用户组表单 Modal -->
<?php if ($usersTab === 'groups'): ?>
<div id="group-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[150] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="group-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 max-h-[90vh] transform scale-95 opacity-0 transition-all duration-200 overflow-hidden flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800" id="group-modal-title">添加用户组</h3>
            <button type="button" onclick="closeGroupModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="group-form" action="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="p-6 flex-1 min-h-0 flex flex-col gap-5">
            <input type="hidden" name="action" id="group-action" value="create_group">
            <input type="hidden" name="group_id" id="group-id" value="">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">用户组名称</label>
                <input type="text" name="name" id="group-name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
            </div>

            <div class="flex items-start gap-4">
                <div class="w-[70px] flex-shrink-0">
                    <label class="block text-sm font-medium text-gray-700 mb-2">图标设置</label>
                    <input type="hidden" name="icon" id="group-icon" value="">
                    <button type="button" onclick="openGroupIconPicker()" id="group-icon-trigger" class="w-full h-10 border border-gray-300 rounded-lg bg-white text-sm focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary inline-flex items-center justify-between px-2.5">
                        <i id="group-icon-trigger-i" class="fa-solid fa-user text-lg text-gray-700"></i>
                        <i class="fa-solid fa-chevron-down text-[10px] text-gray-400"></i>
                    </button>
                </div>

                <div class="flex-1 min-w-0">
                    <label class="block text-sm font-medium text-gray-700 mb-2">专属配色</label>
                    <div class="flex items-center gap-2">
                        <div class="relative w-10 h-10 rounded-lg overflow-hidden border border-gray-300 flex-shrink-0">
                            <input type="color" name="color" id="group-color" value="#6B7280" class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer p-0 border-0">
                        </div>
                        <input type="text" name="color_text" id="group-color-text" placeholder="#6B7280 或留空" class="flex-1 h-10 px-3 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
                        <button type="button" onclick="clearGroupColor()" class="h-10 px-3 text-sm text-gray-500 hover:text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors flex-shrink-0">
                            清除
                        </button>
                    </div>
                </div>
            </div>
            <div class="mt-2 flex items-center justify-between gap-3">
                <p class="text-xs text-gray-500 leading-5 flex-1">设置后，该用户组成员在顶部导航栏将显示此图标和配色。留空则使用默认样式。</p>
                <div id="group-color-preview" class="hidden flex-shrink-0 inline-flex items-center">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded text-sm font-medium" id="group-color-preview-badge"><i id="group-color-preview-icon" class="fa-solid fa-user text-sm"></i><span id="group-color-preview-text">用户组名称</span></span>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">使用空间限制</label>
                <div class="flex items-center gap-3">
                    <input type="number" name="storage_limit_gb" id="group-storage-limit-gb" min="0" step="0.1" value="0" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
                    <span class="text-sm font-medium text-gray-500 whitespace-nowrap">GB</span>
                </div>
                <p class="mt-2 text-xs text-gray-500 leading-5">填写 0 表示不限制。工作台上传素材前会按该限制检查已用空间和本次上传体积，超出时将阻止上传。</p>
            </div>

            <div id="group-icon-picker-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[160] opacity-0 pointer-events-none transition-opacity duration-200">
                <div id="group-icon-picker-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
                    <div class="px-3 py-2.5 border-b border-gray-100 flex justify-between items-center">
                        <h4 class="text-base font-semibold text-gray-800">选择图标</h4>
                        <button type="button" onclick="closeGroupIconPicker()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div class="p-3 grid grid-cols-5 gap-2 max-h-[48vh] overflow-y-auto">
                        <button type="button" class="group-icon-option w-14 h-14 border border-gray-200 rounded-lg hover:border-primary/40 hover:bg-primary/5 transition-colors text-gray-700 inline-flex items-center justify-center" data-icon-value="" title="默认用户">
                            <i class="group-icon-option-i fa-solid fa-user text-[26px]"></i>
                        </button>
                        <?php foreach ($groupIconOptions as $iconValue => $iconLabel): ?>
                            <button type="button" class="group-icon-option w-14 h-14 border border-gray-200 rounded-lg hover:border-primary/40 hover:bg-primary/5 transition-colors text-gray-700 inline-flex items-center justify-center" data-icon-value="<?php echo htmlspecialchars($iconValue, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($iconLabel, ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="group-icon-option-i fa-solid fa-<?php echo htmlspecialchars($iconValue, ENT_QUOTES, 'UTF-8'); ?> text-[26px]"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="flex-1 min-h-0 flex flex-col">
                <label class="block text-sm font-medium text-gray-700 mb-3">权限设置</label>
                <div id="superadmin-notice-slot"></div>
                <div class="space-y-3 flex-1 min-h-0" style="overflow-y: auto; padding-right: 0.25rem;">
                    <div class="space-y-3 ml-2" id="normal-perms">
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="login" id="perm-login" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                            <span class="text-sm text-gray-700 group-hover:text-primary">登录系统 (基础权限)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="create" id="perm-create" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                            <span class="text-sm text-gray-700 group-hover:text-primary">创作内容 (工作台使用权)</span>
                        </label>
                        <div class="ml-6 space-y-2 border-l-2 border-gray-200 pl-4" id="media-perms">
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="create_image" id="perm-create-image" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">图片管理</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="create_video" id="perm-create-video" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">视频管理</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="create_audio" id="perm-create-audio" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">音频管理</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="create_article" id="perm-create-article" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">文章管理</span>
                            </label>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="manage_users" id="perm-users" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                            <span class="text-sm text-gray-700 group-hover:text-primary">用户管理</span>
                        </label>
                        <div class="ml-6 space-y-2 border-l-2 border-gray-200 pl-4" id="users-manage-perms">
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="manage_users_approve" id="perm-users-approve" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">审核通过</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="manage_users_reject_blacklist" id="perm-users-reject-blacklist" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">拒绝拉黑</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="manage_users_unban" id="perm-users-unban" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">解除拉黑</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="manage_users_edit" id="perm-users-edit" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">编辑用户信息</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="manage_users_toggle_status" id="perm-users-toggle-status" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">启用/禁用用户</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="checkbox" name="permissions[]" value="manage_users_delete" id="perm-users-delete" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                                <span class="text-sm text-gray-600 group-hover:text-primary">删除用户</span>
                            </label>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="manage_settings" id="perm-settings" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                            <span class="text-sm text-gray-700 group-hover:text-primary">系统设置</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" name="permissions[]" value="manage_categories" id="perm-categories" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                            <span class="text-sm text-gray-700 group-hover:text-primary">分类管理</span>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="pt-4 flex justify-end gap-3 border-t border-gray-100">
                <button type="button" onclick="closeGroupModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium">取消</button>
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 font-medium">保存</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<form id="delete-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => $usersTab]), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="hidden">
    <input type="hidden" name="action" id="delete-action" value="">
    <input type="hidden" name="user_id" id="delete-user-id" value="">
    <input type="hidden" name="group_id" id="delete-group-id" value="">
</form>

<!-- 审核用户弹窗 -->
<div id="approve-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[150] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="approve-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">审核通过</h3>
            <button type="button" onclick="closeApproveModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="approve-form" method="POST" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => $usersTab]), ENT_QUOTES, 'UTF-8'); ?>" class="p-6 space-y-4">
            <input type="hidden" name="action" value="approve_user">
            <input type="hidden" name="user_id" id="approve-user-id" value="">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">分配用户组</label>
                <select name="group_id" id="approve-group-id" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-colors" required>
                    <?php foreach ($assignableGroups as $group): ?>
                        <option value="<?php echo $group['id']; ?>" <?php echo $group['id'] == 2 ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-2 text-xs text-gray-500">选择该用户通过审核后所属的用户组</p>
            </div>
            
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeApproveModal()" class="px-4 py-2 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors text-sm font-medium">取消</button>
                <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white rounded-lg transition-colors text-sm font-medium shadow-sm shadow-primary/20">确定通过</button>
            </div>
        </form>
    </div>
</div>

<!-- 兑换码表单 Modal -->
<?php if ($usersTab === 'redemption_codes'): ?>
<div id="redemption-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[150] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="redemption-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">生成兑换码</h3>
            <button type="button" onclick="closeRedemptionModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="redemption-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes']), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="create_redemption_code">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">可兑换的用户组</label>
                <select name="target_group_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary bg-white">
                    <?php foreach ($availableGroups as $g): ?>
                        <?php if ($g['id'] != 1 && $g['id'] != 2 && $g['id'] != 3 && empty($g['permissions']['manage_users']) && empty($g['permissions']['manage_settings'])): ?>
                            <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">仅能选择除普通用户外的无管理权限的用户组</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">有效天数</label>
                <div class="flex gap-2">
                    <input type="number" id="duration_days" name="duration_days" value="30" min="1" required class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary" placeholder="自定义天数">
                    <select id="duration_preset" onchange="document.getElementById('duration_days').value = this.value" class="w-32 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary bg-white">
                        <option value="7">7天</option>
                        <option value="30" selected>一个月</option>
                        <option value="90">三个月</option>
                        <option value="180">半年</option>
                        <option value="365">一年</option>
                        <option value="36500">永久</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">到期后恢复到</label>
                <select name="fallback_group_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary bg-white">
                    <?php foreach ($availableGroups as $g): ?>
                        <?php if ($g['id'] != 1 && $g['id'] != 3 && empty($g['permissions']['manage_users']) && empty($g['permissions']['manage_settings'])): ?>
                            <option value="<?php echo $g['id']; ?>" <?php echo $g['id'] == 2 ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">默认恢复到普通用户组</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">生成数量</label>
                <input type="number" name="count" value="1" min="1" max="100" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary">
            </div>
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeRedemptionModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium">取消</button>
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 font-medium">生成</button>
            </div>
        </form>
    </div>
</div>

<form id="delete-redemption-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes']), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="hidden">
    <input type="hidden" name="action" value="delete_redemption_code">
    <input type="hidden" name="id" id="delete-redemption-id" value="">
</form>

<form id="mark-sent-redemption-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes']), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="hidden">
    <input type="hidden" name="action" value="mark_redemption_code_sent">
    <input type="hidden" name="id" id="mark-sent-redemption-id" value="">
</form>

<form id="clear-used-redemption-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => 'used']), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="hidden">
    <input type="hidden" name="action" value="clear_used_redemption_codes">
</form>

<form id="clear-unused-redemption-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => 'unused']), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="hidden">
    <input type="hidden" name="action" value="clear_unused_redemption_codes">
</form>

<form id="clear-sent-redemption-form" action="<?php echo htmlspecialchars($routeUrl('/users', ['tab' => 'redemption_codes', 'code_tab' => 'sent']), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="hidden">
    <input type="hidden" name="action" value="clear_sent_redemption_codes">
</form>

<div id="delete-redemption-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[200] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="delete-redemption-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">确认删除</h3>
            <button type="button" onclick="closeDeleteRedemptionModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-6">
            <p id="delete-redemption-message" class="text-gray-600">确定要删除此兑换码吗？此操作不可恢复。</p>
        </div>
        <div class="px-6 py-4 bg-gray-50 flex justify-end gap-3">
            <button type="button" onclick="closeDeleteRedemptionModal()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium transition-colors">取消</button>
            <button type="button" onclick="confirmDeleteRedemption()" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-medium transition-colors">确定删除</button>
        </div>
    </div>
</div>

<div id="clear-used-redemption-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[200] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="clear-used-redemption-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">清除记录</h3>
            <button type="button" onclick="closeClearUsedRedemptionModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-6">
            <p class="text-gray-600">确定要清除所有已使用的兑换码记录吗？此操作不可恢复，并会同步清除用户个人中心中的兑换码使用记录展示。</p>
        </div>
        <div class="px-6 py-4 bg-gray-50 flex justify-end gap-3">
            <button type="button" onclick="closeClearUsedRedemptionModal()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium transition-colors">取消</button>
            <button type="button" onclick="confirmClearUsedRedemption()" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-medium transition-colors">确定清除</button>
        </div>
    </div>
</div>

<div id="clear-unused-redemption-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[200] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="clear-unused-redemption-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">全部删除</h3>
            <button type="button" onclick="closeClearUnusedRedemptionModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-6">
            <p class="text-gray-600">确定要删除所有未使用的兑换码吗？此操作不可恢复。</p>
        </div>
        <div class="px-6 py-4 bg-gray-50 flex justify-end gap-3">
            <button type="button" onclick="closeClearUnusedRedemptionModal()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium transition-colors">取消</button>
            <button type="button" onclick="confirmClearUnusedRedemption()" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-medium transition-colors">确定删除</button>
        </div>
    </div>
</div>

<div id="clear-sent-redemption-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[200] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="clear-sent-redemption-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">全部删除</h3>
            <button type="button" onclick="closeClearSentRedemptionModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-6">
            <p class="text-gray-600">确定要删除所有已发送的兑换码吗？此操作不可恢复。</p>
        </div>
        <div class="px-6 py-4 bg-gray-50 flex justify-end gap-3">
            <button type="button" onclick="closeClearSentRedemptionModal()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium transition-colors">取消</button>
            <button type="button" onclick="confirmClearSentRedemption()" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-medium transition-colors">确定删除</button>
        </div>
    </div>
</div>

<script>
    function openRedemptionModal() {
        var modal = document.getElementById('redemption-modal');
        var panel = document.getElementById('redemption-modal-panel');
        if (!modal || !panel) return;
        modal.classList.remove('opacity-0', 'pointer-events-none');
        panel.classList.remove('scale-95', 'opacity-0');
    }

    function closeRedemptionModal() {
        var modal = document.getElementById('redemption-modal');
        var panel = document.getElementById('redemption-modal-panel');
        if (!modal || !panel) return;
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            modal.classList.add('opacity-0', 'pointer-events-none');
        }, 200);
    }

    let redemptionIdToDelete = null;

    function deleteRedemptionCode(id, shouldClearProfileRecord) {
        redemptionIdToDelete = id;
        var modal = document.getElementById('delete-redemption-modal');
        var panel = document.getElementById('delete-redemption-panel');
        var message = document.getElementById('delete-redemption-message');
        if (message) {
            message.textContent = shouldClearProfileRecord
                ? '确定要删除此兑换码吗？此操作不可恢复，并会同步清除用户个人中心中的该兑换码使用记录展示。'
                : '确定要删除此兑换码吗？此操作不可恢复。';
        }
        if (!modal || !panel) return;
        modal.classList.remove('opacity-0', 'pointer-events-none');
        panel.classList.remove('scale-95', 'opacity-0');
    }

    function closeDeleteRedemptionModal() {
        var modal = document.getElementById('delete-redemption-modal');
        var panel = document.getElementById('delete-redemption-panel');
        if (!modal || !panel) return;
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            modal.classList.add('opacity-0', 'pointer-events-none');
        }, 200);
        redemptionIdToDelete = null;
    }

    function confirmDeleteRedemption() {
        if (!redemptionIdToDelete) return;
        document.getElementById('delete-redemption-id').value = redemptionIdToDelete;
        document.getElementById('delete-redemption-form').submit();
    }

    function copyCode(code) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code).then(function() {
                if (typeof window.showTwToast === 'function') {
                    window.showTwToast({ type: 'success', title: '成功', message: '兑换码已复制' });
                } else {
                    alert('兑换码已复制');
                }
            }).catch(function() {
                fallbackCopyTextToClipboard(code);
            });
        } else {
            fallbackCopyTextToClipboard(code);
        }
    }

    function fallbackCopyTextToClipboard(text) {
        var textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.top = "0";
        textArea.style.left = "0";
        textArea.style.position = "fixed";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            if (typeof window.showTwToast === 'function') {
                window.showTwToast({ type: 'success', title: '成功', message: '兑换码已复制' });
            } else {
                alert('兑换码已复制');
            }
        } catch (err) {
            if (typeof window.showTwToast === 'function') {
                window.showTwToast({ type: 'error', title: '失败', message: '复制失败，请手动复制' });
            } else {
                alert('复制失败，请手动复制');
            }
        }
        document.body.removeChild(textArea);
    }

    function copyAndSendCode(id, code) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code).then(function() {
                document.getElementById('mark-sent-redemption-id').value = id;
                document.getElementById('mark-sent-redemption-form').submit();
            }).catch(function() {
                fallbackCopyAndSend(id, code);
            });
        } else {
            fallbackCopyAndSend(id, code);
        }
    }

    function fallbackCopyAndSend(id, text) {
        var textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.top = "0";
        textArea.style.left = "0";
        textArea.style.position = "fixed";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            document.getElementById('mark-sent-redemption-id').value = id;
            document.getElementById('mark-sent-redemption-form').submit();
        } catch (err) {
            if (typeof window.showTwToast === 'function') {
                window.showTwToast({ type: 'error', title: '失败', message: '复制失败，请手动复制' });
            } else {
                alert('复制失败，请手动复制');
            }
        }
        document.body.removeChild(textArea);
    }

    function clearUsedRedemptionCodes() {
        var modal = document.getElementById('clear-used-redemption-modal');
        var panel = document.getElementById('clear-used-redemption-panel');
        if (!modal || !panel) return;
        modal.classList.remove('opacity-0', 'pointer-events-none');
        panel.classList.remove('scale-95', 'opacity-0');
    }

    function closeClearUsedRedemptionModal() {
        var modal = document.getElementById('clear-used-redemption-modal');
        var panel = document.getElementById('clear-used-redemption-panel');
        if (!modal || !panel) return;
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            modal.classList.add('opacity-0', 'pointer-events-none');
        }, 200);
    }

    function confirmClearUsedRedemption() {
        document.getElementById('clear-used-redemption-form').submit();
    }

    function clearUnusedRedemptionCodes() {
        var modal = document.getElementById('clear-unused-redemption-modal');
        var panel = document.getElementById('clear-unused-redemption-panel');
        if (!modal || !panel) return;
        modal.classList.remove('opacity-0', 'pointer-events-none');
        panel.classList.remove('scale-95', 'opacity-0');
    }

    function closeClearUnusedRedemptionModal() {
        var modal = document.getElementById('clear-unused-redemption-modal');
        var panel = document.getElementById('clear-unused-redemption-panel');
        if (!modal || !panel) return;
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            modal.classList.add('opacity-0', 'pointer-events-none');
        }, 200);
    }

    function confirmClearUnusedRedemption() {
        document.getElementById('clear-unused-redemption-form').submit();
    }

    function clearSentRedemptionCodes() {
        var modal = document.getElementById('clear-sent-redemption-modal');
        var panel = document.getElementById('clear-sent-redemption-panel');
        if (!modal || !panel) return;
        modal.classList.remove('opacity-0', 'pointer-events-none');
        panel.classList.remove('scale-95', 'opacity-0');
    }

    function closeClearSentRedemptionModal() {
        var modal = document.getElementById('clear-sent-redemption-modal');
        var panel = document.getElementById('clear-sent-redemption-panel');
        if (!modal || !panel) return;
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            modal.classList.add('opacity-0', 'pointer-events-none');
        }, 200);
    }

    function confirmClearSentRedemption() {
        document.getElementById('clear-sent-redemption-form').submit();
    }

    (function() {
        var filterForms = Array.prototype.slice.call(document.querySelectorAll('.js-redemption-filter-form'));
        if (!filterForms.length) return;
        var menus = Array.prototype.slice.call(document.querySelectorAll('.js-redemption-filter-menu'));
        menus.forEach(function(menu) {
            if (menu.dataset.filterMenuBound === '1') return;
            menu.dataset.filterMenuBound = '1';
            menu.addEventListener('toggle', function() {
                if (!menu.open) return;
                menus.forEach(function(otherMenu) {
                    if (otherMenu !== menu) {
                        otherMenu.open = false;
                    }
                });
            });
        });
        document.addEventListener('click', function(event) {
            var clickedInsideMenu = event.target.closest('.js-redemption-filter-menu');
            if (clickedInsideMenu) return;
            menus.forEach(function(menu) {
                menu.open = false;
            });
        });
        document.addEventListener('keydown', function(event) {
            if (event.key !== 'Escape') return;
            menus.forEach(function(menu) {
                menu.open = false;
            });
        });
        filterForms.forEach(function(form) {
            if (form.dataset.filterFormBound === '1') return;
            form.dataset.filterFormBound = '1';
            var controls = form.querySelectorAll('.js-redemption-filter-input');
            controls.forEach(function(control) {
                control.addEventListener('change', function() {
                    form.submit();
                });
            });
        });
    })();
</script>
<?php endif; ?>

<script>
    (function() {
        const url = new URL(window.location.href);
        if (url.searchParams.get('_suppress_modal') === '1') {
            url.searchParams.delete('_suppress_modal');
            window.history.replaceState({}, '', url.toString());
        }
        const filterForms = Array.prototype.slice.call(document.querySelectorAll('.js-redemption-filter-form'));
        const menus = Array.prototype.slice.call(document.querySelectorAll('.js-redemption-filter-menu'));
        menus.forEach(function(menu) {
            if (menu.dataset.filterMenuBound === '1') return;
            menu.dataset.filterMenuBound = '1';
            menu.addEventListener('toggle', function() {
                if (!menu.open) return;
                menus.forEach(function(otherMenu) {
                    if (otherMenu !== menu) {
                        otherMenu.open = false;
                    }
                });
            });
        });
        if (!document.body.dataset.filterOutsideCloseBound) {
            document.body.dataset.filterOutsideCloseBound = '1';
            document.addEventListener('click', function(event) {
                const clickedInsideMenu = event.target.closest('.js-redemption-filter-menu');
                if (clickedInsideMenu) return;
                menus.forEach(function(menu) {
                    menu.open = false;
                });
            });
            document.addEventListener('keydown', function(event) {
                if (event.key !== 'Escape') return;
                menus.forEach(function(menu) {
                    menu.open = false;
                });
            });
        }
        filterForms.forEach(function(form) {
            if (form.dataset.filterFormBound === '1') return;
            form.dataset.filterFormBound = '1';
            const controls = form.querySelectorAll('.js-redemption-filter-input');
            controls.forEach(function(control) {
                control.addEventListener('change', function() {
                    form.submit();
                });
            });
        });
        
        // 尝试重新初始化下拉菜单事件，解决动态加载后菜单无法点击的问题
        if (typeof window.reinitDropdowns === 'function') {
            setTimeout(window.reinitDropdowns, 100);
        }
    })();

    const currentUserId = <?php echo (int) ($currentUser['id'] ?? 0); ?>;
    const usersActionUrl = '<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>';

    const availableGroups = <?php echo json_encode($assignableGroups, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    let userModalOriginalGroupId = null;
    let userModalHasMembershipStages = false;
    let userViewActiveUserId = 0;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatScheduleTime(value) {
        if (!value) return '—';
        const text = String(value).trim();
        if (!text) return '—';
        return text.length >= 16 ? text.slice(0, 16) : text;
    }

    function getUserGroupBadgeHtml(user) {
        const color = String(user && user.group_color ? user.group_color : '').trim();
        const iconKey = String(user && user.group_icon ? user.group_icon : '').trim();
        const iconClass = iconKey ? ('fa-solid fa-' + iconKey) : 'fa-solid fa-user';
        const groupName = escapeHtml(String(user && user.group_name ? user.group_name : '未知'));
        if (!color) {
            return '<span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700"><i class="' + escapeHtml(iconClass) + ' mr-1"></i>' + groupName + '</span>';
        }
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium" style="background-color:' + escapeHtml(color) + '20;color:' + escapeHtml(color) + ';"><i class="' + escapeHtml(iconClass) + ' mr-1"></i>' + groupName + '</span>';
    }

    function renderUserViewMembership(user) {
        const section = document.getElementById('user-view-membership-section');
        const container = document.getElementById('user-view-membership');
        if (!section || !container) return;
        const rows = [];
        if (user.membership_expires_at) {
            rows.push('<div class="text-sm bg-amber-50 text-amber-700 px-3 py-2 rounded border border-amber-100"><div><i class="fa-regular fa-clock mr-1"></i>当前阶段：' + escapeHtml(String(user.group_name || '未知')) + '</div><div class="mt-1">到期时间：' + escapeHtml(formatScheduleTime(user.membership_expires_at)) + '</div></div>');
        }
        if (user.pending_target_group_id && user.pending_effective_at && user.pending_expires_at) {
            rows.push('<div class="text-sm bg-blue-50 text-blue-700 px-3 py-2 rounded border border-blue-100"><div><i class="fa-regular fa-hourglass-half mr-1"></i>下一阶段：' + escapeHtml(String(user.pending_group_name || '未知')) + '</div><div class="mt-1">生效时间：' + escapeHtml(formatScheduleTime(user.pending_effective_at)) + '</div><div class="mt-1">到期时间：' + escapeHtml(formatScheduleTime(user.pending_expires_at)) + '</div></div>');
        }
        const queue = Array.isArray(user.pending_queue) ? user.pending_queue : [];
        queue.forEach(function(item, idx) {
            rows.push('<div class="text-sm bg-indigo-50 text-indigo-700 px-3 py-2 rounded border border-indigo-100"><div><i class="fa-regular fa-calendar-plus mr-1"></i>后续阶段' + String(idx + 2) + '：' + escapeHtml(String(item.target_group_name || '未知')) + '</div><div class="mt-1">生效时间：' + escapeHtml(formatScheduleTime(item.effective_at)) + '</div><div class="mt-1">到期时间：' + escapeHtml(formatScheduleTime(item.expires_at)) + '</div></div>');
        });
        if (!rows.length) {
            container.innerHTML = '';
            section.classList.add('hidden');
            return;
        }
        section.classList.remove('hidden');
        container.innerHTML = rows.join('');
    }

    function getAuthActionLabel(action) {
        const text = String(action || '').trim();
        if (text === 'login') return '登录';
        if (text === 'logout') return '退出';
        return text || '未知';
    }

    function getAuthDescription(log) {
        const desc = String(log && log.description ? log.description : '').trim();
        if (desc) return desc;
        const action = String(log && log.action ? log.action : '').trim();
        if (action === 'login') return '登录成功';
        if (action === 'logout') return '主动退出登录';
        return '-';
    }

    function renderUserViewLogs(logs) {
        const tableBody = document.getElementById('user-view-logs-table');
        const cards = document.getElementById('user-view-logs-cards');
        const empty = document.getElementById('user-view-logs-empty');
        const clearBtn = document.getElementById('user-view-clear-logs-btn');
        if (!tableBody || !cards || !empty) return;
        if (!Array.isArray(logs) || logs.length === 0) {
            tableBody.innerHTML = '';
            cards.innerHTML = '';
            empty.classList.remove('hidden');
            if (clearBtn) {
                clearBtn.disabled = true;
                clearBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
            return;
        }
        empty.classList.add('hidden');
        tableBody.innerHTML = logs.map(function(log) {
            return '<tr class="border-b border-gray-100"><td class="py-2 pr-4 whitespace-nowrap text-gray-700">' + escapeHtml(formatScheduleTime(log.created_at)) + '</td><td class="py-2 pr-4 text-gray-700">' + escapeHtml(getAuthActionLabel(log.action)) + '</td><td class="py-2 pr-4 text-gray-600">' + escapeHtml(getAuthDescription(log)) + '</td><td class="py-2 text-gray-600 whitespace-nowrap">' + escapeHtml(String(log.ip_address || '-')) + '</td></tr>';
        }).join('');
        cards.innerHTML = logs.map(function(log) {
            return '<div class="rounded-lg border border-gray-100 p-3 text-xs space-y-1"><div class="text-gray-700"><span class="text-gray-500">登录时间：</span>' + escapeHtml(formatScheduleTime(log.created_at)) + '</div><div class="text-gray-700"><span class="text-gray-500">操作：</span>' + escapeHtml(getAuthActionLabel(log.action)) + '</div><div class="text-gray-700"><span class="text-gray-500">描述：</span>' + escapeHtml(getAuthDescription(log)) + '</div><div class="text-gray-700"><span class="text-gray-500">IP地址：</span>' + escapeHtml(String(log.ip_address || '-')) + '</div></div>';
        }).join('');
        if (clearBtn) {
            clearBtn.disabled = false;
            clearBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    function fetchUserViewLogs(userId) {
        const loading = document.getElementById('user-view-logs-loading');
        if (loading) {
            loading.classList.remove('hidden');
        }
        const formData = new FormData();
        formData.set('action', 'get_user_activity_logs');
        formData.set('user_id', String(userId || '0'));
        fetch(usersActionUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(function(res){ return res.json(); })
        .then(function(data){
            if (data && data.success) {
                const logs = data.data && Array.isArray(data.data.logs) ? data.data.logs : [];
                renderUserViewLogs(logs);
                return;
            }
            renderUserViewLogs([]);
        })
        .catch(function(){
            renderUserViewLogs([]);
        })
        .finally(function(){
            if (loading) {
                loading.classList.add('hidden');
            }
        });
    }

    function clearUserViewAuthLogs() {
        const userId = Number(userViewActiveUserId || 0);
        if (!userId) return;
        const run = function() {
            const btn = document.getElementById('user-view-clear-logs-btn');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            }
            const formData = new FormData();
            formData.set('action', 'clear_user_activity_logs');
            formData.set('user_id', String(userId));
            fetch(usersActionUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(function(res){ return res.json(); })
            .then(function(data){
                if (data && data.success) {
                    if (typeof window.showTwToast === 'function') {
                        window.showTwToast({ type: 'success', title: '成功', message: data.message || '已清除日志记录' });
                    } else {
                        alert(data.message || '已清除日志记录');
                    }
                    fetchUserViewLogs(userId);
                    return;
                }
                if (typeof window.showTwModal === 'function') {
                    window.showTwModal({ type: 'error', title: '错误', message: (data && data.message) ? data.message : '清除失败，请重试' });
                } else {
                    alert((data && data.message) ? data.message : '清除失败，请重试');
                }
            })
            .catch(function(){
                if (typeof window.showTwModal === 'function') {
                    window.showTwModal({ type: 'error', title: '错误', message: '请求失败，请重试' });
                }
            })
            .finally(function(){
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            });
        };

        if (typeof window.showTwModal === 'function') {
            window.showTwModal({
                type: 'warning',
                title: '确认清除',
                message: '确定要清除该用户的登录/退出日志吗？此操作不可恢复。',
                showCancel: true,
                confirmText: '确定清除',
                onConfirm: run
            });
        } else if (confirm('确定要清除该用户的登录/退出日志吗？此操作不可恢复。')) {
            run();
        }
    }

    function clearAllUserAuthLogs() {
        const run = function() {
            const formData = new FormData();
            formData.set('action', 'clear_all_user_activity_logs');
            fetch(usersActionUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(function(res){ return res.json(); })
            .then(function(data){
                if (data && data.success) {
                    if (typeof window.showTwToast === 'function') {
                        window.showTwToast({ type: 'success', title: '成功', message: data.message || '已清除全部日志记录' });
                    } else {
                        alert(data.message || '已清除全部日志记录');
                    }
                    if (Number(userViewActiveUserId || 0) > 0) {
                        fetchUserViewLogs(userViewActiveUserId);
                    }
                    return;
                }
                if (typeof window.showTwModal === 'function') {
                    window.showTwModal({ type: 'error', title: '错误', message: (data && data.message) ? data.message : '清除失败，请重试' });
                } else {
                    alert((data && data.message) ? data.message : '清除失败，请重试');
                }
            })
            .catch(function(){
                if (typeof window.showTwModal === 'function') {
                    window.showTwModal({ type: 'error', title: '错误', message: '请求失败，请重试' });
                }
            });
        };

        if (typeof window.showTwModal === 'function') {
            window.showTwModal({
                type: 'warning',
                title: '确认清除',
                message: '确定要清除全部用户的登录/退出日志吗？此操作不可恢复。',
                showCancel: true,
                confirmText: '确定清除',
                onConfirm: run
            });
        } else if (confirm('确定要清除全部用户的登录/退出日志吗？此操作不可恢复。')) {
            run();
        }
    }

    function closeUserViewModal() {
        const modal = document.getElementById('user-view-modal');
        const panel = document.getElementById('user-view-modal-panel');
        if (!modal || !panel) return;
        userViewActiveUserId = 0;
        panel.classList.add('scale-95', 'opacity-0');
        panel.classList.remove('scale-100', 'opacity-100');
        setTimeout(function() {
            modal.classList.add('opacity-0', 'pointer-events-none');
        }, 200);
    }

    function openUserViewModal(user) {
        if (!user) return;
        const modal = document.getElementById('user-view-modal');
        const panel = document.getElementById('user-view-modal-panel');
        const avatar = document.getElementById('user-view-avatar');
        const titleRow = document.getElementById('user-view-title-row');
        const username = document.getElementById('user-view-username');
        const groupInline = document.getElementById('user-view-group-inline');
        const userId = document.getElementById('user-view-id');
        const email = document.getElementById('user-view-email');
        const loading = document.getElementById('user-view-logs-loading');
        const clearBtn = document.getElementById('user-view-clear-logs-btn');
        if (!modal || !panel || !avatar || !titleRow || !username || !groupInline || !userId || !email || !loading) return;

        userViewActiveUserId = Number(user.id || 0);
        username.textContent = String(user.username || '-');
        userId.textContent = '#' + String(user.id || '');
        email.textContent = String(user.email || '-');
        groupInline.outerHTML = getUserGroupBadgeHtml(user).replace('<span ', '<span id="user-view-group-inline" ');
        if (user.avatar) {
            avatar.innerHTML = '<img src="' + escapeHtml(String(user.avatar)) + '" class="w-full h-full object-cover" />';
        } else {
            avatar.innerHTML = '<i class="fa-solid fa-user"></i>';
        }
        renderUserViewMembership(user);
        loading.classList.remove('hidden');
        renderUserViewLogs([]);
        if (clearBtn) {
            clearBtn.disabled = true;
            clearBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        modal.classList.remove('opacity-0', 'pointer-events-none');
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
        fetchUserViewLogs(user.id || 0);
    }

    function hasMembershipStages(user) {
        if (!user) return false;
        if (user.membership_expires_at) return true;
        if (user.pending_target_group_id && user.pending_effective_at && user.pending_expires_at) return true;
        const queue = Array.isArray(user.pending_queue) ? user.pending_queue : [];
        return queue.length > 0;
    }

    function getSelectedGroupName(selectEl) {
        if (!selectEl) return '';
        const option = selectEl.options[selectEl.selectedIndex];
        if (!option) return '';
        return String(option.textContent || '').replace(/\s*\(已禁用\)\s*$/, '').trim();
    }

    // User functions
    function openUserModal(user = null) {
        const modal = document.getElementById('user-modal');
        if (!modal) return;

        document.getElementById('user-action').value = user ? 'update_user' : 'create_user';
        document.getElementById('user-id').value = user ? user.id : '';
        document.getElementById('confirm-clear-membership-schedule').value = '0';
        document.getElementById('user-modal-title').textContent = user ? '编辑用户' : '添加用户';
        document.getElementById('user-username').value = user ? user.username : '';
        document.getElementById('user-email').value = user ? user.email : '';

        const groupSelect = document.getElementById('user-group');
        const groupContainer = document.getElementById('user-group-container');

        // 重建下拉列表，确保干净状态
        groupSelect.innerHTML = '';
        availableGroups.forEach(function(g) {
            const option = document.createElement('option');
            option.value = g.id;
            option.textContent = g.name;
            groupSelect.appendChild(option);
        });
        
        if (user) {
            userModalOriginalGroupId = String(user.group_id ?? '');
            userModalHasMembershipStages = hasMembershipStages(user);
            const isSelf = String(user.id ?? '') === String(currentUserId);
            const isSuperAdminGroup = String(user.group_id ?? '') === '1';
            const isNormalAdminGroup = String(user.group_id ?? '') === '3';

            // 超级管理员编辑自身，或者普通管理员编辑自身时，都不显示所属用户组选项
            if (isSelf && (isSuperAdminGroup || isNormalAdminGroup)) {
                if (groupContainer) {
                    groupContainer.classList.add('hidden');
                    groupContainer.style.display = 'none';
                }
                if (groupSelect) groupSelect.disabled = true;

                let hiddenInput = document.getElementById('hidden-group-id');
                if (!hiddenInput) {
                    hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.id = 'hidden-group-id';
                    hiddenInput.name = 'group_id';
                    if (groupSelect && groupSelect.parentNode) {
                        groupSelect.parentNode.appendChild(hiddenInput);
                    }
                }
                hiddenInput.value = '1';
            } else {
                if (groupContainer) {
                    groupContainer.classList.remove('hidden');
                    groupContainer.style.display = '';
                }
                if (groupSelect) {
                    const userGroupId = user.group_id;
                    // 检查用户当前所属用户组是否在下拉列表中，如果不在则添加（说明该用户组已被禁用）
                    let found = false;
                    for (let i = 0; i < groupSelect.options.length; i++) {
                        if (String(groupSelect.options[i].value) === String(userGroupId)) {
                            found = true;
                            break;
                        }
                    }
                    if (!found && userGroupId && Number(user.group_disabled || 0) === 1) {
                        const option = document.createElement('option');
                        option.value = userGroupId;
                        option.textContent = user.group_name + ' (已禁用)';
                        groupSelect.appendChild(option);
                    }
                    groupSelect.value = userGroupId;
                    groupSelect.disabled = false;
                }
                const hiddenInput = document.getElementById('hidden-group-id');
                if (hiddenInput) hiddenInput.remove();
            }
        } else {
            userModalOriginalGroupId = null;
            userModalHasMembershipStages = false;
            // 添加用户
            if (groupContainer) {
                groupContainer.classList.remove('hidden');
                groupContainer.style.display = '';
            }
            if (groupSelect) {
                groupSelect.value = '2'; // 默认普通用户
                groupSelect.disabled = false;
            }
            const hiddenInput = document.getElementById('hidden-group-id');
            if (hiddenInput) hiddenInput.remove();
        }
        
        const pwdInput = document.getElementById('user-password');
        const pwdHint = document.getElementById('user-password-hint');
        if (user) {
            pwdInput.required = false;
            pwdHint.classList.remove('hidden');
        } else {
            pwdInput.required = true;
            pwdHint.classList.add('hidden');
        }
        pwdInput.value = '';
        
        modal.classList.remove('pointer-events-none');
        modal.classList.remove('opacity-0');
        const panel = document.getElementById('user-modal-panel');
        if (panel) {
            panel.classList.remove('scale-95', 'opacity-0');
            panel.classList.add('scale-100', 'opacity-100');
        }
    }
    
    function closeUserModal() {
        const modal = document.getElementById('user-modal');
        if (modal) {
            modal.classList.add('pointer-events-none');
            modal.classList.add('opacity-0');
            const panel = document.getElementById('user-modal-panel');
            if (panel) {
                panel.classList.remove('scale-100', 'opacity-100');
                panel.classList.add('scale-95', 'opacity-0');
            }
        }
    }

    function actionUser(id, action, message) {
        if (typeof window.showTwModal === 'function') {
            window.showTwModal({
                type: 'warning',
                title: '确认操作',
                message: message,
                showCancel: true,
                confirmText: '确定',
                onConfirm: function() {
                    document.getElementById('delete-action').value = action;
                    document.getElementById('delete-user-id').value = id;
                    document.getElementById('delete-form').submit();
                }
            });
        } else {
            if (confirm(message)) {
                document.getElementById('delete-action').value = action;
                document.getElementById('delete-user-id').value = id;
                document.getElementById('delete-form').submit();
            }
        }
    }

    function deleteUser(id) {
        if (typeof window.showTwModal === 'function') {
            window.showTwModal({
                type: 'warning',
                title: '确认删除',
                message: '确定要删除该用户吗？此操作不可恢复。',
                showCancel: true,
                confirmText: '确定删除',
                onConfirm: function() {
                    document.getElementById('delete-action').value = 'delete_user';
                    document.getElementById('delete-user-id').value = id;
                    document.getElementById('delete-form').submit();
                }
            });
        } else {
            if (confirm('确定要删除该用户吗？此操作不可恢复。')) {
                document.getElementById('delete-action').value = 'delete_user';
                document.getElementById('delete-user-id').value = id;
                document.getElementById('delete-form').submit();
            }
        }
    }

    function openApproveModal(userId) {
        document.getElementById('approve-user-id').value = userId;
        const modal = document.getElementById('approve-modal');
        if (!modal) return;
        
        modal.classList.remove('pointer-events-none');
        modal.classList.remove('opacity-0');
        const panel = document.getElementById('approve-modal-panel');
        if (panel) {
            panel.classList.remove('scale-95', 'opacity-0');
            panel.classList.add('scale-100', 'opacity-100');
        }
    }

    function closeApproveModal() {
        const modal = document.getElementById('approve-modal');
        if (modal) {
            modal.classList.add('pointer-events-none');
            modal.classList.add('opacity-0');
            const panel = document.getElementById('approve-modal-panel');
            if (panel) {
                panel.classList.remove('scale-100', 'opacity-100');
                panel.classList.add('scale-95', 'opacity-0');
            }
        }
    }

    // Group functions
    function openGroupModal(group = null) {
        const modal = document.getElementById('group-modal');
        if (!modal) {
            return;
        }
        
        document.getElementById('group-action').value = group ? 'update_group' : 'create_group';
        document.getElementById('group-id').value = group ? group.id : '';
        document.getElementById('group-modal-title').textContent = group ? '编辑用户组' : '添加用户组';

        const nameInput = document.getElementById('group-name');
        nameInput.value = group ? group.name : '';
        // 只有非超级管理员组可以编辑名称，超级管理员组(ID=1)名称只读
        if (group && group.id == 1) {
            nameInput.readOnly = true;
            nameInput.classList.add('bg-gray-100');
        } else {
            nameInput.readOnly = false;
            nameInput.classList.remove('bg-gray-100');
        }

        const iconInput = document.getElementById('group-icon');
        if (iconInput) {
            iconInput.value = group && typeof group.icon === 'string' ? group.icon : '';
            const allowedIconKeys = ['', <?php echo implode(', ', array_map(static fn(string $key): string => "'" . addslashes($key) . "'", array_keys($groupIconOptions))); ?>];
            if (!allowedIconKeys.includes(iconInput.value)) {
                iconInput.value = '';
            }
            updateGroupIconDisplay(iconInput.value);
        }

        // 设置颜色
        const colorInput = document.getElementById('group-color');
        const colorTextInput = document.getElementById('group-color-text');
        const colorPreview = document.getElementById('group-color-preview');
        const colorPreviewBadge = document.getElementById('group-color-preview-badge');

        if (group && group.color && group.color.trim() !== '') {
            colorInput.value = group.color;
            colorTextInput.value = group.color;
            updateColorPreview(group.color);
        } else {
            colorInput.value = '#6B7280';
            colorTextInput.value = '';
            colorPreview.classList.add('hidden');
        }
        syncGroupIconColor();

        const storageLimitInput = document.getElementById('group-storage-limit-gb');
        if (storageLimitInput) {
            const storageLimitValue = group && typeof group.storage_limit_gb !== 'undefined' ? Number(group.storage_limit_gb) : 0;
            storageLimitInput.value = Number.isFinite(storageLimitValue) && storageLimitValue > 0 ? String(storageLimitValue) : '0';
            if (group && group.id == 1) {
                storageLimitInput.value = '0';
                storageLimitInput.readOnly = true;
                storageLimitInput.classList.add('bg-gray-100');
            } else {
                storageLimitInput.readOnly = false;
                storageLimitInput.classList.remove('bg-gray-100');
            }
        }

        // Reset checkboxes
        document.querySelectorAll('#group-form input[type="checkbox"]').forEach(cb => {
            cb.checked = false;
            cb.disabled = false;
        });

        // 设置权限复选框
        if (group && group.permissions) {
            // 检查是否拥有 all 权限（超级管理员）
            const hasAllPerm = group.permissions.all === true;
            if (hasAllPerm) {
                // 超级管理员：所有权限勾选
                document.querySelectorAll('#normal-perms input[type="checkbox"]').forEach(cb => {
                    cb.checked = true;
                });
            } else {
                // 普通用户组：根据权限设置勾选状态
                if (group.permissions.login) document.getElementById('perm-login').checked = true;
                if (group.permissions.create) document.getElementById('perm-create').checked = true;
                if (group.permissions.create_image) document.getElementById('perm-create-image').checked = true;
                if (group.permissions.create_video) document.getElementById('perm-create-video').checked = true;
                if (group.permissions.create_audio) document.getElementById('perm-create-audio').checked = true;
                if (group.permissions.create_article) document.getElementById('perm-create-article').checked = true;
                const hasManageUsersApprovePerm = !!group.permissions.manage_users_approve;
                const hasManageUsersRejectBlacklistPerm = !!group.permissions.manage_users_reject_blacklist;
                const hasManageUsersUnbanPerm = !!group.permissions.manage_users_unban;
                const hasManageUsersEditPerm = !!group.permissions.manage_users_edit;
                const hasManageUsersToggleStatusPerm = !!group.permissions.manage_users_toggle_status;
                const hasManageUsersDeletePerm = !!group.permissions.manage_users_delete;
                const hasManageUsersSubPerm = hasManageUsersApprovePerm || hasManageUsersRejectBlacklistPerm || hasManageUsersUnbanPerm || hasManageUsersEditPerm || hasManageUsersToggleStatusPerm || hasManageUsersDeletePerm;
                if (group.permissions.manage_users) {
                    document.getElementById('perm-users').checked = true;
                    if (!hasManageUsersSubPerm) {
                        document.getElementById('perm-users-approve').checked = true;
                        document.getElementById('perm-users-reject-blacklist').checked = true;
                        document.getElementById('perm-users-unban').checked = true;
                        document.getElementById('perm-users-edit').checked = true;
                        document.getElementById('perm-users-toggle-status').checked = true;
                        document.getElementById('perm-users-delete').checked = true;
                    }
                }
                if (hasManageUsersApprovePerm) document.getElementById('perm-users-approve').checked = true;
                if (hasManageUsersRejectBlacklistPerm) document.getElementById('perm-users-reject-blacklist').checked = true;
                if (hasManageUsersUnbanPerm) document.getElementById('perm-users-unban').checked = true;
                if (hasManageUsersEditPerm) document.getElementById('perm-users-edit').checked = true;
                if (!!group.permissions.manage_users_toggle_status) document.getElementById('perm-users-toggle-status').checked = true;
                if (hasManageUsersDeletePerm) document.getElementById('perm-users-delete').checked = true;
                if (group.permissions.manage_settings) document.getElementById('perm-settings').checked = true;
                if (group.permissions.manage_categories) document.getElementById('perm-categories').checked = true;
            }
        }

        // 触发 create 权限 change 事件以更新细分权限状态
        if (permCreateCheckbox) {
            permCreateCheckbox.dispatchEvent(new Event('change'));
        }
        if (permUsersCheckbox) {
            permUsersCheckbox.dispatchEvent(new Event('change'));
            // 手动触发一次子权限的同步，确保 opacity 状态正确
            const usersManagePermsDiv = document.getElementById('users-manage-perms');
            const usersManagePermCheckboxes = usersManagePermsDiv ? usersManagePermsDiv.querySelectorAll('input[type="checkbox"]') : [];
            if (usersManagePermsDiv && usersManagePermCheckboxes.length > 0) {
                usersManagePermsDiv.style.opacity = '1';
            }
        }
        
        // 特殊处理 ID=1 超级管理员组
        if (group && group.id == 1) {
            // 超级管理员拥有一切权限，界面上所有权限勾选且不可更改
            document.querySelectorAll('#normal-perms input[type="checkbox"], #media-perms input[type="checkbox"], #users-manage-perms input[type="checkbox"]').forEach(cb => {
                cb.checked = true;
                cb.disabled = true;
            });
            // 添加提示信息
            const noticeSlot = document.getElementById('superadmin-notice-slot');
            if (noticeSlot && !noticeSlot.querySelector('.superadmin-notice')) {
                const notice = document.createElement('div');
                notice.className = 'superadmin-notice text-xs text-gray-500 bg-gray-50 p-2 rounded mt-2 mb-3';
                notice.innerHTML = '<i class="fa-solid fa-info-circle mr-1"></i>超级管理员组拥有全部权限且不可更改';
                noticeSlot.appendChild(notice);
            }
            // 隐藏细分权限区域的边框，但保留缩进层级
            if (mediaPermsDiv) {
                mediaPermsDiv.style.borderLeft = 'none';
                mediaPermsDiv.style.paddingLeft = '1rem';
                mediaPermsDiv.style.marginLeft = '1.5rem';
            }
            if (usersManagePermsDiv) {
                usersManagePermsDiv.style.borderLeft = 'none';
                usersManagePermsDiv.style.paddingLeft = '1rem';
                usersManagePermsDiv.style.marginLeft = '1.5rem';
                usersManagePermsDiv.style.opacity = '1';
            }
        } else {
            // 非超级管理员组，移除提示信息，恢复样式
            const notice = document.querySelector('#superadmin-notice-slot .superadmin-notice');
            if (notice) {
                notice.remove();
            }
            if (mediaPermsDiv) {
                mediaPermsDiv.style.borderLeft = '2px solid #e5e7eb';
                mediaPermsDiv.style.paddingLeft = '1rem';
                mediaPermsDiv.style.marginLeft = '1.5rem';
            }
            if (usersManagePermsDiv) {
                usersManagePermsDiv.style.borderLeft = '2px solid #e5e7eb';
                usersManagePermsDiv.style.paddingLeft = '1rem';
                usersManagePermsDiv.style.marginLeft = '1.5rem';
            }
        }
        
        modal.classList.remove('pointer-events-none');
        modal.classList.remove('opacity-0');
        const panel = document.getElementById('group-modal-panel');
        if (panel) {
            panel.classList.remove('scale-95', 'opacity-0');
            panel.classList.add('scale-100', 'opacity-100');
        }
    }
    
    function closeGroupModal() {
        const modal = document.getElementById('group-modal');
        if (modal) {
            modal.classList.add('pointer-events-none');
            modal.classList.add('opacity-0');
            const panel = document.getElementById('group-modal-panel');
            if (panel) {
                panel.classList.remove('scale-100', 'opacity-100');
                panel.classList.add('scale-95', 'opacity-0');
            }
        }
        closeGroupIconPicker();
        // 清理超级管理员提示信息
        const notice = document.querySelector('#superadmin-notice-slot .superadmin-notice');
        if (notice) {
            notice.remove();
        }
        // 恢复细分权限区域的样式
        const mediaPermsDiv = document.getElementById('media-perms');
        if (mediaPermsDiv) {
            mediaPermsDiv.style.borderLeft = '2px solid #e5e7eb';
            mediaPermsDiv.style.paddingLeft = '1rem';
            mediaPermsDiv.style.marginLeft = '1.5rem';
        }
        const usersManagePermsDiv = document.getElementById('users-manage-perms');
        if (usersManagePermsDiv) {
            usersManagePermsDiv.style.borderLeft = '2px solid #e5e7eb';
            usersManagePermsDiv.style.paddingLeft = '1rem';
            usersManagePermsDiv.style.marginLeft = '1.5rem';
        }
    }

    function deleteGroup(id) {
        if (typeof window.showTwModal === 'function') {
            window.showTwModal({
                type: 'warning',
                title: '确认删除',
                message: '确定要删除该用户组吗？如果该组下还有用户，将无法删除。',
                showCancel: true,
                confirmText: '确定删除',
                onConfirm: function() {
                    document.getElementById('delete-action').value = 'delete_group';
                    document.getElementById('delete-group-id').value = id;
                    document.getElementById('delete-form').submit();
                }
            });
        } else {
            if (confirm('确定要删除该用户组吗？\n注意：如果该组下还有用户，将无法删除。')) {
                document.getElementById('delete-action').value = 'delete_group';
                document.getElementById('delete-group-id').value = id;
                document.getElementById('delete-form').submit();
            }
        }
    }

    function toggleGroupDisabled(id, enable) {
        const action = 'toggle_group_disabled';
        const message = enable 
            ? '确定要禁用该用户组吗？禁用后，该用户组将不会在添加用户时显示。该用户组下的所有在线用户将被强制下线。'
            : '确定要启用该用户组吗？';
        if (typeof window.showTwModal === 'function') {
            window.showTwModal({
                type: 'warning',
                title: enable ? '确认禁用' : '确认启用',
                message: message,
                showCancel: true,
                confirmText: '确定',
                onConfirm: function() {
                    document.getElementById('delete-action').value = action;
                    document.getElementById('delete-group-id').value = id;
                    document.getElementById('delete-form').submit();
                }
            });
        } else {
            if (confirm(message)) {
                document.getElementById('delete-action').value = action;
                document.getElementById('delete-group-id').value = id;
                document.getElementById('delete-form').submit();
            }
        }
    }

    const iconInput = document.getElementById('group-icon');
    const iconTriggerIcon = document.getElementById('group-icon-trigger-i');
    const iconPickerModal = document.getElementById('group-icon-picker-modal');
    const iconPickerPanel = document.getElementById('group-icon-picker-panel');
    const iconOptionButtons = iconPickerModal ? iconPickerModal.querySelectorAll('.group-icon-option') : [];
    const iconOptionElements = iconPickerModal ? iconPickerModal.querySelectorAll('.group-icon-option-i') : [];
    const groupIconLabels = <?php echo json_encode($groupIconOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const colorInput = document.getElementById('group-color');
    const colorTextInput = document.getElementById('group-color-text');
    const colorPreview = document.getElementById('group-color-preview');
    const colorPreviewBadge = document.getElementById('group-color-preview-badge');
    const colorPreviewIcon = document.getElementById('group-color-preview-icon');
    const colorPreviewText = document.getElementById('group-color-preview-text');
    const groupNameInput = document.getElementById('group-name');

    function getCurrentGroupColor() {
        if (!colorTextInput) {
            return '';
        }
        const color = colorTextInput.value.trim();
        return /^#[0-9A-Fa-f]{6}$/.test(color) ? color : '';
    }

    function syncGroupIconColor() {
        const color = getCurrentGroupColor();
        if (iconTriggerIcon) {
            iconTriggerIcon.style.color = color || '';
        }
        iconOptionElements.forEach(iconEl => {
            iconEl.style.color = color || '';
        });
    }

    function updateGroupIconDisplay(iconKey) {
        if (!iconInput || !iconTriggerIcon) {
            return;
        }
        const normalizedIconKey = typeof iconKey === 'string' ? iconKey : '';
        const hasCustomIcon = normalizedIconKey !== '' && Object.prototype.hasOwnProperty.call(groupIconLabels, normalizedIconKey);
        const showIconKey = hasCustomIcon ? normalizedIconKey : 'user';
        iconInput.value = hasCustomIcon ? normalizedIconKey : '';
        iconTriggerIcon.className = 'fa-solid fa-' + showIconKey + ' text-lg';
        iconOptionButtons.forEach(button => {
            const value = button.getAttribute('data-icon-value') || '';
            const selected = value === iconInput.value;
            button.classList.toggle('border-primary', selected);
            button.classList.toggle('bg-primary/10', selected);
            button.classList.toggle('text-primary', selected);
        });
        syncGroupIconColor();
        if (colorTextInput) {
            const currentColor = colorTextInput.value.trim();
            if (/^#[0-9A-Fa-f]{6}$/.test(currentColor)) {
                updateColorPreview(currentColor);
            }
        }
    }

    function openGroupIconPicker() {
        if (!iconPickerModal || !iconPickerPanel) {
            return;
        }
        iconPickerModal.classList.remove('pointer-events-none', 'opacity-0');
        iconPickerPanel.classList.remove('scale-95', 'opacity-0');
        iconPickerPanel.classList.add('scale-100', 'opacity-100');
    }

    function closeGroupIconPicker() {
        if (!iconPickerModal || !iconPickerPanel) {
            return;
        }
        iconPickerModal.classList.add('pointer-events-none', 'opacity-0');
        iconPickerPanel.classList.remove('scale-100', 'opacity-100');
        iconPickerPanel.classList.add('scale-95', 'opacity-0');
    }

    iconOptionButtons.forEach(button => {
        button.addEventListener('click', function() {
            const value = button.getAttribute('data-icon-value') || '';
            updateGroupIconDisplay(value);
            closeGroupIconPicker();
        });
    });

    if (iconPickerModal) {
        iconPickerModal.addEventListener('click', function(event) {
            if (event.target === iconPickerModal) {
                closeGroupIconPicker();
            }
        });
    }

    if (colorInput && colorTextInput) {
        // 颜色选择器变化时更新文本框和预览
        colorInput.addEventListener('input', function() {
            colorTextInput.value = colorInput.value;
            updateColorPreview(colorInput.value);
            syncGroupIconColor();
        });

        // 文本框变化时更新颜色选择器和预览
        colorTextInput.addEventListener('input', function() {
            const color = colorTextInput.value.trim();
            if (color && /^#[0-9A-Fa-f]{6}$/.test(color)) {
                colorInput.value = color;
                updateColorPreview(color);
                syncGroupIconColor();
            } else if (!color) {
                colorPreview.classList.add('hidden');
                syncGroupIconColor();
            }
        });
    }

    function updateColorPreview(color) {
        if (color && colorPreview && colorPreviewBadge) {
            colorPreview.classList.remove('hidden');
            colorPreviewBadge.style.backgroundColor = color + '20'; // 20% 透明度
            colorPreviewBadge.style.color = color;
            if (colorPreviewIcon) {
                const iconKey = iconInput && iconInput.value ? iconInput.value : 'user';
                colorPreviewIcon.className = 'fa-solid fa-' + iconKey + ' text-base';
            }
            if (colorPreviewText) {
                const groupName = groupNameInput ? groupNameInput.value.trim() : '';
                colorPreviewText.textContent = groupName !== '' ? groupName : '用户组名称';
            }
        }
    }

    if (groupNameInput) {
        groupNameInput.addEventListener('input', function() {
            if (colorPreview && !colorPreview.classList.contains('hidden')) {
                const groupName = groupNameInput.value.trim();
                if (colorPreviewText) {
                    colorPreviewText.textContent = groupName !== '' ? groupName : '用户组名称';
                }
            }
        });
    }

    function clearGroupColor() {
        if (colorInput) colorInput.value = '#6B7280';
        if (colorTextInput) colorTextInput.value = '';
        if (colorPreview) colorPreview.classList.add('hidden');
        syncGroupIconColor();
    }

    // AJAX Form submission handling
    document.querySelectorAll('#user-form, #group-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (form.id === 'user-form') {
                const actionInput = document.getElementById('user-action');
                const groupSelect = document.getElementById('user-group');
                const confirmInput = document.getElementById('confirm-clear-membership-schedule');
                const isUpdate = actionInput && actionInput.value === 'update_user';
                const currentGroupId = groupSelect ? String(groupSelect.value ?? '') : '';
                const isGroupChanged = isUpdate && userModalOriginalGroupId !== null && currentGroupId !== '' && currentGroupId !== String(userModalOriginalGroupId);
                const needsConfirm = isGroupChanged && userModalHasMembershipStages && (!confirmInput || confirmInput.value !== '1');
                if (needsConfirm) {
                    e.preventDefault();
                    const targetGroupName = getSelectedGroupName(groupSelect) || '目标';
                    const message = '是否清空该用户当前所有生效或待生效的会员信息，并修改为“' + targetGroupName + '”用户组？';
                    if (typeof window.showTwModal === 'function') {
                        window.showTwModal({
                            type: 'warning',
                            title: '确认修改用户组',
                            message: message,
                            showCancel: true,
                            confirmText: '是，继续',
                            cancelText: '否',
                            onConfirm: function() {
                                if (confirmInput) confirmInput.value = '1';
                                form.requestSubmit();
                            }
                        });
                    } else {
                        if (confirm(message)) {
                            if (confirmInput) confirmInput.value = '1';
                            form.requestSubmit();
                        }
                    }
                    return;
                }
            }
            e.preventDefault();
            // 如果 select 被 disabled，需要重新启用才能提交数据
            const disabledInputs = form.querySelectorAll(':disabled');
            disabledInputs.forEach(input => input.disabled = false);
            
            const formData = new FormData(form);
            if (form.id === 'user-form') {
                const confirmInput = document.getElementById('confirm-clear-membership-schedule');
                if (confirmInput) confirmInput.value = '0';
            }
            const actionUrl = form.getAttribute('action'); // 明确获取属性值，避免 id="action" 的 input 覆盖
            
            fetch(actionUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                const afterSubmit = () => {
                    if (data.success) {
                        // 如果是信息类型的提示（如未做修改），不刷新页面，只是关闭弹窗
                        if (data.type === 'info') {
                            if (typeof window.showTwToast === 'function') {
                                window.showTwToast({ type: 'info', title: '提示', message: data.message });
                            } else {
                                alert(data.message);
                            }
                            return;
                        }
                        const url = new URL(window.location.href);
                        url.searchParams.set('_suppress_modal', '1');
                        window.location.href = url.toString();
                    } else {
                        window.location.reload();
                    }
                };

                if (data.success) {
                    if (form.id === 'user-form') {
                        closeUserModal();
                    } else if (form.id === 'group-form') {
                        closeGroupModal();
                    }
                }

                if (data.type === 'info') {
                    afterSubmit();
                } else if (typeof window.showTwModal === 'function') {
                    if (data.success) {
                        sessionStorage.setItem('tw_pending_toast', JSON.stringify({
                            type: data.type || 'success',
                            title: data.type === 'info' ? '提示' : '成功',
                            message: data.message
                        }));
                        afterSubmit();
                    } else {
                        window.showTwModal({
                            type: 'error',
                            title: '错误',
                            message: data.message
                        });
                    }
                } else if (data.success) {
                    afterSubmit();
                } else {
                    window.showTwToast({ type: 'error', title: '错误', message: data.message });
                }
            })
            .catch(err => {
                if (typeof window.showTwModal === 'function') {
                    window.showTwModal({ type: 'error', title: '错误', message: '请求失败，请重试' });
                }
            });
            
            // 恢复 disabled 状态
            disabledInputs.forEach(input => input.disabled = true);
        });
    });

    // 创作内容与细分权限复选框联动
    const permCreateCheckbox = document.getElementById('perm-create');
    const mediaPermsDiv = document.getElementById('media-perms');
    const mediaPermCheckboxes = mediaPermsDiv ? mediaPermsDiv.querySelectorAll('input[type="checkbox"]') : [];
    const permUsersCheckbox = document.getElementById('perm-users');
    const usersManagePermsDiv = document.getElementById('users-manage-perms');
    const usersManagePermCheckboxes = usersManagePermsDiv ? usersManagePermsDiv.querySelectorAll('input[type="checkbox"]') : [];

    if (permCreateCheckbox && mediaPermsDiv) {
        // 初始化：根据 create 权限状态决定细分权限是否启用
        if (!permCreateCheckbox.checked) {
            mediaPermsDiv.style.opacity = '0.5';
            mediaPermCheckboxes.forEach(cb => cb.disabled = true);
        }

        // create 复选框变化
        permCreateCheckbox.addEventListener('change', function() {
            if (this.checked) {
                mediaPermsDiv.style.opacity = '1';
                mediaPermCheckboxes.forEach(cb => cb.disabled = false);
            } else {
                mediaPermsDiv.style.opacity = '0.5';
                mediaPermCheckboxes.forEach(cb => {
                    cb.disabled = true;
                    cb.checked = false;
                });
            }
        });
    }

    if (permUsersCheckbox && usersManagePermsDiv) {
        const syncUsersManageState = function() {
            // 不再禁用子项，只保留视觉反馈（如果需要）
            // 目前需求是可以直接勾选子项，所以取消半透明和 disabled
            usersManagePermsDiv.style.opacity = '1';
            usersManagePermCheckboxes.forEach(cb => {
                cb.disabled = false;
            });
        };
        const syncUsersParentState = function() {
            const checkedCount = Array.from(usersManagePermCheckboxes).filter(cb => cb.checked).length;
            permUsersCheckbox.checked = checkedCount > 0;
            usersManagePermsDiv.style.opacity = '1';
        };
        if (!permUsersCheckbox.checked && Array.from(usersManagePermCheckboxes).some(cb => cb.checked)) {
            permUsersCheckbox.checked = true;
        }
        syncUsersManageState();
        permUsersCheckbox.addEventListener('change', function(e) {
            if (this.checked) {
                usersManagePermsDiv.style.opacity = '1';
                usersManagePermCheckboxes.forEach(cb => {
                    cb.disabled = false;
                    if (e && e.isTrusted) {
                        cb.checked = true;
                    }
                });
            } else {
                // 如果用户手动取消勾选主项，则自动取消所有子项
                if (e && e.isTrusted) {
                    usersManagePermCheckboxes.forEach(cb => {
                        cb.checked = false;
                    });
                }
                syncUsersManageState();
            }
        });
        usersManagePermCheckboxes.forEach(function(cb) {
            cb.addEventListener('change', syncUsersParentState);
        });
    }
</script>
