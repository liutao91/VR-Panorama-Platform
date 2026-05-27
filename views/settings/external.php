<?php
$normalizeMode = static function (?string $value, string $default = 'official'): string {
    $mode = trim((string) $value);
    return in_array($mode, ['none', 'official', 'public', 'local', 'custom'], true) ? $mode : $default;
};
$tailwindPrimarySourceMode = $normalizeMode((string) ($siteSettings['external_tailwind_primary_source_mode'] ?? ($siteSettings['external_frontend_primary_source_mode'] ?? ($siteSettings['external_frontend_source_mode'] ?? 'official'))));
$tailwindBackupSourceMode = $normalizeMode((string) ($siteSettings['external_tailwind_backup_source_mode'] ?? ($siteSettings['external_frontend_backup_source_mode'] ?? 'none')), 'none');
$fontawesomePrimarySourceMode = $normalizeMode((string) ($siteSettings['external_fontawesome_primary_source_mode'] ?? ($siteSettings['external_frontend_primary_source_mode'] ?? ($siteSettings['external_frontend_source_mode'] ?? 'official'))));
$fontawesomeBackupSourceMode = $normalizeMode((string) ($siteSettings['external_fontawesome_backup_source_mode'] ?? ($siteSettings['external_frontend_backup_source_mode'] ?? 'none')), 'none');
$tiptapPrimarySourceMode = $normalizeMode((string) ($siteSettings['external_tiptap_primary_source_mode'] ?? ($siteSettings['external_tiptap_source_mode'] ?? 'official')));
$tiptapBackupSourceMode = $normalizeMode((string) ($siteSettings['external_tiptap_backup_source_mode'] ?? 'none'), 'none');
$qrMainSourceMode = $normalizeMode((string) ($siteSettings['external_qr_main_source_mode'] ?? 'official'));
$qrBackupSourceMode = $normalizeMode((string) ($siteSettings['external_qr_backup_source_mode'] ?? 'none'), 'none');
$qrMainOfficialProvider = in_array((string) ($siteSettings['external_qr_main_official_provider'] ?? 'quickchart'), ['quickchart', 'qrserver'], true)
    ? (string) ($siteSettings['external_qr_main_official_provider'] ?? 'quickchart')
    : 'quickchart';
$qrBackupOfficialProvider = in_array((string) ($siteSettings['external_qr_backup_official_provider'] ?? 'qrserver'), ['quickchart', 'qrserver'], true)
    ? (string) ($siteSettings['external_qr_backup_official_provider'] ?? 'qrserver')
    : 'qrserver';

