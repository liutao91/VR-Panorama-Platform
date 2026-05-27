<?php
$permalinkMode = in_array((string) ($siteSettings['panorama_permalink_mode'] ?? 'query'), ['query', 'rewrite'], true)
    ? (string) ($siteSettings['panorama_permalink_mode'] ?? 'query')
    : 'query';
$serverSoftware = strtolower((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
if (strpos($serverSoftware, 'nginx') !== false) {
    $detectedServer = 'nginx';
} elseif (strpos($serverSoftware, 'apache') !== false || strpos($serverSoftware, 'litespeed') !== false) {
    $detectedServer = 'apache';
} elseif (strpos($serverSoftware, 'microsoft-iis') !== false || strpos($serverSoftware, 'iis') !== false) {
    $detectedServer = 'iis';
} else {
    $detectedServer = 'nginx';
}
$permalinkSampleToken = 'iV9QeOxDgeg';
$settingsHost = trim((string) ($_SERVER['HTTP_HOST'] ?? 'example.com'));
$settingsScheme = isset($isHttps) && $isHttps ? 'https' : 'http';
$settingsOrigin = $settingsScheme . '://' . ($settingsHost !== '' ? $settingsHost : 'example.com');
$settingsBaseScript = isset($baseScript) ? (string) $baseScript : '/index.php';
$settingsBaseDir = isset($panoramaBaseDir) ? (string) $panoramaBaseDir : '';
$settingsRewritePrefix = ($settingsBaseDir !== '' && rtrim($settingsBaseDir, '/') === '/vr')
    ? $settingsBaseDir
    : (($settingsBaseDir !== '' ? $settingsBaseDir : '') . '/vr');
$querySampleUrl = $settingsOrigin . $settingsBaseScript . '?id=' . rawurlencode($permalinkSampleToken);
$rewriteSampleUrl = $settingsOrigin . $settingsRewritePrefix . '/' . rawurlencode($permalinkSampleToken);
$rewriteRulePath = ($settingsBaseDir !== '' && rtrim($settingsBaseDir, '/') === '/vr')
    ? trim($settingsBaseDir, '/')
    : trim(($settingsBaseDir !== '' ? $settingsBaseDir : '') . '/vr', '/');
$apacheRewritePattern = '^' . preg_quote($rewriteRulePath, '/') . '/([A-Za-z0-9_-]+)/?$';
$apacheRewriteTarget = ltrim($settingsBaseScript, '/') . '?id=$1';
$nginxRewritePattern = '^/' . preg_quote($rewriteRulePath, '/') . '/([A-Za-z0-9_-]+)/?$';
$nginxRewriteTarget = $settingsBaseScript . '?id=$1';
$iisMatchUrl = $rewriteRulePath . '/([A-Za-z0-9_-]+)/?$';
$iisActionUrl = ltrim($settingsBaseScript, '/') . '?id={R:1}';
$apacheFrontControllerTarget = ltrim($settingsBaseScript, '/');
$apacheRules = "RewriteEngine On\n\nRewriteCond %{REQUEST_FILENAME} -f [OR]\nRewriteCond %{REQUEST_FILENAME} -d\nRewriteRule ^ - [L]\n\nRewriteRule " . $apacheRewritePattern . ' ' . $apacheRewriteTarget . " [L,QSA]\n\nRewriteRule ^ " . $apacheFrontControllerTarget . " [L,QSA]";
$nginxRules = "location / {\n    try_files \$uri \$uri/ " . $settingsBaseScript . "\$is_args\$args;\n}\n\nlocation ~ " . $nginxRewritePattern . " {\n    rewrite " . $nginxRewritePattern . ' ' . $nginxRewriteTarget . " last;\n}";
$iisFrontControllerUrl = ltrim($settingsBaseScript, '/');
$iisRules = "<configuration>\n  <system.webServer>\n    <rewrite>\n      <rules>\n        <rule name=\"Panorama VR Token\" stopProcessing=\"true\">\n          <match url=\"" . $iisMatchUrl . "\" />\n          <action type=\"Rewrite\" url=\"" . $iisActionUrl . "\" appendQueryString=\"true\" />\n        </rule>\n        <rule name=\"Site Front Controller\" stopProcessing=\"true\">\n          <match url=\".*\" />\n          <conditions logicalGrouping=\"MatchAll\">\n            <add input=\"{REQUEST_FILENAME}\" matchType=\"IsFile\" negate=\"true\" />\n            <add input=\"{REQUEST_FILENAME}\" matchType=\"IsDirectory\" negate=\"true\" />\n          </conditions>\n          <action type=\"Rewrite\" url=\"" . $iisFrontControllerUrl . "\" appendQueryString=\"true\" />\n        </rule>\n      </rules>\n    </rewrite>\n  </system.webServer>\n</configuration>";

$siteMainLinks = [];
if (isset($routeUrl) && is_callable($routeUrl)) {
    $siteQueryHomeUrl = $settingsOrigin . $settingsBaseScript;
    $siteQueryCommunityUrl = $settingsOrigin . $settingsBaseScript . '?' . http_build_query(['route' => 'community']);
    $siteQuerySearchUrl = $settingsOrigin . $settingsBaseScript . '?' . http_build_query(['route' => 'search']);
    $siteQueryWorkbenchUrl = $settingsOrigin . $settingsBaseScript . '?' . http_build_query(['route' => 'workbench', 'wb' => 'panorama']);

    $siteMainLinks = [
        [
            'query_label' => '首页',
            'rewrite_label' => '首页',
            'query_url' => $siteQueryHomeUrl,
            'rewrite_url' => $settingsOrigin . $routeUrl('/'),
        ],
        [
            'query_label' => '全景社区',
            'rewrite_label' => '全景社区',
            'query_url' => $siteQueryCommunityUrl,
            'rewrite_url' => $settingsOrigin . $routeUrl('/community'),
        ],
        [
            'query_label' => '搜索',
            'rewrite_label' => '搜索',
            'query_url' => $siteQuerySearchUrl,
            'rewrite_url' => $settingsOrigin . $routeUrl('/search'),
        ],
        [
            'query_label' => '工作台',
            'rewrite_label' => '工作台',
            'query_url' => $siteQueryWorkbenchUrl,
            'rewrite_url' => $settingsOrigin . $routeUrl('/workbench', ['wb' => 'panorama']),
        ],
    ];
}
?>
<form action="<?php echo htmlspecialchars($settingsUrl('site'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
    <div class="text-sm font-medium text-gray-700 mb-2">
        网站Logo（可将Font Awesome图标或图像文件作为网站logo）
    </div>
    <div class="space-y-0">
        <input type="hidden" name="site_logo_type" id="site_logo_type" value="<?php echo htmlspecialchars($siteSettings['site_logo_type'] ?? 'fa', ENT_QUOTES, 'UTF-8'); ?>">
        <div class="border-b border-gray-100 pb-2">
            <div class="flex items-center gap-4">
                <button type="button" class="px-3 py-2 text-sm font-medium rounded-lg bg-primary/10 text-primary cursor-pointer" data-icon-tab="fa">Font Awesome图标</button>
                <button type="button" class="px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-50 cursor-pointer" data-icon-tab="logo">图像文件</button>
            </div>
        </div>
        <div data-icon-panel="fa" class="pt-1">
            <label class="block text-sm font-medium text-gray-700 mb-2">请选择Font Awesome图标或输入图标代码，如：fa-lightbulb</label>
            <div class="flex items-center space-x-4">
                <input type="text" id="site_icon_fa" name="site_icon_fa" value="<?php echo htmlspecialchars($siteSettings['site_icon_fa'] ?? 'fa-lightbulb', ENT_QUOTES, 'UTF-8'); ?>" class="w-40 px-3 py-2 border border-gray-300 rounded-md text-sm" placeholder="例如：fa-laptop-code">
                <div id="site-icon-preview" class="w-10 h-10 bg-gradient-to-r from-primary to-secondary rounded-lg flex items-center justify-center text-white">
                    <i class="fa <?php echo htmlspecialchars($siteSettings['site_icon_fa'] ?? 'fa-lightbulb', ENT_QUOTES, 'UTF-8'); ?>"></i>
                </div>
                <button type="button" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 text-sm cursor-pointer" onclick="openIconPicker()">
                    <i class="fa fa-icons mr-1"></i> 选择图标
                </button>
            </div>
        </div>
        <div data-icon-panel="logo" class="hidden pt-1">
            <label class="block text-sm font-medium text-gray-700 mb-2">请选择图像文件作为网站logo，推荐高度为40px</label>
            <div class="flex items-center gap-4">
            <div class="relative group flex-shrink-0 <?php echo empty($siteSettings['site_logo']) ? 'hidden' : ''; ?>" id="logo-preview-wrapper">
                <div id="site-logo-preview" class="h-10 rounded-md border border-gray-300 bg-gray-50 flex items-center justify-center text-gray-400 overflow-hidden">
                    <?php if (!empty($siteSettings['site_logo'])): ?>
                        <img src="<?php echo htmlspecialchars($siteSettings['site_logo'], ENT_QUOTES, 'UTF-8'); ?>" alt="logo" class="h-full w-auto object-contain" />
                    <?php endif; ?>
                </div>
                <button type="button" id="site-logo-delete" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-600 shadow-sm cursor-pointer" title="删除Logo">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <div class="flex-1">
                    <input type="file" id="site_logo_file" name="site_logo" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm">
                    <input type="hidden" id="delete_site_logo" name="delete_site_logo" value="0">
                </div>
            </div>
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">网站图标（favicon，上传图片）</label>
        <div class="flex items-center gap-2 sm:gap-4">
            <div class="relative group flex-shrink-0 <?php echo empty($siteSettings['site_icon']) ? 'hidden' : ''; ?>" id="favicon-preview-wrapper">
                <div id="site-favicon-preview" class="w-10 h-10 rounded-md border border-gray-300 bg-gray-50 flex items-center justify-center text-gray-400 overflow-hidden">
                    <?php if (!empty($siteSettings['site_icon'])): ?>
                        <img src="<?php echo htmlspecialchars($siteSettings['site_icon'], ENT_QUOTES, 'UTF-8'); ?>" alt="favicon" class="w-full h-full object-contain" />
                    <?php endif; ?>
                </div>
                <button type="button" id="site-favicon-delete" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-600 shadow-sm cursor-pointer" title="删除图标">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <input type="file" id="site_icon_file" name="site_icon" accept="image/*" class="flex-1 min-w-0 px-4 py-2 border border-gray-300 rounded-md text-sm">
            <input type="hidden" id="delete_site_icon" name="delete_site_icon" value="0">
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">网站名称</label>
        <input type="text" name="site_name" value="<?php echo htmlspecialchars($siteSettings['site_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入网站名称">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">网站底部版权信息</label>
        <input type="text" name="footer_copyright" value="<?php echo htmlspecialchars($siteSettings['footer_copyright'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="例如：© 2026 示例公司 保留所有权利">
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-gray-100 bg-gray-50/70">
            <div class="text-sm font-semibold text-gray-800">固定链接设置</div>
            <p class="mt-1 text-xs leading-5 text-gray-500">用于设置全景图查看页的访问链接格式。切换为伪静态模式后，请按下方规则同步配置服务器重写。</p>
        </div>
        <div class="p-4 sm:p-5 space-y-5">
            <div class="space-y-3">
                <label class="group block w-full cursor-pointer rounded-xl border <?php echo $permalinkMode === 'query' ? 'border-primary/30 bg-primary/[0.04]' : 'border-gray-200 bg-white'; ?> px-4 py-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <input type="radio" name="panorama_permalink_mode" value="query" class="h-4 w-4 text-primary focus:ring-primary/20 flex-shrink-0" <?php echo $permalinkMode === 'query' ? 'checked' : ''; ?>>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium text-gray-800">
                                URL 参数模式
                                <span class="ml-2 text-xs font-normal text-gray-500">兼容性最好，无需额外伪静态配置。</span>
                            </div>
                            <div class="mt-1 text-sm text-gray-500 break-all"><?php echo htmlspecialchars($querySampleUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                    </div>
                </label>
                <label class="group block w-full cursor-pointer rounded-xl border <?php echo $permalinkMode === 'rewrite' ? 'border-primary/30 bg-primary/[0.04]' : 'border-gray-200 bg-white'; ?> px-4 py-3">
                    <div class="flex items-center justify-between gap-4 min-w-0">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <input type="radio" name="panorama_permalink_mode" value="rewrite" class="h-4 w-4 text-primary focus:ring-primary/20 flex-shrink-0" <?php echo $permalinkMode === 'rewrite' ? 'checked' : ''; ?>>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-medium text-gray-800">
                                    伪静态模式
                                    <span class="ml-2 text-xs font-normal text-gray-500">链接更简洁，但要求服务器已启用对应重写规则。</span>
                                </div>
                                <div class="mt-1 text-sm text-gray-500 break-all"><?php echo htmlspecialchars($rewriteSampleUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>
                        <div class="flex items-center justify-center flex-shrink-0">
                            <button
                                type="button"
                                id="panorama-rewrite-rules-button"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 cursor-pointer whitespace-nowrap"
                            >
                                <i class="fa-solid fa-book-open text-[12px]"></i>
                                <span>查看伪静态规则</span>
                            </button>
                        </div>
                    </div>
                </label>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs leading-5 text-amber-800">
                <div class="font-medium">说明</div>
                <div class="mt-1">URL 参数模式保存后可直接使用；伪静态模式保存后，如果服务器未同步配置规则，访问将返回 404。</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-3">
                <div class="text-xs font-medium text-gray-700">当前链接预览</div>
                <div class="mt-2 grid grid-cols-1 gap-2 text-sm text-gray-600">
                    <div class="flex items-start justify-between gap-4 rounded-lg border border-gray-200/70 bg-white/70 px-3 py-2" data-permalink-item="1" data-query-label="全景查看页（URL 参数）" data-rewrite-label="全景查看页（伪静态）" data-query-url="<?php echo htmlspecialchars($querySampleUrl, ENT_QUOTES, 'UTF-8'); ?>" data-rewrite-url="<?php echo htmlspecialchars($rewriteSampleUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="min-w-0">
                            <div class="text-xs text-gray-500" data-permalink-label><?php echo htmlspecialchars($permalinkMode === 'rewrite' ? '全景查看页（伪静态）' : '全景查看页（URL 参数）', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="break-all" id="panorama-permalink-preview" data-permalink-url><?php echo htmlspecialchars($permalinkMode === 'rewrite' ? $rewriteSampleUrl : $querySampleUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                    </div>
                    <?php if (!empty($siteMainLinks)): ?>
                        <?php foreach ($siteMainLinks as $linkItem): ?>
                            <div class="flex items-start justify-between gap-4 rounded-lg border border-gray-200/70 bg-white/70 px-3 py-2" data-permalink-item="1" data-query-label="<?php echo htmlspecialchars((string) ($linkItem['query_label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-rewrite-label="<?php echo htmlspecialchars((string) ($linkItem['rewrite_label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-query-url="<?php echo htmlspecialchars((string) ($linkItem['query_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-rewrite-url="<?php echo htmlspecialchars((string) ($linkItem['rewrite_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="min-w-0">
                                    <div class="text-xs text-gray-500" data-permalink-label><?php echo htmlspecialchars((string) ($permalinkMode === 'rewrite' ? ($linkItem['rewrite_label'] ?? '') : ($linkItem['query_label'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="break-all" data-permalink-url><?php echo htmlspecialchars((string) ($permalinkMode === 'rewrite' ? ($linkItem['rewrite_url'] ?? '') : ($linkItem['query_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="flex items-center justify-end">
        <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">保存设置</button>
    </div>
</form>
<div id="confirm-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-md overflow-hidden transform transition-all scale-95 opacity-0" id="confirm-modal-content">
        <div class="bg-gray-100 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-800" id="confirm-modal-title">确认</h3>
            <button type="button" class="text-gray-500 hover:text-gray-700 cursor-pointer" id="confirm-modal-cancel">
                <i class="fa fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="px-6 py-4 text-sm text-gray-700" id="confirm-modal-message">确认操作？</div>
        <div class="px-6 py-4 border-t border-gray-200 flex justify-end gap-3">
            <button type="button" id="confirm-modal-cancel-btn" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 text-sm cursor-pointer">取消</button>
            <button type="button" id="confirm-modal-confirm" class="px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600 text-sm cursor-pointer">确认删除</button>
        </div>
    </div>
</div>
<div id="icon-picker-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl overflow-hidden transform transition-all scale-95 opacity-0" id="icon-picker-content">
        <div class="bg-gray-100 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-800">选择网站图标</h3>
            <button type="button" class="text-gray-500 hover:text-gray-700 cursor-pointer" onclick="closeIconPicker()">
                <i class="fa fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="px-6 py-4">
            <div class="grid grid-cols-6 gap-3" id="icon-grid"></div>
        </div>
    </div>
</div>
<div id="panorama-rewrite-rules-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl overflow-hidden transform transition-all scale-95 opacity-0 max-h-[85vh] flex flex-col" id="panorama-rewrite-rules-content">
        <div class="bg-gray-100 px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">伪静态规则</h3>
                <p class="mt-1 text-xs text-gray-500">将下面对应服务器的规则复制到你的站点配置中。</p>
            </div>
            <button type="button" class="text-gray-500 hover:text-gray-700 cursor-pointer" id="panorama-rewrite-rules-close">
                <i class="fa fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="px-5 py-4 overflow-y-auto space-y-3">
            <!-- 当前服务器：<?php echo htmlspecialchars($detectedServer, ENT_QUOTES, 'UTF-8'); ?> -->
            <details id="rewrite-detail-apache" class="rounded-xl border border-gray-200 bg-white">
                <summary class="cursor-pointer select-none px-4 py-3 text-sm font-medium text-gray-800">Apache（.htaccess）规则</summary>
                <div class="px-4 pb-4">
                    <pre class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-xs leading-6 text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($apacheRules, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>
            </details>
            <details id="rewrite-detail-nginx" class="rounded-xl border border-gray-200 bg-white">
                <summary class="cursor-pointer select-none px-4 py-3 text-sm font-medium text-gray-800">Nginx 规则（放到 server {} 内）</summary>
                <div class="px-4 pb-4">
                    <pre class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-xs leading-6 text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($nginxRules, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>
            </details>
            <details id="rewrite-detail-iis" class="rounded-xl border border-gray-200 bg-white">
                <summary class="cursor-pointer select-none px-4 py-3 text-sm font-medium text-gray-800">IIS（web.config）规则</summary>
                <div class="px-4 pb-4">
                    <pre class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-xs leading-6 text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($iisRules, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>
            </details>
        </div>
        <div class="px-5 py-4 border-t border-gray-200 flex justify-end">
            <button type="button" id="panorama-rewrite-rules-close-btn" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 text-sm cursor-pointer">关闭</button>
        </div>
    </div>
</div>
<script>
    const FA_ICONS = [
        'fa-lightbulb','fa-star','fa-heart','fa-cog','fa-code','fa-rocket','fa-leaf','fa-gem','fa-flask','fa-graduation-cap',
        'fa-cloud','fa-puzzle-piece','fa-magic','fa-wrench','fa-bolt','fa-book','fa-comments','fa-paper-plane','fa-camera','fa-laptop',
        'fa-bell','fa-lock','fa-users','fa-wifi','fa-globe','fa-earth-americas','fa-image','fa-video','fa-headphones','fa-compass'
    ];
    function setIconTab(key) {
        const tabs = document.querySelectorAll('[data-icon-tab]');
        const panels = document.querySelectorAll('[data-icon-panel]');
        const typeInput = document.getElementById('site_logo_type');
        if (typeInput) {
            typeInput.value = key;
        }
        tabs.forEach(btn => {
            const active = btn.getAttribute('data-icon-tab') === key;
            btn.classList.toggle('bg-primary/10', active);
            btn.classList.toggle('text-primary', active);
            btn.classList.toggle('text-gray-600', !active);
        });
        panels.forEach(panel => {
            panel.classList.toggle('hidden', panel.getAttribute('data-icon-panel') !== key);
        });
    }
    function openIconPicker() {
        const modal = document.getElementById('icon-picker-modal');
        const content = document.getElementById('icon-picker-content');
        const grid = document.getElementById('icon-grid');
        grid.innerHTML = '';
        FA_ICONS.forEach(cls => {
            const btn = document.createElement('button');
            btn.className = 'flex items-center justify-center border border-gray-100/70 rounded-lg py-3 hover:bg-gray-50 shadow-sm cursor-pointer';
            btn.innerHTML = `<i class="fa ${cls} text-xl text-primary"></i>`;
            btn.onclick = () => selectIcon(cls);
            grid.appendChild(btn);
        });
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95','opacity-0');
            content.classList.add('scale-100','opacity-100');
        }, 10);
    }
    function closeIconPicker() {
        const modal = document.getElementById('icon-picker-modal');
        const content = document.getElementById('icon-picker-content');
        content.classList.remove('scale-100','opacity-100');
        content.classList.add('scale-95','opacity-0');
        setTimeout(() => modal.classList.add('hidden'), 200);
    }
    function openPanoramaRewriteRulesModal() {
        var modal = document.getElementById('panorama-rewrite-rules-modal');
        var content = document.getElementById('panorama-rewrite-rules-content');
        if (!modal || !content) {
            return;
        }
        modal.classList.remove('hidden');
        var detectedServer = <?php echo json_encode($detectedServer, JSON_UNESCAPED_SLASHES); ?>;
        ['apache', 'nginx', 'iis'].forEach(function(server) {
            var detail = document.getElementById('rewrite-detail-' + server);
            if (detail) {
                detail.open = (server === detectedServer);
            }
        });
        setTimeout(function() {
            content.classList.remove('scale-95','opacity-0');
            content.classList.add('scale-100','opacity-100');
        }, 10);
    }
    function closePanoramaRewriteRulesModal() {
        const modal = document.getElementById('panorama-rewrite-rules-modal');
        const content = document.getElementById('panorama-rewrite-rules-content');
        if (!modal || !content) {
            return;
        }
        content.classList.remove('scale-100','opacity-100');
        content.classList.add('scale-95','opacity-0');
        setTimeout(() => modal.classList.add('hidden'), 200);
    }
    function selectIcon(cls) {
        const input = document.getElementById('site_icon_fa');
        const preview = document.getElementById('site-icon-preview');
        input.value = cls;
        preview.innerHTML = `<i class="fa ${cls}"></i>`;
        closeIconPicker();
    }
    function updateIconPreview() {
        const input = document.getElementById('site_icon_fa');
        const preview = document.getElementById('site-icon-preview');
        if (!input || !preview) {
            return;
        }
        const cls = input.value.trim();
        if (cls === '') {
            preview.innerHTML = '<i class="fa fa-lightbulb"></i>';
            return;
        }
        preview.innerHTML = `<i class="fa ${cls}"></i>`;
    }
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('icon-picker-modal');
        if (!modal || modal.classList.contains('hidden')) {
            return;
        }
        if (e.target === modal) {
            closeIconPicker();
        }
        const rewriteModal = document.getElementById('panorama-rewrite-rules-modal');
        if (rewriteModal && !rewriteModal.classList.contains('hidden') && e.target === rewriteModal) {
            closePanoramaRewriteRulesModal();
        }
    });
    document.addEventListener('DOMContentLoaded', function() {
        const tabButtons = document.querySelectorAll('[data-icon-tab]');
        tabButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                setIconTab(btn.getAttribute('data-icon-tab'));
            });
        });
        
        <?php 
            $initialLogoTab = $siteSettings['site_logo_type'] ?? 'fa';
            if ($initialLogoTab === 'logo' && empty($siteSettings['site_logo'])) {
                $initialLogoTab = 'fa';
            }
        ?>
        setIconTab(<?php echo json_encode($initialLogoTab, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const permalinkPreview = document.getElementById('panorama-permalink-preview');
        const rewriteRulesButton = document.getElementById('panorama-rewrite-rules-button');
        const rewriteRulesModalClose = document.getElementById('panorama-rewrite-rules-close');
        const rewriteRulesModalCloseBtn = document.getElementById('panorama-rewrite-rules-close-btn');
        const permalinkRadios = document.querySelectorAll('input[name="panorama_permalink_mode"]');
        const querySampleUrl = <?php echo json_encode($querySampleUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const rewriteSampleUrl = <?php echo json_encode($rewriteSampleUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        if (rewriteRulesButton) {
            rewriteRulesButton.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                openPanoramaRewriteRulesModal();
            });
        }
        if (rewriteRulesModalClose) {
            rewriteRulesModalClose.addEventListener('click', closePanoramaRewriteRulesModal);
        }
        if (rewriteRulesModalCloseBtn) {
            rewriteRulesModalCloseBtn.addEventListener('click', closePanoramaRewriteRulesModal);
        }
        const syncPermalinkPreview = function() {
            let mode = 'query';
            permalinkRadios.forEach(radio => {
                if (radio.checked) {
                    mode = radio.value === 'rewrite' ? 'rewrite' : 'query';
                }
            });
            const items = document.querySelectorAll('[data-permalink-item="1"]');
            items.forEach(item => {
                const labelEl = item.querySelector('[data-permalink-label]');
                const urlEl = item.querySelector('[data-permalink-url]');
                const nextLabel = item.getAttribute(mode === 'rewrite' ? 'data-rewrite-label' : 'data-query-label') || '';
                const nextUrl = item.getAttribute(mode === 'rewrite' ? 'data-rewrite-url' : 'data-query-url') || '';
                if (labelEl) labelEl.textContent = nextLabel;
                if (urlEl) urlEl.textContent = nextUrl;
            });
            if (permalinkPreview && items.length === 0) {
                permalinkPreview.textContent = mode === 'rewrite' ? rewriteSampleUrl : querySampleUrl;
            }
        };
        permalinkRadios.forEach(radio => {
            radio.addEventListener('change', syncPermalinkPreview);
        });
        syncPermalinkPreview();
        
        const faviconInput = document.getElementById('site_icon_file');
        const faviconPreview = document.getElementById('site-favicon-preview');
        if (faviconInput && faviconPreview) {
            faviconInput.addEventListener('change', function() {
                const file = faviconInput.files && faviconInput.files[0];
                const wrapper = document.getElementById('favicon-preview-wrapper');
                if (!file || !file.type.startsWith('image/')) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    faviconPreview.innerHTML = '<img src="' + e.target.result + '" alt="favicon" class="w-full h-full object-contain" />';
                    if (wrapper) wrapper.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
                const deleteInput = document.getElementById('delete_site_icon');
                if (deleteInput) deleteInput.value = '0';
            });
        }

        const logoInput = document.getElementById('site_logo_file');
        const logoPreview = document.getElementById('site-logo-preview');
        if (logoInput && logoPreview) {
            logoInput.addEventListener('change', function() {
                const file = logoInput.files && logoInput.files[0];
                const wrapper = document.getElementById('logo-preview-wrapper');
                if (!file || !file.type.startsWith('image/')) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    logoPreview.innerHTML = '<img src="' + e.target.result + '" alt="logo" class="h-full w-auto object-contain" />';
                    if (wrapper) wrapper.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
                const deleteInput = document.getElementById('delete_site_logo');
                if (deleteInput) deleteInput.value = '0';
            });
        }
        const faviconDelete = document.getElementById('site-favicon-delete');
        if (faviconDelete && faviconInput && faviconPreview) {
            faviconDelete.addEventListener('click', function() {
                const confirmModal = document.getElementById('confirm-modal');
                if (!confirmModal) {
                    return;
                }
                const confirmModalContent = document.getElementById('confirm-modal-content');
                const confirmModalTitle = document.getElementById('confirm-modal-title');
                const confirmModalMessage = document.getElementById('confirm-modal-message');
                const confirmModalConfirm = document.getElementById('confirm-modal-confirm');
                const confirmModalCancel = document.getElementById('confirm-modal-cancel');
                const confirmModalCancelBtn = document.getElementById('confirm-modal-cancel-btn');
                confirmModalTitle.textContent = '确认删除';
                confirmModalMessage.textContent = '确定要删除当前上传的网站图标吗？此操作不可恢复。';
                confirmModal.classList.remove('hidden');
                setTimeout(() => {
                    confirmModalContent.classList.remove('scale-95','opacity-0');
                    confirmModalContent.classList.add('scale-100','opacity-100');
                }, 10);
                const closeConfirm = function() {
                    confirmModalContent.classList.remove('scale-100','opacity-100');
                    confirmModalContent.classList.add('scale-95','opacity-0');
                    setTimeout(() => confirmModal.classList.add('hidden'), 200);
                };
                confirmModalConfirm.onclick = function() {
                    faviconInput.value = '';
                    const deleteInput = document.getElementById('delete_site_icon');
                    if (deleteInput) deleteInput.value = '1';
                    faviconPreview.innerHTML = '';
                    const wrapper = document.getElementById('favicon-preview-wrapper');
                    if (wrapper) wrapper.classList.add('hidden');
                    closeConfirm();
                };
                const onCancel = function() {
                    closeConfirm();
                };
                confirmModalCancel.onclick = onCancel;
                confirmModalCancelBtn.onclick = onCancel;
            });
        }
        const logoDelete = document.getElementById('site-logo-delete');
        if (logoDelete && logoInput && logoPreview) {
            logoDelete.addEventListener('click', function() {
                const confirmModal = document.getElementById('confirm-modal');
                if (!confirmModal) return;
                const confirmModalContent = document.getElementById('confirm-modal-content');
                const confirmModalTitle = document.getElementById('confirm-modal-title');
                const confirmModalMessage = document.getElementById('confirm-modal-message');
                const confirmModalConfirm = document.getElementById('confirm-modal-confirm');
                const confirmModalCancel = document.getElementById('confirm-modal-cancel');
                const confirmModalCancelBtn = document.getElementById('confirm-modal-cancel-btn');
                confirmModalTitle.textContent = '确认删除Logo';
                confirmModalMessage.textContent = '确定要删除当前上传的网站Logo图片吗？此操作不可恢复。';
                confirmModal.classList.remove('hidden');
                setTimeout(() => {
                    confirmModalContent.classList.remove('scale-95','opacity-0');
                    confirmModalContent.classList.add('scale-100','opacity-100');
                }, 10);
                const closeConfirm = function() {
                    confirmModalContent.classList.remove('scale-100','opacity-100');
                    confirmModalContent.classList.add('scale-95','opacity-0');
                    setTimeout(() => confirmModal.classList.add('hidden'), 200);
                };
                confirmModalConfirm.onclick = function() {
                    logoInput.value = '';
                    const deleteInput = document.getElementById('delete_site_logo');
                    if (deleteInput) deleteInput.value = '1';
                    logoPreview.innerHTML = '';
                    const wrapper = document.getElementById('logo-preview-wrapper');
                    if (wrapper) wrapper.classList.add('hidden');
                    closeConfirm();
                };
                const onCancel = function() {
                    closeConfirm();
                };
                confirmModalCancel.onclick = onCancel;
                confirmModalCancelBtn.onclick = onCancel;
            });
        }
        const input = document.getElementById('site_icon_fa');
        if (!input) {
            return;
        }
        input.addEventListener('input', updateIconPreview);
        input.addEventListener('change', updateIconPreview);
        updateIconPreview();
    });
</script>
