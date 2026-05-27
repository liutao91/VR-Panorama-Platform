<?php
require_once __DIR__ . '/panorama_project_share_panel.php';
require_once __DIR__ . '/audio_cover_shared.php';
require_once __DIR__ . '/panorama_logo_shared.php';
require_once __DIR__ . '/panorama_editor_ui_shared.php';
$editorProjectName = trim((string) ($_GET['project_name'] ?? 'XXXX项目'));
$editorProjectDesc = trim((string) ($_GET['project_desc'] ?? ''));
$editorCategoryId = trim((string) ($_GET['category_id'] ?? ''));
$editorCategoryName = trim((string) ($_GET['category_name'] ?? ''));
$editorCommunityVisible = isset($_GET['community_visible']) ? (string) $_GET['community_visible'] : '1';
$editorReturnUrl = $workbenchUrl('panorama');
$editorIsFullscreen = isset($workbenchTab) && $workbenchTab === 'panorama-editor';
$editorProjectId = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
$editorPanoId = trim((string) ($_GET['pano_id'] ?? ''));
$editorProjectCoverThumb = '';
$editorInitialFolderState = null;
$editorInitialActiveSceneId = '';
if (
    $editorProjectId > 0
    && isset($contentService)
    && $contentService instanceof \App\WorkbenchContentService
    && isset($currentUser['id'])
) {
    $loadedProject = $contentService->getPanoramaProject((int) $currentUser['id'], $editorProjectId);
    if ($loadedProject) {
        $loadedName = trim((string) ($loadedProject['file_name'] ?? ''));
        $loadedDesc = trim((string) ($loadedProject['project_desc'] ?? ''));
        $loadedCategoryId = trim((string) ($loadedProject['category_id'] ?? ''));
        $loadedCategoryName = trim((string) ($loadedProject['category_name'] ?? ''));
        $loadedActiveSceneId = trim((string) ($loadedProject['active_scene_id'] ?? ''));
        if ($loadedName !== '') {
            $editorProjectName = $loadedName;
        }
        if ($loadedDesc !== '') {
            $editorProjectDesc = $loadedDesc;
        }
        if ($loadedCategoryId !== '') {
            $editorCategoryId = $loadedCategoryId;
        }
        if ($loadedCategoryName !== '') {
            $editorCategoryName = $loadedCategoryName;
        }
        $editorCommunityVisible = (string) ((int) ($loadedProject['community_visible'] ?? 1));
        if ($loadedActiveSceneId !== '' && $editorPanoId === '') {
            $editorPanoId = $loadedActiveSceneId;
        }
        $loadedCoverThumb = trim((string) ($loadedProject['thumb_path'] ?? ''));
        if ($loadedCoverThumb !== '') {
            $editorProjectCoverThumb = $loadedCoverThumb;
        }
        $editorStateRaw = (string) ($loadedProject['editor_state'] ?? '');
        if ($editorStateRaw !== '') {
            $decodedState = json_decode($editorStateRaw, true);
            if (is_array($decodedState) && isset($decodedState['folders']) && is_array($decodedState['folders'])) {
                $editorInitialFolderState = $decodedState;
                $editorInitialActiveSceneId = trim((string) ($decodedState['activeSceneId'] ?? ''));
            }
        }
    } else {
        $editorProjectId = 0;
    }
}
$editorViewerUrl = $routeUrl('/workbench', ['wb' => 'pano-image', 'action' => 'viewer']);
$editorShareTemplateHtml = renderPanoramaProjectSharePanel('__PROJECT_NAME__', '__SHARE_LINK__');
$editorHasValidPanoId = preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $editorPanoId) === 1;
if ($editorHasValidPanoId) {
    $editorViewerUrl .= '&id=' . rawurlencode($editorPanoId);
}
?>
<style>
#panorama-editor-root button,
#panorama-editor-root a,
#panorama-editor-root [role="tab"] {
    cursor: pointer;
}
#panorama-editor-root .editor-grid-bg {
    background-color: #f8fafc;
    background-image: radial-gradient(#e2e8f0 1.5px, transparent 1.5px);
    background-size: 24px 24px;
}
#panorama-editor-root-tabs,
#panorama-editor-child-tabs,
#panorama-editor-scene-list {
    scrollbar-width: none;
    -ms-overflow-style: none;
}
#panorama-editor-root-tabs::-webkit-scrollbar,
#panorama-editor-child-tabs::-webkit-scrollbar,
#panorama-editor-scene-list::-webkit-scrollbar {
    height: 0;
}
#panorama-editor-side-content .text-sm {
    font-size: 0.75rem;
    line-height: 1rem;
}
#panorama-editor-side-content .text-base {
    font-size: 0.875rem;
    line-height: 1.25rem;
}
#panorama-editor-picker-overlay button {
    cursor: pointer;
}
</style>
<div id="panorama-editor-root" class="h-full min-h-0 flex flex-col <?php echo $editorIsFullscreen ? '' : 'border border-gray-200 rounded-xl'; ?> overflow-hidden bg-white">
    <div id="panorama-editor-notice-stack" class="fixed right-4 bottom-4 z-[210] space-y-2 pointer-events-none"></div>
    <div id="panorama-editor-tooltip" class="hidden fixed z-[230] px-2 py-1 rounded bg-gray-800 text-white text-[11px] whitespace-nowrap pointer-events-none"></div>
    <div id="panorama-editor-drag-tip" class="hidden fixed z-[235] px-2 py-1 rounded bg-gray-800 text-white text-[11px] whitespace-nowrap pointer-events-none"></div>
    <div class="h-12 px-3 border-b border-gray-200 flex items-center justify-between bg-white">
        <div class="flex items-center gap-2 min-w-0">
            <a href="<?php echo htmlspecialchars($editorReturnUrl, ENT_QUOTES, 'UTF-8'); ?>" class="px-2.5 h-8 inline-flex items-center gap-1.5 text-sm bg-gray-700 text-white rounded-lg hover:bg-gray-800 transition-colors">
                <i class="fa-solid fa-arrow-left"></i>
                <span>返回</span>
            </a>
            <div id="panorama-editor-project-cover-badge" class="hidden h-8 w-8 rounded-md border border-gray-200 bg-gray-50 overflow-hidden items-center justify-center shrink-0 select-none">
                <img id="panorama-editor-project-cover-thumb" src="" alt="项目封面缩略图" draggable="false" class="hidden h-full w-full object-cover select-none pointer-events-none">
            </div>
            <div id="panorama-editor-project-title" class="text-lg font-normal text-gray-800 truncate"><?php echo htmlspecialchars($editorProjectName, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" class="h-8 px-3 text-sm rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition-colors" onclick="openPanoramaEditorShare()"><i class="fa-solid fa-share-nodes mr-1"></i>分享</button>
            <button type="button" class="h-8 px-3 text-sm rounded-lg bg-indigo-500 text-white hover:bg-indigo-600 transition-colors" onclick="openPanoramaEditorPreviewWindow()"><i class="fa-solid fa-eye mr-1"></i>预览</button>
            <button type="button" class="h-8 px-3 text-sm rounded-lg bg-blue-500 text-white hover:bg-blue-600 transition-colors" onclick="savePanoramaEditorProject()"><i class="fa-regular fa-floppy-disk mr-1"></i>保存项目</button>
        </div>
    </div>

    <div class="flex-1 min-h-0 flex">
        <div class="flex-1 min-w-0 flex flex-col border-r border-gray-200">
            <div class="flex-1 min-h-0 editor-grid-bg relative">
                <iframe id="panorama-editor-viewer-frame" src="<?php echo htmlspecialchars($editorHasValidPanoId ? $editorViewerUrl : 'about:blank', ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full border-0 bg-black <?php echo $editorHasValidPanoId ? '' : 'hidden'; ?>" loading="lazy" referrerpolicy="same-origin" allow="autoplay; fullscreen"></iframe>
                <div id="panorama-editor-viewer-empty" class="absolute inset-0 <?php echo $editorHasValidPanoId ? 'hidden' : 'flex'; ?> items-center justify-center text-gray-500 text-sm">
                    <div class="px-3 py-2 rounded-lg bg-white/90 border border-gray-200">请选择或添加一个场景</div>
                </div>
            </div>
            <?php require __DIR__ . '/panorama_editor_scene_panel.php'; ?>
        </div>
        <div class="w-[320px] flex-shrink-0 bg-white flex flex-col min-h-0">
            <div class="flex-1 min-h-0 flex">
                <div class="flex-1 min-w-0 min-h-0 flex flex-col bg-white">
                    <div id="panorama-editor-side-content" class="flex-1 min-w-0 min-h-0 overflow-auto p-3">
                        <?php require __DIR__ . '/panorama_editor_panel_global.php'; ?>
                        <?php require __DIR__ . '/panorama_editor_panel_view.php'; ?>
                        <?php require __DIR__ . '/panorama_editor_panel_hotspot.php'; ?>
                        <?php require __DIR__ . '/panorama_editor_panel_music.php'; ?>
                        <?php require __DIR__ . '/panorama_editor_panel_subtitle.php'; ?>
                    </div>
                </div>
                <?php require __DIR__ . '/panorama_editor_side_tabs.php'; ?>
            </div>
        </div>
    </div>
</div>
<div id="panorama-editor-picker-overlay" class="hidden fixed inset-0 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm opacity-0 transition-opacity duration-200" style="z-index: 215;">
    <div id="panorama-editor-picker-panel" class="mx-3 flex h-[78vh] w-full max-w-4xl scale-95 flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white opacity-0 shadow-2xl transition-all duration-200 select-text">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h3 class="text-base font-semibold text-slate-800" id="panorama-editor-picker-title">选择全景图</h3>
            <div class="flex items-center gap-2">
                <button id="panorama-editor-picker-max-btn" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-slate-300 hover:text-slate-700" title="最大化窗口" onclick="togglePanoramaScenePickerMaximize()"><i id="panorama-editor-picker-max-icon" class="fa-solid fa-expand"></i></button>
                <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:text-red-500" onclick="closePanoramaScenePicker()"><i class="fa fa-xmark"></i></button>
            </div>
        </div>
        <iframe id="panorama-editor-picker-iframe" class="flex-1 w-full h-full border-none" src="about:blank"></iframe>
    </div>
</div>
<div id="panorama-editor-dialog-overlay" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 220;">
    <div id="panorama-editor-dialog-panel" class="w-full max-w-md mx-4 bg-white rounded-xl shadow-2xl border border-gray-100 transform transition-all duration-300 opacity-0 scale-95">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 id="panorama-editor-dialog-title" class="text-base font-semibold text-gray-800">提示</h3>
            <button id="panorama-editor-dialog-close" type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="panorama-editor-dialog-body" class="px-5 py-4 text-sm text-gray-600"></div>
        <div id="panorama-editor-dialog-actions" class="px-5 py-4 border-t border-gray-100 flex items-center justify-end gap-2"></div>
    </div>
</div>
<div id="tw-media-overlay-panorama-project" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 230;">
    <div id="tw-media-panel-panorama-project" class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="text-lg font-semibold text-gray-800" id="tw-media-title-panorama-project">操作</h3>
            <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition-colors" onclick="closePanoramaProjectModal()"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="px-6 py-5 text-sm text-gray-700" id="tw-media-body-panorama-project"></div>
    </div>
</div>
<div id="panorama-editor-hotspot-icon-modal" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 235;">
    <div id="panorama-editor-hotspot-icon-modal-panel" class="w-full max-w-3xl mx-4 bg-white rounded-xl shadow-2xl border border-gray-100 transform transition-all duration-300 opacity-0 scale-95 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-800">选择热点图标</h3>
            <button id="panorama-editor-hotspot-icon-modal-close" type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
            <input id="panorama-editor-hotspot-icon-search" type="text" placeholder="搜索图标（例如：video、link、camera）" class="w-full h-9 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
            <select id="panorama-editor-hotspot-icon-category" class="mt-3 w-full h-9 px-3 text-sm rounded-md border border-gray-300 bg-white focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                <option value="all">全部分类</option>
            </select>
        </div>
        <div id="panorama-editor-hotspot-icon-grid" class="p-4 max-h-[55vh] overflow-auto grid grid-cols-4 sm:grid-cols-5 md:grid-cols-6 lg:grid-cols-7 gap-2"></div>
    </div>
</div>
<div id="panorama-editor-hotspot-scene-modal" class="hidden fixed inset-0 bg-gray-900/60 backdrop-blur-sm items-center justify-center opacity-0 transition-opacity duration-300" style="z-index: 236;">
    <div id="panorama-editor-hotspot-scene-modal-panel" class="w-full max-w-5xl h-[78vh] max-h-[78vh] mx-4 bg-white rounded-xl shadow-2xl border border-gray-100 transform transition-all duration-300 opacity-0 scale-95 overflow-hidden flex flex-col">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 id="panorama-editor-hotspot-scene-modal-title" class="text-base font-semibold text-gray-800">选择目标场景</h3>
            <div class="flex items-center gap-2">
                <button id="panorama-editor-hotspot-scene-modal-max" type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer" title="最大化窗口"><i id="panorama-editor-hotspot-scene-modal-max-icon" class="fa-solid fa-expand"></i></button>
                <button id="panorama-editor-hotspot-scene-modal-close" type="button" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>
        <div class="py-2.5 bg-white border-b border-gray-100 space-y-1.5">
            <div class="border-b border-gray-200">
                <div id="panorama-editor-hotspot-scene-root-tabs" class="flex items-end gap-1.5 overflow-x-auto px-5 -mb-px"></div>
            </div>
            <div id="panorama-editor-hotspot-scene-child-row" class="hidden border-b border-gray-200">
                <div id="panorama-editor-hotspot-scene-child-tabs" class="flex items-end gap-1.5 overflow-x-auto px-5 -mb-px"></div>
            </div>
        </div>
        <div id="panorama-editor-hotspot-scene-modal-list" class="p-5 flex-1 min-h-0 overflow-auto"></div>
        <div id="panorama-editor-hotspot-scene-modal-footer" class="hidden px-5 py-3 border-t border-gray-100 flex items-center justify-end">
            <button id="panorama-editor-hotspot-scene-modal-confirm" type="button" class="h-8 px-3 rounded-md bg-primary text-white text-sm hover:bg-primary/90 cursor-pointer">完成选择</button>
        </div>
    </div>
</div>

<?php echo renderAudioCoverSharedScript(); ?>
<?php echo renderPanoramaLogoSharedScript(); ?>
<script>
(function() {
    <?php require __DIR__ . '/panorama_editor_script_bootstrap.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_core.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_hotspot_targets.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_music_hotspot.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_subtitle.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_view.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_ui_scene.php'; ?>
    <?php require __DIR__ . '/panorama_editor_script_bindings.php'; ?>
})();
</script>
