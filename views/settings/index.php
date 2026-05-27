<?php
$settingsTab = trim((string) ($_GET['tab'] ?? 'site'));

$hasManageSettings = !empty($currentUser['permissions']['all']) || !empty($currentUser['permissions']['manage_settings']);
$hasManageCategories = !empty($currentUser['permissions']['all']) || !empty($currentUser['permissions']['manage_categories']);

$settingsMenus = [];
if ($hasManageSettings) {
    $settingsMenus[] = ['key' => 'site', 'label' => '网站设置', 'icon' => 'fa-globe'];
    $settingsMenus[] = ['key' => 'external', 'label' => '外部资源', 'icon' => 'fa-link'];
    $settingsMenus[] = ['key' => 'permission', 'label' => '权限设置', 'icon' => 'fa-shield'];
    $settingsMenus[] = ['key' => 'login', 'label' => '登录选项', 'icon' => 'fa-right-to-bracket'];
    $settingsMenus[] = ['key' => 'attachment', 'label' => '附件设置', 'icon' => 'fa-paperclip'];
    $settingsMenus[] = ['key' => 'mail', 'label' => '邮件通知', 'icon' => 'fa-envelope'];
}
if ($hasManageCategories) {
    $settingsMenus[] = ['key' => 'category', 'label' => '分类管理', 'icon' => 'fa-tags'];
}
$settingsMenus[] = ['key' => 'about', 'label' => '关于', 'icon' => 'fa-circle-info'];

$validTabs = array_column($settingsMenus, 'key');
if (!in_array($settingsTab, $validTabs, true)) {
    $settingsTab = $validTabs[0] ?? 'about';
}

$settingsUrl = static function (string $tabKey = 'site') use ($routeUrl): string {
    return $routeUrl('/settings', ['tab' => $tabKey]);
};
?>
<div id="settings-page" class="w-full flex-grow flex flex-col min-h-0" style="flex: 1 1 0%; display: flex; flex-direction: column; min-height: 0;">
    <div class="flex flex-1 bg-white rounded-lg sm:rounded-xl shadow-md overflow-hidden min-h-0">
        <aside class="hidden md:flex flex-col w-[160px] flex-shrink-0 bg-white border-r border-gray-100/70">
            <div class="flex flex-col">
                <div class="p-2.5 sm:p-6 text-center border-b border-gray-100 flex-shrink-0">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-gradient-to-r from-primary to-secondary rounded-full flex items-center justify-center text-white mx-auto mb-2 sm:mb-3 text-xl sm:text-2xl shadow-lg">
                        <i class="fa-solid fa-gear"></i>
                    </div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-800 truncate">系统设置</h2>
                </div>
                <nav class="p-4 space-y-1 flex-1 overflow-y-auto" id="settings-nav">
                    <?php foreach ($settingsMenus as $item): ?>
                        <a href="<?php echo htmlspecialchars($settingsUrl($item['key']), ENT_QUOTES, 'UTF-8'); ?>" data-settings-tab="<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>" data-settings-label="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $settingsTab === $item['key'] ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base cursor-pointer">
                            <i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </aside>
        <section class="flex-1 min-w-0 flex flex-col bg-white overflow-hidden">
            <div class="md:hidden sticky top-0 z-30 bg-gradient-to-r from-primary to-secondary shadow-sm flex-shrink-0">
                <div class="px-4 py-2.5">
                    <div class="relative" data-dropdown-root>
                        <div class="flex items-center justify-between gap-3 cursor-pointer" data-dropdown-trigger aria-expanded="false">
                            <div class="min-w-0 inline-flex items-center gap-2 text-base font-semibold text-white truncate">
                                <i class="fa-solid fa-gear text-white text-base w-4 text-center inline-block"></i>
                                <span class="truncate" id="settings-mobile-title">系统设置</span>
                            </div>
                            <div class="px-3 h-9 rounded-lg border border-white/30 text-white hover:bg-white/20 transition-colors inline-flex items-center justify-center gap-2 flex-shrink-0" id="settings-mobile-menu-btn">
                                <i class="fa-solid fa-bars text-base"></i>
                                <span class="text-sm">菜单</span>
                            </div>
                        </div>
                        <div class="hidden absolute right-0 top-full mt-2 w-max max-w-[90vw] whitespace-nowrap rounded-xl border border-gray-100 bg-white shadow-lg p-3 space-y-2 z-50" data-dropdown-panel data-mobile-inline="1">
                            <div class="space-y-1" id="settings-nav-mobile">
                                <?php foreach ($settingsMenus as $item): ?>
                                    <a href="<?php echo htmlspecialchars($settingsUrl($item['key']), ENT_QUOTES, 'UTF-8'); ?>" data-settings-tab="<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>" data-settings-label="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $settingsTab === $item['key'] ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?> flex items-center px-3 py-2.5 rounded-lg transition-colors text-base cursor-pointer">
                                        <i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?> w-4 text-center text-base mr-2 inline-block"></i>
                                        <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-4 sm:p-6 flex-1 overflow-y-auto min-h-0">
                <?php foreach ($settingsMenus as $item): ?>
                    <div data-settings-panel="<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $settingsTab === $item['key'] ? '' : 'hidden'; ?>">
                        <?php include __DIR__ . '/' . $item['key'] . '.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</div>
<script>
(function(){
    var links = document.querySelectorAll('[data-settings-tab]');
    var panels = document.querySelectorAll('[data-settings-panel]');
    var params = new URLSearchParams(window.location.search);
    var current = params.get('tab') || 'site';
    var activeClasses = ['bg-primary/10', 'text-primary'];
    var inactiveClasses = ['text-gray-600', 'hover:bg-gray-50', 'hover:text-gray-900'];
    var mobileTitle = document.getElementById('settings-mobile-title');

    function setActive(key, label, updateUrl) {
        links.forEach(function(link){
            var isActive = link.getAttribute('data-settings-tab') === key;
            activeClasses.forEach(function(cls){ link.classList.toggle(cls, isActive); });
            inactiveClasses.forEach(function(cls){ link.classList.toggle(cls, !isActive); });
        });
        if (panels.length) {
            panels.forEach(function(panel){
                panel.classList.toggle('hidden', panel.getAttribute('data-settings-panel') !== key);
            });
        }
        if (mobileTitle && label) {
            mobileTitle.textContent = label;
        }
        if (updateUrl) {
            var url = new URL(window.location.href);
            url.searchParams.set('tab', key);
            window.history.replaceState({}, '', url.toString());
        }
    }

    links.forEach(function(link){
        link.addEventListener('click', function(e){
            e.preventDefault();
            var key = link.getAttribute('data-settings-tab') || 'site';
            var label = link.getAttribute('data-settings-label') || '';
            setActive(key, label, true);
            var root = link.closest('[data-dropdown-root]');
            if (root) {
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
            }
        });
    });

    var initialLink = Array.prototype.find.call(links, function(link){
        return link.getAttribute('data-settings-tab') === current;
    });
    setActive(current, initialLink ? initialLink.getAttribute('data-settings-label') : '系统设置', false);
})();
</script>