$tailwindOfficialUrl = 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4';
$fontawesomeOfficialBaseUrl = 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0';
$tiptapOfficialBaseUrl = 'https://esm.sh';
$tailwindPublicOptions = [
    'elemecdn' => ['label' => 'npm.elemecdn', 'url' => 'https://npm.elemecdn.com/@tailwindcss/browser@4'],
    'unpkg' => ['label' => 'unpkg', 'url' => 'https://unpkg.com/@tailwindcss/browser@4'],
];
$fontawesomePublicOptions = [
    'elemecdn' => ['label' => 'npm.elemecdn', 'url' => 'https://npm.elemecdn.com/@fortawesome/fontawesome-free@7.2.0'],
    'unpkg' => ['label' => 'unpkg', 'url' => 'https://unpkg.com/@fortawesome/fontawesome-free@7.2.0'],
];
$tiptapPublicOptions = [
    'esm_run' => ['label' => 'esm.run', 'url' => 'https://esm.run'],
    'jspm' => ['label' => 'jspm.dev', 'url' => 'https://jspm.dev'],
];
$tailwindPrimaryPublicProvider = in_array((string) ($siteSettings['external_tailwind_primary_public_provider'] ?? 'elemecdn'), ['elemecdn', 'unpkg'], true) ? (string) ($siteSettings['external_tailwind_primary_public_provider'] ?? 'elemecdn') : 'elemecdn';
$tailwindBackupPublicProvider = in_array((string) ($siteSettings['external_tailwind_backup_public_provider'] ?? 'unpkg'), ['elemecdn', 'unpkg'], true) ? (string) ($siteSettings['external_tailwind_backup_public_provider'] ?? 'unpkg') : 'unpkg';
$fontawesomePrimaryPublicProvider = in_array((string) ($siteSettings['external_fontawesome_primary_public_provider'] ?? 'elemecdn'), ['elemecdn', 'unpkg'], true) ? (string) ($siteSettings['external_fontawesome_primary_public_provider'] ?? 'elemecdn') : 'elemecdn';
$fontawesomeBackupPublicProvider = in_array((string) ($siteSettings['external_fontawesome_backup_public_provider'] ?? 'unpkg'), ['elemecdn', 'unpkg'], true) ? (string) ($siteSettings['external_fontawesome_backup_public_provider'] ?? 'unpkg') : 'unpkg';
$tiptapPrimaryPublicProvider = in_array((string) ($siteSettings['external_tiptap_primary_public_provider'] ?? 'esm_run'), ['esm_run', 'jspm'], true) ? (string) ($siteSettings['external_tiptap_primary_public_provider'] ?? 'esm_run') : 'esm_run';
$tiptapBackupPublicProvider = in_array((string) ($siteSettings['external_tiptap_backup_public_provider'] ?? 'jspm'), ['esm_run', 'jspm'], true) ? (string) ($siteSettings['external_tiptap_backup_public_provider'] ?? 'jspm') : 'jspm';
$quickchartOfficialTemplate = 'https://quickchart.io/qr?size=180&margin=0&text={text}';
$qrserverOfficialTemplate = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=0&ecc=L&data={text}';
?>
<form action="<?php echo htmlspecialchars($settingsUrl('external'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-4">
    <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-4 sm:px-5 py-3 border-b border-gray-100 bg-gray-50/70">
            <div class="text-sm font-semibold text-gray-800">全站公共前端 CDN</div>
            <p class="mt-1 text-xs leading-4 text-gray-500">`Tailwind Browser CDN` 与 `Font Awesome CSS` 分开配置，主来源和备用来源各自拥有独立输入框。</p>
        </div>
        <div class="p-4 sm:p-5 space-y-4">
            <div class="space-y-3">
                <div class="text-sm font-semibold text-gray-800">Tailwind Browser CDN</div>
                <div class="grid grid-cols-1 gap-4">
                    <div class="rounded-xl border border-gray-200 p-4 space-y-2.5">
                        <div class="text-sm font-semibold text-gray-800">主来源</div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                            <select name="external_tailwind_primary_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="tailwind-primary">
                                <option value="official" <?php echo $tailwindPrimarySourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                                <option value="public" <?php echo $tailwindPrimarySourceMode === 'public' ? 'selected' : ''; ?>>公共源</option>
                                <option value="local" <?php echo $tailwindPrimarySourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                                <option value="custom" <?php echo $tailwindPrimarySourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                            </select>
                        </div>
                        <div class="<?php echo $tailwindPrimarySourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="tailwind-primary-official">
                            <div class="text-xs font-medium text-gray-600">官方源地址</div>
                            <div class="mt-1 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700"><?php echo htmlspecialchars($tailwindOfficialUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="<?php echo $tailwindPrimarySourceMode === 'public' ? '' : 'hidden'; ?>" data-show-when="tailwind-primary-public">
                            <label class="block text-sm font-medium text-gray-700 mb-2">公共源</label>
                            <select name="external_tailwind_primary_public_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-public-provider-select="tailwind-primary">
                                <?php foreach ($tailwindPublicOptions as $providerKey => $provider): ?>
                                    <option value="<?php echo htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $tailwindPrimaryPublicProvider === $providerKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($provider['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-public-url="tailwind-primary"><?php echo htmlspecialchars($tailwindPublicOptions[$tailwindPrimaryPublicProvider]['url'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $tailwindPrimarySourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tailwind-primary-local">
                            本地文件建议放到 `public/assets/vendor/tailwindcss/browser@4`，并保持该地址可直接访问。
                        </div>
                        <div class="<?php echo $tailwindPrimarySourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tailwind-primary-local">
                            <label class="block text-sm font-medium text-gray-700 mb-2">本地源地址</label>
                            <input type="text" name="external_tailwind_primary_local_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tailwind_primary_local_url'] ?? ($siteSettings['external_tailwind_local_url'] ?? '/assets/vendor/tailwindcss/browser@4')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/assets/vendor/tailwindcss/browser@4">
                        </div>
                        <div class="<?php echo $tailwindPrimarySourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="tailwind-primary-custom">
                            <label class="block text-sm font-medium text-gray-700 mb-2">自定义源地址</label>
                            <input type="text" name="external_tailwind_primary_custom_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tailwind_primary_custom_url'] ?? ($siteSettings['external_tailwind_custom_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://your-cdn.example.com/tailwindcss/browser@4">
                        </div>
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4 space-y-2.5">
                        <div class="text-sm font-semibold text-gray-800">备用来源</div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                            <select name="external_tailwind_backup_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="tailwind-backup">
                                <option value="none" <?php echo $tailwindBackupSourceMode === 'none' ? 'selected' : ''; ?>>无</option>
                                <option value="official" <?php echo $tailwindBackupSourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                                <option value="public" <?php echo $tailwindBackupSourceMode === 'public' ? 'selected' : ''; ?>>公共源</option>
                                <option value="local" <?php echo $tailwindBackupSourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                                <option value="custom" <?php echo $tailwindBackupSourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                            </select>
                        </div>
                        <div class="<?php echo $tailwindBackupSourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="tailwind-backup-official">
                            <div class="text-xs font-medium text-gray-600">官方源地址</div>
                            <div class="mt-1 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700"><?php echo htmlspecialchars($tailwindOfficialUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="<?php echo $tailwindBackupSourceMode === 'public' ? '' : 'hidden'; ?>" data-show-when="tailwind-backup-public">
                            <label class="block text-sm font-medium text-gray-700 mb-2">公共源</label>
                            <select name="external_tailwind_backup_public_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-public-provider-select="tailwind-backup">
                                <?php foreach ($tailwindPublicOptions as $providerKey => $provider): ?>
                                    <option value="<?php echo htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $tailwindBackupPublicProvider === $providerKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($provider['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-public-url="tailwind-backup"><?php echo htmlspecialchars($tailwindPublicOptions[$tailwindBackupPublicProvider]['url'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $tailwindBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tailwind-backup-local">
                            本地文件建议放到 `public/assets/vendor/tailwindcss/browser@4`，并保持该地址可直接访问。
                        </div>
                        <div class="<?php echo $tailwindBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tailwind-backup-local">
                            <label class="block text-sm font-medium text-gray-700 mb-2">本地源地址</label>
                            <input type="text" name="external_tailwind_backup_local_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tailwind_backup_local_url'] ?? ($siteSettings['external_tailwind_local_url'] ?? '/assets/vendor/tailwindcss/browser@4')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/assets/vendor/tailwindcss/browser@4">
                        </div>
                        <div class="<?php echo $tailwindBackupSourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="tailwind-backup-custom">
                            <label class="block text-sm font-medium text-gray-700 mb-2">自定义源地址</label>
                            <input type="text" name="external_tailwind_backup_custom_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tailwind_backup_custom_url'] ?? ($siteSettings['external_tailwind_custom_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://your-cdn.example.com/tailwindcss/browser@4">
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <div class="text-sm font-semibold text-gray-800">Font Awesome CSS</div>
                <div class="grid grid-cols-1 gap-4">
                    <div class="rounded-xl border border-gray-200 p-4 space-y-2.5">
                        <div class="text-sm font-semibold text-gray-800">主来源</div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                            <select name="external_fontawesome_primary_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="fontawesome-primary">
                                <option value="official" <?php echo $fontawesomePrimarySourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                                <option value="public" <?php echo $fontawesomePrimarySourceMode === 'public' ? 'selected' : ''; ?>>公共源</option>
                                <option value="local" <?php echo $fontawesomePrimarySourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                                <option value="custom" <?php echo $fontawesomePrimarySourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                            </select>
                        </div>
                        <div class="<?php echo $fontawesomePrimarySourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="fontawesome-primary-official">
                            <div class="text-xs font-medium text-gray-600">官方源地址</div>
                            <div class="mt-1 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700"><?php echo htmlspecialchars($fontawesomeOfficialBaseUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="<?php echo $fontawesomePrimarySourceMode === 'public' ? '' : 'hidden'; ?>" data-show-when="fontawesome-primary-public">
                            <label class="block text-sm font-medium text-gray-700 mb-2">公共源</label>
                            <select name="external_fontawesome_primary_public_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-public-provider-select="fontawesome-primary">
                                <?php foreach ($fontawesomePublicOptions as $providerKey => $provider): ?>
                                    <option value="<?php echo htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $fontawesomePrimaryPublicProvider === $providerKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($provider['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-public-url="fontawesome-primary"><?php echo htmlspecialchars($fontawesomePublicOptions[$fontawesomePrimaryPublicProvider]['url'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $fontawesomePrimarySourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="fontawesome-primary-local">
                            本地文件建议放到 `public/assets/vendor/fontawesome-free@7.2.0`，并确保包含 `css` 与 `metadata` 目录。
                        </div>
                        <div class="<?php echo $fontawesomePrimarySourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="fontawesome-primary-local">
                            <label class="block text-sm font-medium text-gray-700 mb-2">本地基地址</label>
                            <input type="text" name="external_fontawesome_primary_local_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_fontawesome_primary_local_base_url'] ?? ($siteSettings['external_fontawesome_local_base_url'] ?? '/assets/vendor/fontawesome-free@7.2.0')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/assets/vendor/fontawesome-free@7.2.0">
                        </div>
                        <div class="<?php echo $fontawesomePrimarySourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="fontawesome-primary-custom">
                            <label class="block text-sm font-medium text-gray-700 mb-2">自定义基地址</label>
                            <input type="text" name="external_fontawesome_primary_custom_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_fontawesome_primary_custom_base_url'] ?? ($siteSettings['external_fontawesome_custom_base_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://your-cdn.example.com/fontawesome-free@7.2.0">
                        </div>
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4 space-y-2.5">
                        <div class="text-sm font-semibold text-gray-800">备用来源</div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                            <select name="external_fontawesome_backup_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="fontawesome-backup">
                                <option value="none" <?php echo $fontawesomeBackupSourceMode === 'none' ? 'selected' : ''; ?>>无</option>
                                <option value="official" <?php echo $fontawesomeBackupSourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                                <option value="public" <?php echo $fontawesomeBackupSourceMode === 'public' ? 'selected' : ''; ?>>公共源</option>
                                <option value="local" <?php echo $fontawesomeBackupSourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                                <option value="custom" <?php echo $fontawesomeBackupSourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                            </select>
                        </div>
                        <div class="<?php echo $fontawesomeBackupSourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="fontawesome-backup-official">
                            <div class="text-xs font-medium text-gray-600">官方源地址</div>
                            <div class="mt-1 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700"><?php echo htmlspecialchars($fontawesomeOfficialBaseUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="<?php echo $fontawesomeBackupSourceMode === 'public' ? '' : 'hidden'; ?>" data-show-when="fontawesome-backup-public">
                            <label class="block text-sm font-medium text-gray-700 mb-2">公共源</label>
                            <select name="external_fontawesome_backup_public_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-public-provider-select="fontawesome-backup">
                                <?php foreach ($fontawesomePublicOptions as $providerKey => $provider): ?>
                                    <option value="<?php echo htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $fontawesomeBackupPublicProvider === $providerKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($provider['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-public-url="fontawesome-backup"><?php echo htmlspecialchars($fontawesomePublicOptions[$fontawesomeBackupPublicProvider]['url'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $fontawesomeBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="fontawesome-backup-local">
                            本地文件建议放到 `public/assets/vendor/fontawesome-free@7.2.0`，并确保包含 `css` 与 `metadata` 目录。
                        </div>
                        <div class="<?php echo $fontawesomeBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="fontawesome-backup-local">
                            <label class="block text-sm font-medium text-gray-700 mb-2">本地基地址</label>
                            <input type="text" name="external_fontawesome_backup_local_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_fontawesome_backup_local_base_url'] ?? ($siteSettings['external_fontawesome_local_base_url'] ?? '/assets/vendor/fontawesome-free@7.2.0')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/assets/vendor/fontawesome-free@7.2.0">
                        </div>
                        <div class="<?php echo $fontawesomeBackupSourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="fontawesome-backup-custom">
                            <label class="block text-sm font-medium text-gray-700 mb-2">自定义基地址</label>
                            <input type="text" name="external_fontawesome_backup_custom_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_fontawesome_backup_custom_base_url'] ?? ($siteSettings['external_fontawesome_custom_base_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://your-cdn.example.com/fontawesome-free@7.2.0">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-4 sm:px-5 py-3 border-b border-gray-100 bg-gray-50/70">
            <div class="text-sm font-semibold text-gray-800">文章编辑器模块源</div>
            <p class="mt-1 text-xs leading-4 text-gray-500">`TipTap` 主来源和备用来源分开配置，官方源地址会直接展示。</p>
        </div>
        <div class="p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-4">
                <div class="rounded-xl border border-gray-200 p-4 space-y-2.5">
                    <div class="text-sm font-semibold text-gray-800">主来源</div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                        <select name="external_tiptap_primary_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="tiptap-primary">
                            <option value="official" <?php echo $tiptapPrimarySourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                                <option value="public" <?php echo $tiptapPrimarySourceMode === 'public' ? 'selected' : ''; ?>>公共源</option>
                            <option value="local" <?php echo $tiptapPrimarySourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                            <option value="custom" <?php echo $tiptapPrimarySourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                        </select>
                    </div>
                    <div class="<?php echo $tiptapPrimarySourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="tiptap-primary-official">
                        <div class="text-xs font-medium text-gray-600">官方源地址</div>
                        <div class="mt-1 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700"><?php echo htmlspecialchars($tiptapOfficialBaseUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                        <div class="<?php echo $tiptapPrimarySourceMode === 'public' ? '' : 'hidden'; ?>" data-show-when="tiptap-primary-public">
                            <label class="block text-sm font-medium text-gray-700 mb-2">公共源</label>
                            <select name="external_tiptap_primary_public_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-public-provider-select="tiptap-primary">
                                <?php foreach ($tiptapPublicOptions as $providerKey => $provider): ?>
                                    <option value="<?php echo htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $tiptapPrimaryPublicProvider === $providerKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($provider['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-public-url="tiptap-primary"><?php echo htmlspecialchars($tiptapPublicOptions[$tiptapPrimaryPublicProvider]['url'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $tiptapPrimarySourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tiptap-primary-local">
                        选择本地源时，建议将模块镜像放到 `public/assets/vendor/tiptap` 下，并保持与 `esm.sh` 兼容的路径结构。
                    </div>
                    <div class="<?php echo $tiptapPrimarySourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tiptap-primary-local">
                        <label class="block text-sm font-medium text-gray-700 mb-2">本地模块基地址</label>
                        <input type="text" name="external_tiptap_primary_local_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tiptap_primary_local_base_url'] ?? ($siteSettings['external_tiptap_local_base_url'] ?? '/assets/vendor/tiptap')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/assets/vendor/tiptap">
                    </div>
                    <div class="<?php echo $tiptapPrimarySourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="tiptap-primary-custom">
                        <label class="block text-sm font-medium text-gray-700 mb-2">自定义模块基地址</label>
                        <input type="text" name="external_tiptap_primary_custom_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tiptap_primary_custom_base_url'] ?? ($siteSettings['external_tiptap_custom_base_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://your-modules.example.com">
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 p-4 space-y-2.5">
                    <div class="text-sm font-semibold text-gray-800">备用来源</div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                        <select name="external_tiptap_backup_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="tiptap-backup">
                            <option value="none" <?php echo $tiptapBackupSourceMode === 'none' ? 'selected' : ''; ?>>无</option>
                            <option value="official" <?php echo $tiptapBackupSourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                                <option value="public" <?php echo $tiptapBackupSourceMode === 'public' ? 'selected' : ''; ?>>公共源</option>
                            <option value="local" <?php echo $tiptapBackupSourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                            <option value="custom" <?php echo $tiptapBackupSourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                        </select>
                    </div>
                    <div class="<?php echo $tiptapBackupSourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="tiptap-backup-official">
                        <div class="text-xs font-medium text-gray-600">官方源地址</div>
                        <div class="mt-1 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700"><?php echo htmlspecialchars($tiptapOfficialBaseUrl, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                        <div class="<?php echo $tiptapBackupSourceMode === 'public' ? '' : 'hidden'; ?>" data-show-when="tiptap-backup-public">
                            <label class="block text-sm font-medium text-gray-700 mb-2">公共源</label>
                            <select name="external_tiptap_backup_public_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-public-provider-select="tiptap-backup">
                                <?php foreach ($tiptapPublicOptions as $providerKey => $provider): ?>
                                    <option value="<?php echo htmlspecialchars($providerKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $tiptapBackupPublicProvider === $providerKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($provider['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-public-url="tiptap-backup"><?php echo htmlspecialchars($tiptapPublicOptions[$tiptapBackupPublicProvider]['url'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $tiptapBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tiptap-backup-local">
                        选择本地源时，建议将模块镜像放到 `public/assets/vendor/tiptap` 下，并保持与 `esm.sh` 兼容的路径结构。
                    </div>
                    <div class="<?php echo $tiptapBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="tiptap-backup-local">
                        <label class="block text-sm font-medium text-gray-700 mb-2">本地模块基地址</label>
                        <input type="text" name="external_tiptap_backup_local_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tiptap_backup_local_base_url'] ?? ($siteSettings['external_tiptap_local_base_url'] ?? '/assets/vendor/tiptap')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/assets/vendor/tiptap">
                    </div>
                    <div class="<?php echo $tiptapBackupSourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="tiptap-backup-custom">
                        <label class="block text-sm font-medium text-gray-700 mb-2">自定义模块基地址</label>
                        <input type="text" name="external_tiptap_backup_custom_base_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_tiptap_backup_custom_base_url'] ?? ($siteSettings['external_tiptap_custom_base_url'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://your-modules.example.com">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-4 sm:px-5 py-3 border-b border-gray-100 bg-gray-50/70">
            <div class="text-sm font-semibold text-gray-800">分享二维码服务</div>
            <p class="mt-1 text-xs leading-4 text-gray-500">主服务和备用服务各自独立配置。选择官方源时，会展示官方模板地址。</p>
        </div>
        <div class="p-4 sm:p-5 grid grid-cols-1 gap-4">
            <div class="rounded-xl border border-gray-200 p-4 space-y-3">
                <div class="text-sm font-semibold text-gray-800">主服务</div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                    <select name="external_qr_main_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="qr-main">
                        <option value="official" <?php echo $qrMainSourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                        <option value="local" <?php echo $qrMainSourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                        <option value="custom" <?php echo $qrMainSourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                    </select>
                </div>
                <div class="<?php echo $qrMainSourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="qr-main-official">
                    <label class="block text-sm font-medium text-gray-700 mb-2">官方服务</label>
                    <select name="external_qr_main_official_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-qr-provider-select="qr-main">
                        <option value="quickchart" <?php echo $qrMainOfficialProvider === 'quickchart' ? 'selected' : ''; ?>>QuickChart</option>
                        <option value="qrserver" <?php echo $qrMainOfficialProvider === 'qrserver' ? 'selected' : ''; ?>>QRServer</option>
                    </select>
                    <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-qr-official-url="qr-main">
                        <?php echo htmlspecialchars($qrMainOfficialProvider === 'qrserver' ? $qrserverOfficialTemplate : $quickchartOfficialTemplate, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $qrMainSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="qr-main-local">
                    二维码本地源不是静态文件，建议你在 `public/api/qr` 提供本地接口，并用下面的模板地址调用它。
                </div>
                <div class="<?php echo $qrMainSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="qr-main-local">
                    <label class="block text-sm font-medium text-gray-700 mb-2">本地二维码模板</label>
                    <input type="text" name="external_qr_main_local_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_qr_main_local_url'] ?? '/api/qr?text={text}&size=180'), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/api/qr?text={text}&size=180">
                </div>
                <div class="<?php echo $qrMainSourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="qr-main-custom">
                    <label class="block text-sm font-medium text-gray-700 mb-2">自定义二维码模板</label>
                    <input type="text" name="external_qr_main_custom_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_qr_main_custom_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://qr.example.com/create?data={text}">
                </div>
            </div>
            <div class="rounded-xl border border-gray-200 p-4 space-y-3">
                <div class="text-sm font-semibold text-gray-800">备用服务</div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">来源类型</label>
                    <select name="external_qr_backup_source_mode" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-source-select="qr-backup">
                        <option value="none" <?php echo $qrBackupSourceMode === 'none' ? 'selected' : ''; ?>>无</option>
                        <option value="official" <?php echo $qrBackupSourceMode === 'official' ? 'selected' : ''; ?>>官方源</option>
                        <option value="local" <?php echo $qrBackupSourceMode === 'local' ? 'selected' : ''; ?>>本地源</option>
                        <option value="custom" <?php echo $qrBackupSourceMode === 'custom' ? 'selected' : ''; ?>>自定义源</option>
                    </select>
                </div>
                <div class="<?php echo $qrBackupSourceMode === 'official' ? '' : 'hidden'; ?>" data-show-when="qr-backup-official">
                    <label class="block text-sm font-medium text-gray-700 mb-2">官方服务</label>
                    <select name="external_qr_backup_official_provider" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" data-qr-provider-select="qr-backup">
                        <option value="quickchart" <?php echo $qrBackupOfficialProvider === 'quickchart' ? 'selected' : ''; ?>>QuickChart</option>
                        <option value="qrserver" <?php echo $qrBackupOfficialProvider === 'qrserver' ? 'selected' : ''; ?>>QRServer</option>
                    </select>
                    <div class="mt-2 break-all rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" data-qr-official-url="qr-backup">
                        <?php echo htmlspecialchars($qrBackupOfficialProvider === 'qrserver' ? $qrserverOfficialTemplate : $quickchartOfficialTemplate, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs leading-4 text-amber-800 <?php echo $qrBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="qr-backup-local">
                    二维码本地源不是静态文件，建议你在 `public/api/qr` 提供本地接口，并用下面的模板地址调用它。
                </div>
                <div class="<?php echo $qrBackupSourceMode === 'local' ? '' : 'hidden'; ?>" data-show-when="qr-backup-local">
                    <label class="block text-sm font-medium text-gray-700 mb-2">本地二维码模板</label>
                    <input type="text" name="external_qr_backup_local_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_qr_backup_local_url'] ?? '/api/qr?text={text}&size=180'), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="/api/qr?text={text}&size=180">
                </div>
                <div class="<?php echo $qrBackupSourceMode === 'custom' ? '' : 'hidden'; ?>" data-show-when="qr-backup-custom">
                    <label class="block text-sm font-medium text-gray-700 mb-2">自定义二维码模板</label>
                    <input type="text" name="external_qr_backup_custom_url" value="<?php echo htmlspecialchars((string) ($siteSettings['external_qr_backup_custom_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="https://backup-qr.example.com/create?data={text}">
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end">
        <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">保存设置</button>
    </div>
</form>

<script>
(function() {
    var visibilityGroups = [
        { select: 'tailwind-primary', official: 'tailwind-primary-official', public: 'tailwind-primary-public', local: 'tailwind-primary-local', custom: 'tailwind-primary-custom' },
        { select: 'tailwind-backup', official: 'tailwind-backup-official', public: 'tailwind-backup-public', local: 'tailwind-backup-local', custom: 'tailwind-backup-custom' },
        { select: 'fontawesome-primary', official: 'fontawesome-primary-official', public: 'fontawesome-primary-public', local: 'fontawesome-primary-local', custom: 'fontawesome-primary-custom' },
        { select: 'fontawesome-backup', official: 'fontawesome-backup-official', public: 'fontawesome-backup-public', local: 'fontawesome-backup-local', custom: 'fontawesome-backup-custom' },
        { select: 'tiptap-primary', official: 'tiptap-primary-official', public: 'tiptap-primary-public', local: 'tiptap-primary-local', custom: 'tiptap-primary-custom' },
        { select: 'tiptap-backup', official: 'tiptap-backup-official', public: 'tiptap-backup-public', local: 'tiptap-backup-local', custom: 'tiptap-backup-custom' },
        { select: 'qr-main', official: 'qr-main-official', local: 'qr-main-local', custom: 'qr-main-custom' },
        { select: 'qr-backup', official: 'qr-backup-official', local: 'qr-backup-local', custom: 'qr-backup-custom' }
    ];
    var publicSourceTemplates = {
        'tailwind-primary': <?php echo json_encode(array_map(static fn($provider) => $provider['url'], $tailwindPublicOptions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        'tailwind-backup': <?php echo json_encode(array_map(static fn($provider) => $provider['url'], $tailwindPublicOptions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        'fontawesome-primary': <?php echo json_encode(array_map(static fn($provider) => $provider['url'], $fontawesomePublicOptions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        'fontawesome-backup': <?php echo json_encode(array_map(static fn($provider) => $provider['url'], $fontawesomePublicOptions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        'tiptap-primary': <?php echo json_encode(array_map(static fn($provider) => $provider['url'], $tiptapPublicOptions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        'tiptap-backup': <?php echo json_encode(array_map(static fn($provider) => $provider['url'], $tiptapPublicOptions), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
    };
    var qrOfficialTemplates = {
        quickchart: <?php echo json_encode($quickchartOfficialTemplate, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        qrserver: <?php echo json_encode($qrserverOfficialTemplate, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
    };

    function setVisibility(target, visible) {
        var nodes = document.querySelectorAll('[data-show-when="' + target + '"]');
        nodes.forEach(function(node) {
            node.classList.toggle('hidden', !visible);
        });
    }

    function refreshVisibility(group) {
        var select = document.querySelector('[data-source-select="' + group.select + '"]');
        var mode = select ? String(select.value || '') : '';
        setVisibility(group.official, mode === 'official');
        if (group.public) {
            setVisibility(group.public, mode === 'public');
        }
        setVisibility(group.local, mode === 'local');
        setVisibility(group.custom, mode === 'custom');
    }

    function refreshPublicUrl(scope) {
        var providerSelect = document.querySelector('[data-public-provider-select="' + scope + '"]');
        var urlBox = document.querySelector('[data-public-url="' + scope + '"]');
        if (!providerSelect || !urlBox || !publicSourceTemplates[scope]) {
            return;
        }
        var provider = String(providerSelect.value || '');
        urlBox.textContent = publicSourceTemplates[scope][provider] || '';
    }

    function refreshQrOfficialUrl(scope) {
        var providerSelect = document.querySelector('[data-qr-provider-select="' + scope + '"]');
        var urlBox = document.querySelector('[data-qr-official-url="' + scope + '"]');
        if (!providerSelect || !urlBox) {
            return;
        }
        var provider = String(providerSelect.value || 'quickchart');
        urlBox.textContent = qrOfficialTemplates[provider] || qrOfficialTemplates.quickchart;
    }

    visibilityGroups.forEach(function(group) {
        var select = document.querySelector('[data-source-select="' + group.select + '"]');
        if (select) {
            select.addEventListener('change', function() {
                refreshVisibility(group);
            });
        }
        refreshVisibility(group);
    });

    ['tailwind-primary', 'tailwind-backup', 'fontawesome-primary', 'fontawesome-backup', 'tiptap-primary', 'tiptap-backup'].forEach(function(scope) {
        var providerSelect = document.querySelector('[data-public-provider-select="' + scope + '"]');
        if (providerSelect) {
            providerSelect.addEventListener('change', function() {
                refreshPublicUrl(scope);
            });
        }
        refreshPublicUrl(scope);
    });

    ['qr-main', 'qr-backup'].forEach(function(scope) {
        var providerSelect = document.querySelector('[data-qr-provider-select="' + scope + '"]');
        if (providerSelect) {
            providerSelect.addEventListener('change', function() {
                refreshQrOfficialUrl(scope);
            });
        }
        refreshQrOfficialUrl(scope);
    });
})();
</script>
