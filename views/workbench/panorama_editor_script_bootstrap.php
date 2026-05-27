    var listEl = document.getElementById('panorama-editor-scene-list');
    var rootTabsEl = document.getElementById('panorama-editor-root-tabs');
    var childTabsEl = document.getElementById('panorama-editor-child-tabs');
    var rootRowInnerEl = document.getElementById('panorama-editor-root-row-inner');
    var rootScrollThumbEl = document.getElementById('panorama-editor-root-scrollbar-thumb');
    var childScrollThumbEl = document.getElementById('panorama-editor-child-scrollbar-thumb');
    var sceneScrollThumbEl = document.getElementById('panorama-editor-scene-scrollbar-thumb');
    var childRowEl = document.getElementById('panorama-editor-child-row');
    var menuEl = document.getElementById('panorama-editor-folder-menu');
    var tooltipEl = document.getElementById('panorama-editor-tooltip');
    var dragTipEl = document.getElementById('panorama-editor-drag-tip');
    var countEl = document.getElementById('panorama-editor-scene-count');
    var noticeStackEl = document.getElementById('panorama-editor-notice-stack');
    var pickerOverlay = document.getElementById('panorama-editor-picker-overlay');
    var pickerPanel = document.getElementById('panorama-editor-picker-panel');
    var pickerTitleEl = document.getElementById('panorama-editor-picker-title');
    var pickerIframe = document.getElementById('panorama-editor-picker-iframe');
    var pickerMaxBtn = document.getElementById('panorama-editor-picker-max-btn');
    var pickerMaxIcon = document.getElementById('panorama-editor-picker-max-icon');
    var dialogOverlay = document.getElementById('panorama-editor-dialog-overlay');
    var dialogPanel = document.getElementById('panorama-editor-dialog-panel');
    var dialogTitle = document.getElementById('panorama-editor-dialog-title');
    var dialogBody = document.getElementById('panorama-editor-dialog-body');
    var dialogActions = document.getElementById('panorama-editor-dialog-actions');
    var dialogCloseBtn = document.getElementById('panorama-editor-dialog-close');
    var viewerFrameEl = document.getElementById('panorama-editor-viewer-frame');
    var viewerEmptyEl = document.getElementById('panorama-editor-viewer-empty');
    var viewerCurrentSrc = viewerFrameEl ? String(viewerFrameEl.getAttribute('src') || 'about:blank') : 'about:blank';
    var viewerPopupWin = null;
    var lastHotspotSyncSignature = '';
    var lastMusicSyncSignature = '';
    var lastSubtitleSyncSignature = '';
    var currentEditorTab = 'global';
    var lastScenePointerSwitchId = '';
    var lastScenePointerSwitchAt = 0;
    var globalHomeEl = document.getElementById('panorama-editor-global-home');
    var globalSubpanelsEl = document.getElementById('panorama-editor-global-subpanels');
    var workCategorySelectEl = document.getElementById('panorama-editor-work-category');
    var workNameInputEl = document.getElementById('panorama-editor-work-name');
    var workDescInputEl = document.getElementById('panorama-editor-work-desc');
    var workCoverPreviewEl = document.getElementById('panorama-editor-work-cover-preview');
    var headerCoverBadgeEl = document.getElementById('panorama-editor-project-cover-badge');
    var headerCoverThumbEl = document.getElementById('panorama-editor-project-cover-thumb');
    var workCoverSetCurrentBtn = document.getElementById('panorama-editor-work-cover-set-current');
    var workCoverPickImageBtn = document.getElementById('panorama-editor-work-cover-pick-image');
    var sceneBatchDeleteBtn = document.getElementById('panorama-editor-scene-batch-delete');
    var projectTitleEl = document.getElementById('panorama-editor-project-title');
    var logoTypeEl = document.getElementById('panorama-editor-logo-type');
    var logoCustomSettingsEl = document.getElementById('panorama-editor-logo-custom-settings');
    var logoImagePickerBtn = document.getElementById('panorama-editor-logo-image-picker');
    var logoPreviewEl = document.getElementById('panorama-editor-logo-preview');
    var logoPickerTextEl = document.getElementById('panorama-editor-logo-picker-text');
    var logoSummaryEl = document.getElementById('panorama-editor-logo-summary');
    var logoHoverActionsEl = document.getElementById('panorama-editor-logo-hover-actions');
    var logoEditBtnEl = document.getElementById('panorama-editor-logo-edit-btn');
    var logoRemoveBtnEl = document.getElementById('panorama-editor-logo-remove-btn');
    var logoClickActionEl = document.getElementById('panorama-editor-logo-click-action');
    var logoLinkSettingsEl = document.getElementById('panorama-editor-logo-link-settings');
    var logoLinkUrlEl = document.getElementById('panorama-editor-logo-link-url');
    var logoLinkTargetEl = document.getElementById('panorama-editor-logo-link-target');
    var languageSummaryEl = document.getElementById('panorama-editor-language-summary');
    var uiLanguageEl = document.getElementById('panorama-editor-ui-language');
    var hotspotSearchEl = document.getElementById('panorama-editor-hotspot-search');
    var hotspotFilterBtnEl = document.getElementById('panorama-editor-hotspot-filter-btn');
    var hotspotFilterMenuEl = document.getElementById('panorama-editor-hotspot-filter-menu');
    var hotspotAddBtnEl = document.getElementById('panorama-editor-hotspot-add');
    var hotspotListEl = document.getElementById('panorama-editor-hotspot-list');
    var hotspotEmptyEl = document.getElementById('panorama-editor-hotspot-empty');
    var hotspotContextMenuEl = document.getElementById('panorama-editor-hotspot-context-menu');
    var hotspotPropsEl = document.getElementById('panorama-editor-hotspot-props');
    var hotspotClosePropsEl = document.getElementById('panorama-editor-hotspot-close-props');
    var hotspotIconEl = document.getElementById('panorama-editor-hotspot-icon');
    var hotspotIconStyleEl = document.getElementById('panorama-editor-hotspot-icon-style');
    var hotspotIconPickerEl = document.getElementById('panorama-editor-hotspot-icon-picker');
    var hotspotIconPreviewEl = document.getElementById('panorama-editor-hotspot-icon-preview');
    var hotspotIconDefaultTagEl = document.getElementById('panorama-editor-hotspot-icon-default-tag');
    var hotspotIconPickerTextEl = document.getElementById('panorama-editor-hotspot-icon-picker-text');
    var hotspotIconHoverActionsEl = document.getElementById('panorama-editor-hotspot-icon-hover-actions');
    var hotspotIconEditBtnEl = document.getElementById('panorama-editor-hotspot-icon-edit-btn');
    var hotspotIconResetBtnEl = document.getElementById('panorama-editor-hotspot-icon-reset-btn');
    var hotspotNameEl = document.getElementById('panorama-editor-hotspot-name');
    var hotspotShowNameEl = document.getElementById('panorama-editor-hotspot-show-name');
    var hotspotTypeEl = document.getElementById('panorama-editor-hotspot-type');
    var hotspotLinkFieldsEl = document.getElementById('panorama-editor-hotspot-fields-link');
    var hotspotInfoFieldsEl = document.getElementById('panorama-editor-hotspot-fields-info');
    var hotspotArticleFieldsEl = document.getElementById('panorama-editor-hotspot-fields-article');
    var hotspotSceneFieldsEl = document.getElementById('panorama-editor-hotspot-fields-scene');
    var hotspotImageFieldsEl = document.getElementById('panorama-editor-hotspot-fields-image');
    var hotspotVideoFieldsEl = document.getElementById('panorama-editor-hotspot-fields-video');
    var hotspotLinkUrlEl = document.getElementById('panorama-editor-hotspot-link-url');
    var hotspotLinkTargetEl = document.getElementById('panorama-editor-hotspot-link-target');
    var hotspotInfoTitleEl = document.getElementById('panorama-editor-hotspot-info-title');
    var hotspotInfoContentEl = document.getElementById('panorama-editor-hotspot-info-content');
    var hotspotArticleIdEl = document.getElementById('panorama-editor-hotspot-article-id');
    var hotspotArticleTitleEl = document.getElementById('panorama-editor-hotspot-article-title');
    var hotspotArticlePickerEl = document.getElementById('panorama-editor-hotspot-article-picker');
    var hotspotArticlePickerTextEl = document.getElementById('panorama-editor-hotspot-article-picker-text');
    var hotspotArticlePreviewEl = document.getElementById('panorama-editor-hotspot-article-preview');
    var hotspotArticlePreviewTitleEl = document.getElementById('panorama-editor-hotspot-article-preview-title');
    var hotspotArticleHoverActionsEl = document.getElementById('panorama-editor-hotspot-article-hover-actions');
    var hotspotArticleEditBtnEl = document.getElementById('panorama-editor-hotspot-article-edit-btn');
    var hotspotArticleRemoveBtnEl = document.getElementById('panorama-editor-hotspot-article-remove-btn');
    var hotspotArticleTargetEl = document.getElementById('panorama-editor-hotspot-article-target');
    var hotspotTargetSceneEl = document.getElementById('panorama-editor-hotspot-target-scene');
    var hotspotTargetSceneFolderEl = document.getElementById('panorama-editor-hotspot-target-scene-folder');
    var hotspotScenePickerEl = document.getElementById('panorama-editor-hotspot-scene-picker');
    var hotspotScenePickerEmptyEl = document.getElementById('panorama-editor-hotspot-scene-picker-empty');
    var hotspotScenePreviewEl = document.getElementById('panorama-editor-hotspot-scene-preview');
    var hotspotScenePreviewThumbEl = document.getElementById('panorama-editor-hotspot-scene-preview-thumb');
    var hotspotScenePreviewPlaceholderEl = document.getElementById('panorama-editor-hotspot-scene-preview-placeholder');
    var hotspotScenePreviewRootEl = document.getElementById('panorama-editor-hotspot-scene-preview-root');
    var hotspotScenePreviewChildEl = document.getElementById('panorama-editor-hotspot-scene-preview-child');
    var hotspotScenePreviewNameEl = document.getElementById('panorama-editor-hotspot-scene-preview-name');
    var hotspotSceneHoverActionsEl = document.getElementById('panorama-editor-hotspot-scene-hover-actions');
    var hotspotImageSourceEl = document.getElementById('panorama-editor-hotspot-image-source');
    var hotspotImageUrlWrapEl = document.getElementById('panorama-editor-hotspot-image-url-wrap');
    var hotspotImageUrlEl = document.getElementById('panorama-editor-hotspot-image-url');
    var hotspotImageLibraryWrapEl = document.getElementById('panorama-editor-hotspot-image-library-wrap');
    var hotspotImageLibraryUrlEl = document.getElementById('panorama-editor-hotspot-image-library-url');
    var hotspotImageLibraryNameEl = document.getElementById('panorama-editor-hotspot-image-library-name');
    var hotspotImageLibraryStatusEl = document.getElementById('panorama-editor-hotspot-image-library-status');
    var hotspotImageLibraryPickerEl = document.getElementById('panorama-editor-hotspot-image-library-picker');
    var hotspotImageLibraryPreviewEl = document.getElementById('panorama-editor-hotspot-image-library-preview');
    var hotspotImageLibraryPickerTextEl = document.getElementById('panorama-editor-hotspot-image-library-picker-text');
    var hotspotImageLibraryHoverActionsEl = document.getElementById('panorama-editor-hotspot-image-library-hover-actions');
    var hotspotImageLibraryEditBtnEl = document.getElementById('panorama-editor-hotspot-image-library-edit-btn');
    var hotspotImageLibraryRemoveBtnEl = document.getElementById('panorama-editor-hotspot-image-library-remove-btn');
    var hotspotVideoSourceEl = document.getElementById('panorama-editor-hotspot-video-source');
    var hotspotVideoUrlWrapEl = document.getElementById('panorama-editor-hotspot-video-url-wrap');
    var hotspotVideoUrlEl = document.getElementById('panorama-editor-hotspot-video-url');
    var hotspotVideoLibraryWrapEl = document.getElementById('panorama-editor-hotspot-video-library-wrap');
    var hotspotVideoLibraryUrlEl = document.getElementById('panorama-editor-hotspot-video-library-url');
    var hotspotVideoLibraryNameEl = document.getElementById('panorama-editor-hotspot-video-library-name');
    var hotspotVideoLibraryStatusEl = document.getElementById('panorama-editor-hotspot-video-library-status');
    var hotspotVideoLibraryPickerEl = document.getElementById('panorama-editor-hotspot-video-library-picker');
    var hotspotVideoLibraryPreviewEl = document.getElementById('panorama-editor-hotspot-video-library-preview');
    var hotspotVideoLibraryPickerTextEl = document.getElementById('panorama-editor-hotspot-video-library-picker-text');
    var hotspotVideoLibraryHoverActionsEl = document.getElementById('panorama-editor-hotspot-video-library-hover-actions');
    var hotspotVideoLibraryEditBtnEl = document.getElementById('panorama-editor-hotspot-video-library-edit-btn');
    var hotspotVideoLibraryRemoveBtnEl = document.getElementById('panorama-editor-hotspot-video-library-remove-btn');
    var hotspotSaveBtnEl = document.getElementById('panorama-editor-hotspot-save');
    var hotspotCancelBtnEl = document.getElementById('panorama-editor-hotspot-cancel');
    var hotspotIconModalEl = document.getElementById('panorama-editor-hotspot-icon-modal');
    var hotspotIconModalPanelEl = document.getElementById('panorama-editor-hotspot-icon-modal-panel');
    var hotspotIconModalCloseEl = document.getElementById('panorama-editor-hotspot-icon-modal-close');
    var hotspotIconSearchEl = document.getElementById('panorama-editor-hotspot-icon-search');
    var hotspotIconCategoryEl = document.getElementById('panorama-editor-hotspot-icon-category');
    var hotspotIconGridEl = document.getElementById('panorama-editor-hotspot-icon-grid');
    var hotspotSceneModalEl = document.getElementById('panorama-editor-hotspot-scene-modal');
    var hotspotSceneModalPanelEl = document.getElementById('panorama-editor-hotspot-scene-modal-panel');
    var hotspotSceneModalMaxEl = document.getElementById('panorama-editor-hotspot-scene-modal-max');
    var hotspotSceneModalMaxIconEl = document.getElementById('panorama-editor-hotspot-scene-modal-max-icon');
    var hotspotSceneModalCloseEl = document.getElementById('panorama-editor-hotspot-scene-modal-close');
    var hotspotSceneRootTabsEl = document.getElementById('panorama-editor-hotspot-scene-root-tabs');
    var hotspotSceneChildRowModalEl = document.getElementById('panorama-editor-hotspot-scene-child-row');
    var hotspotSceneChildTabsEl = document.getElementById('panorama-editor-hotspot-scene-child-tabs');
    var hotspotSceneModalListEl = document.getElementById('panorama-editor-hotspot-scene-modal-list');
    var hotspotSceneModalTitleEl = document.getElementById('panorama-editor-hotspot-scene-modal-title');
    var hotspotSceneModalFooterEl = document.getElementById('panorama-editor-hotspot-scene-modal-footer');
    var hotspotSceneModalConfirmEl = document.getElementById('panorama-editor-hotspot-scene-modal-confirm');
    var musicSearchEl = document.getElementById('panorama-editor-music-search');
    var musicAddBtnEl = document.getElementById('panorama-editor-music-add');
    var musicListEl = document.getElementById('panorama-editor-music-list');
    var musicEmptyEl = document.getElementById('panorama-editor-music-empty');
    var musicSubpanelsEl = document.getElementById('panorama-editor-music-subpanels');
    var musicPropsEl = document.getElementById('panorama-editor-music-props');
    var musicClosePropsEl = document.getElementById('panorama-editor-music-close-props');
    var musicNameEl = document.getElementById('panorama-editor-music-name');
    var musicAudioUrlEl = document.getElementById('panorama-editor-music-audio-url');
    var musicAudioNameEl = document.getElementById('panorama-editor-music-audio-name');
    var musicAudioPickerEl = document.getElementById('panorama-editor-music-audio-picker');
    var musicAudioPreviewWrapEl = document.getElementById('panorama-editor-music-audio-preview-wrap');
    var musicAudioThumbEl = document.getElementById('panorama-editor-music-audio-thumb');
    var musicAudioPlaceholderEl = document.getElementById('panorama-editor-music-audio-placeholder');
    var musicAudioPickerTextEl = document.getElementById('panorama-editor-music-audio-picker-text');
    var musicAudioHoverActionsEl = document.getElementById('panorama-editor-music-audio-hover-actions');
    var musicAudioEditBtnEl = document.getElementById('panorama-editor-music-audio-edit-btn');
    var musicAudioRemoveBtnEl = document.getElementById('panorama-editor-music-audio-remove-btn');
    var musicTargetScenesEl = document.getElementById('panorama-editor-music-target-scenes');
    var musicScenePickerEl = document.getElementById('panorama-editor-music-scene-picker');
    var musicScenePickerEmptyEl = document.getElementById('panorama-editor-music-scene-picker-empty');
    var musicSceneSummaryWrapEl = document.getElementById('panorama-editor-music-scene-summary-wrap');
    var musicSceneSummaryEl = document.getElementById('panorama-editor-music-scene-summary');
    var musicSceneHoverActionsEl = document.getElementById('panorama-editor-music-scene-hover-actions');
    var musicSaveBtnEl = document.getElementById('panorama-editor-music-save');
    var musicCancelBtnEl = document.getElementById('panorama-editor-music-cancel');
    var musicDraftTrack = null;
    var musicSearchDebounceTimer = null;
    var musicGlobalAutoplayEl = document.getElementById('panorama-editor-music-global-autoplay');
    var musicLoopEl = document.getElementById('panorama-editor-music-loop');
    var musicVolumeEl = document.getElementById('panorama-editor-music-volume');
    var musicVolumeTextEl = document.getElementById('panorama-editor-music-volume-text');
    var viewEmptyEl = document.getElementById('panorama-editor-view-empty');
    var viewContentEl = document.getElementById('panorama-editor-view-content');
    var viewSceneThumbWrapEl = document.getElementById('panorama-editor-view-scene-thumb-wrap');
    var viewSceneThumbEl = document.getElementById('panorama-editor-view-scene-thumb');
    var viewSceneThumbEmptyEl = document.getElementById('panorama-editor-view-scene-thumb-empty');
    var viewSceneNameEl = document.getElementById('panorama-editor-view-scene-name');
    var viewInitialYawTextEl = document.getElementById('panorama-editor-view-initial-yaw-text');
    var viewInitialPitchTextEl = document.getElementById('panorama-editor-view-initial-pitch-text');
    var viewInitialFovTextEl = document.getElementById('panorama-editor-view-initial-fov-text');
    var viewApplyCurrentBtnEl = document.getElementById('panorama-editor-view-apply-current');
    var viewApplyCurrentMultiBtnEl = document.getElementById('panorama-editor-view-apply-current-multi');
    var viewYawMinEl = document.getElementById('panorama-editor-view-yaw-min');
    var viewYawMaxEl = document.getElementById('panorama-editor-view-yaw-max');
    var viewYawFillEl = document.getElementById('panorama-editor-view-yaw-fill');
    var viewYawMinHandleEl = document.getElementById('panorama-editor-view-yaw-min-handle');
    var viewYawMaxHandleEl = document.getElementById('panorama-editor-view-yaw-max-handle');
    var viewYawMinTextEl = document.getElementById('panorama-editor-view-yaw-min-text');
    var viewYawMaxTextEl = document.getElementById('panorama-editor-view-yaw-max-text');
    var viewPitchMinEl = document.getElementById('panorama-editor-view-pitch-min');
    var viewPitchMaxEl = document.getElementById('panorama-editor-view-pitch-max');
    var viewPitchFillEl = document.getElementById('panorama-editor-view-pitch-fill');
    var viewPitchMinHandleEl = document.getElementById('panorama-editor-view-pitch-min-handle');
    var viewPitchMaxHandleEl = document.getElementById('panorama-editor-view-pitch-max-handle');
    var viewPitchMinTextEl = document.getElementById('panorama-editor-view-pitch-min-text');
    var viewPitchMaxTextEl = document.getElementById('panorama-editor-view-pitch-max-text');
    var viewApplyLimitsBtnEl = document.getElementById('panorama-editor-view-apply-limits');
    var viewApplyLimitsMultiBtnEl = document.getElementById('panorama-editor-view-apply-limits-multi');
    var viewGlobalMinFovEl = document.getElementById('panorama-editor-view-global-min-fov');
    var viewGlobalDefaultFovEl = document.getElementById('panorama-editor-view-global-default-fov');
    var viewGlobalMaxFovEl = document.getElementById('panorama-editor-view-global-max-fov');
    var viewGlobalFovFillEl = document.getElementById('panorama-editor-view-global-fov-fill');
    var viewGlobalMinFovHandleEl = document.getElementById('panorama-editor-view-global-min-fov-handle');
    var viewGlobalDefaultFovHandleEl = document.getElementById('panorama-editor-view-global-default-fov-handle');
    var viewGlobalMaxFovHandleEl = document.getElementById('panorama-editor-view-global-max-fov-handle');
    var viewGlobalMinFovTextEl = document.getElementById('panorama-editor-view-global-min-fov-text');
    var viewGlobalDefaultFovTextEl = document.getElementById('panorama-editor-view-global-default-fov-text');
    var viewGlobalMaxFovTextEl = document.getElementById('panorama-editor-view-global-max-fov-text');
    var viewApplyGlobalFovBtnEl = document.getElementById('panorama-editor-view-apply-global-fov');
    var subtitleSearchEl = document.getElementById('panorama-editor-subtitle-search');
    var subtitleAddBtnEl = document.getElementById('panorama-editor-subtitle-add');
    var subtitleCountEl = document.getElementById('panorama-editor-subtitle-count');
    var subtitleEmptyEl = document.getElementById('panorama-editor-subtitle-empty');
    var subtitleListEl = document.getElementById('panorama-editor-subtitle-list');
    var subtitleSubpanelsEl = document.getElementById('panorama-editor-subtitle-subpanels');
    var subtitlePropsEl = document.getElementById('panorama-editor-subtitle-props');
    var subtitleClosePropsEl = document.getElementById('panorama-editor-subtitle-close-props');
    var subtitleContentEl = document.getElementById('panorama-editor-subtitle-content');
    var subtitleFontFamilyEl = document.getElementById('panorama-editor-subtitle-font-family');
    var subtitleFontSizeEl = document.getElementById('panorama-editor-subtitle-font-size');
    var subtitleTextColorEl = document.getElementById('panorama-editor-subtitle-text-color');
    var subtitleTextColorTextEl = document.getElementById('panorama-editor-subtitle-text-color-text');
    var subtitleBgColorEl = document.getElementById('panorama-editor-subtitle-bg-color');
    var subtitleBgColorTextEl = document.getElementById('panorama-editor-subtitle-bg-color-text');
    var subtitleLetterSpacingEl = document.getElementById('panorama-editor-subtitle-letter-spacing');
    var subtitleLetterSpacingTextEl = document.getElementById('panorama-editor-subtitle-letter-spacing-text');
    var subtitleDisplayModeEl = document.getElementById('panorama-editor-subtitle-display-mode');
    var subtitleScrollSpeedWrapEl = document.getElementById('panorama-editor-subtitle-scroll-speed-wrap');
    var subtitleScrollSpeedEl = document.getElementById('panorama-editor-subtitle-scroll-speed');
    var subtitleScrollSpeedTextEl = document.getElementById('panorama-editor-subtitle-scroll-speed-text');
    var subtitleDurationWrapEl = document.getElementById('panorama-editor-subtitle-duration-wrap');
    var subtitleDurationEl = document.getElementById('panorama-editor-subtitle-duration');
    var subtitleDurationTextEl = document.getElementById('panorama-editor-subtitle-duration-text');
    var subtitleClickActionEl = document.getElementById('panorama-editor-subtitle-click-action');
    var subtitleLinkFieldsEl = document.getElementById('panorama-editor-subtitle-link-fields');
    var subtitleLinkUrlEl = document.getElementById('panorama-editor-subtitle-link-url');
    var subtitleLinkTargetEl = document.getElementById('panorama-editor-subtitle-link-target');
    var subtitleSaveBtnEl = document.getElementById('panorama-editor-subtitle-save');
    var subtitleCancelBtnEl = document.getElementById('panorama-editor-subtitle-cancel');
    var subtitleDraftItem = null;
    var subtitleSearchDebounceTimer = null;
    var workbenchBaseUrl = <?php echo json_encode($routeUrl('/workbench'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var buildWorkbenchUrl = function(params) {
        var url = new URL(workbenchBaseUrl, window.location.origin);
        Object.keys(params || {}).forEach(function(key) {
            var value = params[key];
            if (value === undefined || value === null) {
                return;
            }
            url.searchParams.set(key, String(value));
        });
        return url.toString();
    };
    var initialPanoId = <?php echo json_encode($editorHasValidPanoId ? $editorPanoId : '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var initialProjectId = <?php echo json_encode($editorProjectId > 0 ? (string) $editorProjectId : '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var initialProjectCoverThumb = <?php echo json_encode($editorProjectCoverThumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var initialCommunityVisible = <?php echo json_encode(in_array((string) $editorCommunityVisible, ['0', 'false', 'off', 'no'], true) ? '0' : '1', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var initialFolderState = <?php echo json_encode($editorInitialFolderState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var initialLoadedActiveSceneId = <?php echo json_encode($editorInitialActiveSceneId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var projectKeySeed = <?php echo json_encode($editorProjectName . '|' . $editorCategoryId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var storageKey = 'panorama_editor_folders:' + projectKeySeed;
    var panoramaThumbVersionKey = 'panorama_media_thumb_versions';
    var rootDefaultId = 'root_default';
    var folderState = getDefaultFolderState();
    var pickerMode = 'scene';
    var pickerWindowStateKey = 'panorama_editor_picker_window_state';
    var pickerMaximized = false;
    var projectCoverThumb = String(initialProjectCoverThumb || '').trim();
    var projectCommunityVisible = String(initialCommunityVisible || '1') === '0' ? '0' : '1';
    var committedProjectName = String(workNameInputEl && workNameInputEl.value || '').trim();
    var committedProjectDesc = String(workDescInputEl && workDescInputEl.value || '').trim();
    var committedProjectCategoryId = String(workCategorySelectEl && workCategorySelectEl.value || '').trim();
    var committedProjectCategoryName = (function() {
        if (!workCategorySelectEl || workCategorySelectEl.selectedIndex < 0) return '';
        var opt = workCategorySelectEl.options[workCategorySelectEl.selectedIndex];
        return opt ? String(opt.text || '').replace(/\u00a0/g, ' ').replace(/\s*├─\s*/g, '').trim() : '';
    })();
    var workInfoDraft = null;
    var currentProjectId = String(initialProjectId || '').trim();
    var projectSaving = false;
    var editorImagePickerTarget = 'cover';
    var logoDraftConfig = null;
    var uiLanguageDraft = 'zh-CN';
    var suppressFolderClickUntil = 0;
    var suppressSceneClickUntil = 0;
    var suppressHotspotClickUntil = 0;
    var hotspotFilterValue = 'all';
    var dragSession = { active: false, sourceLevel: '', sourceId: '', sourceRootId: '', targetRootId: '' };
    var sceneDragSession = { active: false, sceneId: '', sceneIds: [], sourceFolderId: '', movedByFolderDrop: false };
    var selectedSceneIds = [];
    var lastSceneSelectionAnchorId = '';
    var editingHotspotId = '';
    var editingHotspotPose = { yaw: 0, pitch: 0 };
    var hotspotIconModalVisible = false;
    var hotspotSceneModalVisible = false;
    var hotspotSceneModalMaximized = false;
    var hotspotSceneModalState = { rootId: '', childId: '' };
    var hotspotSceneModalMode = 'hotspot';
    var editingMusicTrackId = '';
    var editingSubtitleId = '';
    var hotspotIconCategoryValue = 'all';
    var hotspotAvailableIcons = null;
    var hotspotAvailableIconsPromise = null;
    var hotspotOfficialCategories = [];
    var HOTSPOT_OFFICIAL_CATEGORY_LABELS_ZH = {
        accessibility: '无障碍',
        alert: '警告提示',
        alphabet: '字母',
        animals: '动物',
        arrows: '箭头',
        astronomy: '天文',
        automotive: '汽车交通',
        buildings: '建筑',
        business: '商务办公',
        camping: '露营',
        charity: '慈善',
        'charts-diagrams': '图表图示',
        childhood: '儿童',
        'clothing-fashion': '服饰时尚',
        coding: '编程开发',
        communication: '沟通交流',
        connectivity: '网络连接',
        construction: '建筑施工',
        design: '设计',
        'devices-hardware': '设备硬件',
        disaster: '灾害危机',
        editing: '编辑操作',
        education: '教育',
        emoji: '表情',
        energy: '能源',
        files: '文件',
        'film-video': '影视视频',
        'food-beverage': '食品饮料',
        'fruits-vegetables': '水果蔬菜',
        gaming: '游戏',
        gender: '性别',
        halloween: '万圣节',
        hands: '手势',
        holidays: '节日',
        household: '家居生活',
        humanitarian: '人道救援',
        logistics: '物流运输',
        maps: '地图',
        maritime: '航海',
        marketing: '营销',
        mathematics: '数学',
        'media-playback': '媒体播放',
        'medical-health': '医疗健康',
        money: '金钱金融',
        moving: '搬运',
        'music-audio': '音乐音频',
        nature: '自然',
        numbers: '数字',
        'photos-images': '照片图片',
        political: '政治',
        'punctuation-symbols': '标点符号',
        religion: '宗教',
        science: '科学',
        'science-fiction': '科幻',
        security: '安全',
        shapes: '形状',
        shopping: '购物',
        social: '社交',
        spinners: '加载动画',
        'sports-fitness': '运动健身',
        'text-formatting': '文本排版',
        time: '时间',
        toggle: '切换',
        transportation: '交通运输',
        'travel-hotel': '旅行酒店',
        'users-people': '用户人物',
        weather: '天气',
        writing: '书写'
    };
    var HOTSPOT_ICON_STYLE_CLASS_MAP = {
        solid: 'fa-solid',
        regular: 'fa-regular',
        brands: 'fa-brands'
    };
    var HOTSPOT_ICON_FALLBACK_POOL = [
        { iconClass: 'fa-location-dot', iconStyle: 'solid', label: 'Location Dot', searchTerms: ['location', 'dot', 'scene'] },
        { iconClass: 'fa-play', iconStyle: 'solid', label: 'Play', searchTerms: ['play', 'video'] },
        { iconClass: 'fa-share', iconStyle: 'solid', label: 'Share', searchTerms: ['share', 'link'] },
        { iconClass: 'fa-newspaper', iconStyle: 'solid', label: 'Newspaper', searchTerms: ['newspaper', 'article', 'post'] },
        { iconClass: 'fa-message', iconStyle: 'solid', label: 'Message', searchTerms: ['message', 'info'] }
    ];

